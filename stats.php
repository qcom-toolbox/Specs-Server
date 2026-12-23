<?php
require __DIR__ . '/lib/page.php';

$total = 0;
$detailed = 0;
$sizes = [];
$charts = array_fill_keys(['system', 'device', 'cpuMaker', 'gpuMaker', 'ram', 'cores', 'cpu', 'gpu', 'ramType', 'ramSpeed', 'latency', 'channels', 'cards', 'vramType', 'sockets', 'drive', 'screen', 'board'], []);

function add(array &$counts, $value): void
{
    if (is_string($value) && $value !== '') {
        $counts[$value] = ($counts[$value] ?? 0) + 1;
    }
}

/** Counts as text, so that they can be the names of bars. */
function count_name($count): ?string
{
    return is_int($count) && $count > 0 ? ($count > 8 ? 'Over 8' : "$count ") : null;
}

/** The first range a number fits in. */
function range_name(?int $value, array $ranges): ?string
{
    if ($value === null || $value === 0) {
        return null;
    }
    foreach ($ranges as $name => $highest) {
        if ($value <= $highest) {
            return (string) $name;
        }
    }
    return null;
}

$ramRanges = ['Under 4 GB' => 3469, '4 GB' => 4749, '6 GB' => 7349, '8 GB' => 9749, '10 to 12 GB' => 13449, '16 GB' => 17849,
    '18 to 24 GB' => 26749, '32 GB' => 34749, '36 to 64 GB' => 67949, 'Over 64 GB' => PHP_INT_MAX];
$coreRanges = ['1 or 2' => 2, '3 or 4' => 4, '5 or 6' => 6, '7 or 8' => 8, '9 to 12' => 12, '13 to 16' => 16, 'Over 16' => PHP_INT_MAX];
$makers = ['AMD Ryzen' => 'AMD', 'AMD EPYC' => 'AMD', 'AMD Threadripper' => 'AMD', 'AMD Radeon' => 'AMD', 'ATI Graphics' => 'AMD', 'Intel CPU' => 'Intel', 'Intel GPU' => 'Intel',
    'Intel ARC' => 'Intel', 'Apple CPU' => 'Apple', 'Apple GPU' => 'Apple', 'Nvidia' => 'NVIDIA', 'Mediatek' => 'MediaTek', 'Helio' => 'MediaTek', 'Snapdragon' => 'Qualcomm', 'Adreno' => 'Qualcomm',
    'Mali' => 'ARM', 'VM Ware' => 'Virtual', 'VirtualBox' => 'Virtual', 'QEMU' => 'Virtual', 'Parallels' => 'Virtual', 'Virtual Machine' => 'Virtual', 'Microsoft Windows' => 'Virtual',
    'Unknown CPU' => 'Other', 'Unknown GPU' => 'Other'];

foreach (db()->query('SELECT * FROM system_specs', MYSQLI_USE_RESULT) as $row) {
    $row = normal_row($row);
    $total++;
    $os = (string) $row['os'];
    if ($os !== '') {
        $logo = system_logo($os, (string) $row['version']);
        add($charts['system'], stripos($os, 'windows') === 0 ? $os : (stripos($os, 'mac') === 0 ? 'macOS'
            : ($logo === 'GNU Linux' ? 'Other Linux' : ($logo === 'Unknown' ? $os : preg_replace(['/ Linux$/', '/ BSD$/'], ['', 'BSD'], $logo)))));
    }
    $cpu = (string) $row['cpu'];
    $gpu = (string) $row['gpu'];
    if ($cpu !== '') {
        $logo = logo_name('cpu', $cpu, 'Unknown CPU');
        add($charts['cpuMaker'], $makers[$logo] ?? $logo);
        add($charts['cpu'], short_cpu($cpu));
    }
    if ($gpu !== '') {
        $logo = logo_name('gpu', $gpu, 'Unknown GPU');
        add($charts['gpuMaker'], $makers[$logo] ?? $logo);
        add($charts['gpu'], short_gpu($gpu));
    }
    $ram = $row['ram'] === null ? null : (int) $row['ram'];
    if ($ram) {
        $sizes[] = $ram;
    }
    add($charts['ram'], range_name($ram, $ramRanges));
    add($charts['cores'], range_name($row['cores'] === null ? null : (int) $row['cores'], $coreRanges));

    if ($row['format'] === 'legacy') {
        continue; // these always say "desktop" and have no details
    }
    $detailed++;
    $details = details_of($row);
    add($charts['device'], ucfirst((string) $row['device']));
    add($charts['ramType'], $details['memory']['modules'][0]['type'] ?? null);
    $module = $details['memory']['modules'][0] ?? [];
    $speed = $module['configuredMts'] ?? $module['ratedMts'] ?? null;
    add($charts['ramSpeed'], is_int($speed) ? "$speed MT/s" : null);
    add($charts['latency'], is_int($module['ratedCasLatency'] ?? null) ? "CL$module[ratedCasLatency]" : null);
    add($charts['channels'], count_name($details['memory']['channels'] ?? null));
    $cards = is_array($details['gpus'] ?? null) ? $details['gpus'] : [];
    add($charts['cards'], count_name(count($cards)));
    add($charts['vramType'], $cards[0]['memoryType'] ?? null);
    add($charts['sockets'], count_name($details['cpu']['packages'] ?? null));
    $board = $details['board'] ?? [];
    $maker = is_string($board['vendor'] ?? null) ? $board['vendor'] : ($board['systemVendor'] ?? null);
    add($charts['board'], is_string($maker) ? (logo_name('maker', $maker) ?? $maker) : null);
    $kinds = [];
    foreach (is_array($details['drives'] ?? null) ? $details['drives'] : [] as $drive) {
        if (is_array($drive) && is_string($drive['kind'] ?? null)) {
            $kinds[($drive['bus'] ?? '') === 'NVMe' ? 'NVMe SSD' : $drive['kind']] = true;
        }
    }
    foreach ($kinds as $kind => $yes) {
        add($charts['drive'], (string) $kind);
    }
    $screens = array_filter(is_array($details['displays'] ?? null) ? $details['displays'] : [], 'is_array');
    usort($screens, function ($a, $b) { return !empty($b['primary']) <=> !empty($a['primary']); });
    if (is_int($screens[0]['width'] ?? null) && is_int($screens[0]['height'] ?? null)) {
        add($charts['screen'], $screens[0]['width'] . ' × ' . $screens[0]['height']);
    }
}
sort($sizes);

/** Bars of one colour, longest first unless the order has a meaning. Each has its number, so the chart is its own table. */
function chart(string $title, array $counts, ?array $order = null, string $note = '', ?int $of = null): void
{
    if (!$counts) {
        return;
    }
    $sum = $of ?? array_sum($counts);
    if ($order !== null) {
        $counts = array_filter(array_replace(array_fill_keys(array_keys($order), 0), $counts));
    } else {
        $other = $counts['Other'] ?? 0;
        unset($counts['Other']);
        arsort($counts);
        $other += array_sum(array_slice($counts, 10));
        $counts = array_slice($counts, 0, 10, true) + ($other ? ['Other' => $other] : []);
    }
    $most = max($counts);
    ?>
<section class="panel chart">
    <h2><?= h($title) ?></h2>
    <?= $note === '' ? '' : '<p class="quiet">' . h($note) . '</p>' ?>
    <table>
        <colgroup><col class="names"><col><col class="counts"></colgroup>
        <thead class="hidden"><tr><th><?= h($title) ?></th><th>Share</th><th>Computers</th></tr></thead>
        <tbody>
        <?php foreach ($counts as $name => $count): ?>
            <tr title="<?= h("$name: $count of $sum") ?>"><th scope="row"><?= h($name) ?></th>
                <td class="track"><span style="width:<?= round($count / $most * 100, 1) ?>%"></span></td>
                <td><?= number_format($count) ?> <small><?= round($count / $sum * 100) ?>%</small></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
    <?php
}

page_start('Statistics - Specs', 'stats.php');
?>
<h1>Statistics</h1>
<?php if ($total === 0): ?>
    <p class="empty">No computers yet. <a href="upload.php">Add yours</a></p>
<?php else: ?>
    <dl class="figures">
        <div><dt><?= $total === 1 ? 'Computer' : 'Computers' ?></dt><dd><?= number_format($total) ?></dd></div>
        <?php if ($sizes): ?><div><dt>Typical memory</dt><dd><?= h(memory_text($sizes[intdiv(count($sizes), 2)])) ?></dd></div><?php endif; ?>
        <?php if (is_upgraded()): ?>
            <div><dt>With details</dt><dd><?= number_format($detailed) ?></dd></div>
            <div><dt>Legacy</dt><dd><?= number_format($total - $detailed) ?></dd></div>
        <?php endif; ?>
    </dl>
    <div class="charts">
        <?php
        chart('Systems', $charts['system']);
        chart('Processor makers', $charts['cpuMaker']);
        chart('Graphics makers', $charts['gpuMaker']);
        chart('Memory', $charts['ram'], $ramRanges);
        chart('Processor cores', $charts['cores'], $coreRanges);
        chart('Top processors', $charts['cpu']);
        chart('Top graphics', $charts['gpu']);
        ?>
    </div>
    <?php if ($detailed): ?>
        <h2 class="group">From detailed reports</h2>
        <p class="quiet">Legacy reports do not have this information.</p>
        <div class="charts">
            <?php
            chart('Kind of computer', $charts['device']);
            chart('Memory type', $charts['ramType']);
            chart('Memory speed', $charts['ramSpeed']);
            chart('Memory latency', $charts['latency'], null, 'As sold. A computer may run it differently.');
            chart('Memory channels', $charts['channels']);
            chart('Graphics cards per computer', $charts['cards'], null, 'Including graphics built into the processor.');
            chart('Graphics memory', $charts['vramType']);
            chart('Processors per computer', $charts['sockets']);
            chart('Drives', $charts['drive'], null, 'A computer can have several kinds.', $detailed);
            chart('Main display', $charts['screen']);
            chart('Motherboard makers', $charts['board']);
            ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php page_end();
