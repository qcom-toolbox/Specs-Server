<?php
// Everything one computer reported.

require __DIR__ . '/lib/page.php';

$row = query('SELECT * FROM system_specs WHERE id = ?', [isset($_GET['id']) && is_string($_GET['id']) ? (int) $_GET['id'] : 0])->fetch_assoc();
if (!$row) {
    http_response_code(404);
    page_start('Not found - Specs', '');
    echo '<h1>No such computer</h1><p>It may have been removed. <a href="index.php">See all computers</a></p>';
    page_end();
    exit;
}
$row = normal_row($row);
$details = details_of($row);

/** Reads $from[$key], but only when it is a single value: reports come from anywhere. */
function get(array $from, string $key)
{
    return isset($from[$key]) && !is_array($from[$key]) ? $from[$key] : null;
}

function part(array $details, string $key): array
{
    return isset($details[$key]) && is_array($details[$key]) ? $details[$key] : [];
}

/** The entries of a list, ignoring anything that is not one. */
function parts(array $details, string $key): array
{
    return array_values(array_filter(part($details, $key), 'is_array'));
}

/**
 * Lines for a table: first those named in $labels, then whatever else the report has, so that a newer
 * client's additions show up too. A label of null hides a value that is already shown elsewhere.
 */
function lines(array $values, array $labels): array
{
    $lines = [];
    foreach ($labels as $key => $label) {
        if ($label !== null && isset($values[$key])) {
            $lines[] = [$label, value_text($key, $values[$key])];
        }
    }
    foreach (array_diff_key($values, $labels) as $key => $value) {
        $lines[] = [words((string) $key), value_text((string) $key, $value)];
    }
    return $lines;
}

function tile(string $art, string $kind, string $title, array $facts, array $lines, string $more = ''): void
{
    ?>
<section class="panel tile">
    <?= $art ?>
    <div class="head">
        <p class="kind"><?= h($kind) ?></p>
        <h2><?= h($title) ?></h2>
        <p><?= h(implode(' · ', array_filter($facts, function ($fact) { return $fact !== null && $fact !== ''; }))) ?></p>
    </div>
    <?php if ($lines): ?>
        <dl><?php foreach ($lines as $line): ?><div><dt><?= h($line[0]) ?></dt><dd><?= h($line[1]) ?></dd></div><?php endforeach; ?></dl>
    <?php endif; ?>
    <?= $more ?>
</section>
    <?php
}

function count_text(?int $count, string $one): ?string
{
    return $count === null ? null : "$count $one" . ($count === 1 ? '' : 's');
}

$name = $row['denomination'] ?? 'Unnamed';
page_start("$name - Specs", '');
if (isset($_GET['new'])) {
    echo '<p class="notice" role="status">Your computer was added.</p>';
}
$client = part($details, 'client');
$sentWith = trim(get($client, 'name') . ' ' . get($client, 'version'));
?>
<p><a href="index.php">All computers</a></p>
<h1><?= h($name) ?> <?= is_upgraded() ? badge($row['format']) : '' ?></h1>
<p class="quiet"><?= h(implode(' · ', array_filter([$row['owner'], ucfirst((string) $row['device']), when_text($row['timestamp']), $sentWith === '' ? '' : "Sent with $sentWith"]))) ?></p>
<?php if ($row['format'] === 'legacy' && is_upgraded()): ?>
    <p class="notice">This report came from an older version of Specs, which sends only the basics. <a href="https://github.com/qcom-toolbox/Specs/releases">Newer versions</a> send much more.</p>
<?php endif; ?>
<div class="tiles">
<?php
$os = part($details, 'os');
tile(art(system_logo((string) $row['os'], (string) $row['version'])), 'System', get($os, 'name') !== null && stripos((string) $row['os'], 'linux') === false
    ? (string) get($os, 'name') : (system_title($row) ?: 'Unknown'),
    [$os ? null : ($row['version'] === null ? null : "Version $row[version]"), get($os, 'version') === null ? null : 'Version ' . get($os, 'version'), get($os, 'architecture')],
    lines($os, ['name' => null, 'version' => null, 'architecture' => null, 'build' => 'Build', 'kernel' => 'Kernel', 'desktop' => 'Desktop',
        'displayServer' => 'Display server', 'firmwareMode' => 'Starts with', 'secureBoot' => 'Secure Boot', 'tpm' => 'TPM', 'hypervisor' => 'Virtual machine']));

$cpu = part($details, 'cpu');
$cpuName = (string) (get($cpu, 'name') ?? $row['cpu']);
$mixed = get($cpu, 'performanceCores') !== null && get($cpu, 'efficiencyCores') !== null;
tile(art(logo_name('cpu', get($cpu, 'vendor') . " $cpuName", 'Unknown CPU')), 'Processor', $cpuName === '' ? 'Unknown' : times(get($cpu, 'packages'), short_cpu($cpuName)),
    [count_text($row['cores'] === null ? null : (int) $row['cores'], 'core'), count_text($row['threads'] === null ? null : (int) $row['threads'], 'thread'),
        get($cpu, 'maxHz') === null ? null : 'up to ' . value_text('maxHz', get($cpu, 'maxHz'))],
    lines($cpu, ['name' => null, 'cores' => null, 'threads' => null, 'maxHz' => null, 'vendor' => 'Maker', 'microarchitecture' => 'Architecture', 'socket' => 'Socket',
        'packages' => null, 'sockets' => ($cpu['sockets'] ?? 1) === 1 ? null : 'Sockets', 'performanceCores' => $mixed ? 'Performance cores' : null,
        'efficiencyCores' => $mixed ? 'Efficiency cores' : null, 'baseHz' => 'Base clock', 'l1Bytes' => 'Level 1 cache', 'l2Bytes' => 'Level 2 cache',
        'l3Bytes' => 'Level 3 cache', 'virtualization' => 'Virtualization', 'features' => 'Instructions']));

$gpus = parts($details, 'gpus') ?: [['name' => $row['gpu'], 'vramBytes' => $row['vram'] ? $row['vram'] * 1048576 : null]];
foreach ($gpus as $i => $gpu) {
    $gpu = array_filter($gpu, function ($value) { return $value !== null; });
    $title = (string) get($gpu, 'name');
    $vram = get($gpu, 'vramBytes');
    tile(art(logo_name('gpu', get($gpu, 'vendor') . " $title", 'Unknown GPU')), count($gpus) > 1 ? 'Graphics ' . ($i + 1) . ' of ' . count($gpus) : 'Graphics', $title === '' ? 'Unknown' : short_gpu($title),
        [$vram === null ? null : ($vram == 0 ? 'Shares system memory' : (is_numeric($vram) ? memory_text($vram / 1048576) : $vram) . ' ' . (get($gpu, 'memoryType') ?? 'memory')), get($gpu, 'architecture')],
        lines($gpu, ['name' => null, 'vramBytes' => null, 'architecture' => null, 'memoryType' => null, 'vendor' => 'Maker', 'cores' => 'Cores', 'memoryMaker' => 'Memory maker', 'memoryBytesPerSecond' => 'Memory bandwidth', 'busWidthBits' => 'Memory bus', 'maxCoreHz' => 'Highest clock',
            'maxMemoryHz' => 'Highest memory clock', 'powerLimitWatts' => 'Power limit', 'driverVersion' => 'Driver', 'driverDate' => 'Driver date',
            'pcieCurrent' => 'Connection', 'pcieMax' => 'Fastest connection', 'api' => 'Graphics API']));
}

$memory = part($details, 'memory');
$modules = parts($memory, 'modules');
$first = $modules[0] ?? [];
$table = '';
if ($modules) {
    // Modules that are alike share a line.
    $kinds = [];
    foreach ($modules as $m) {
        $speed = get($m, 'configuredMts') ?? get($m, 'ratedMts');
        $latency = get($m, 'ratedCasLatency') === null ? '' : 'CL' . get($m, 'ratedCasLatency');
        $kinds[] = implode("\n", [get($m, 'bytes') === null ? '' : size_text((float) get($m, 'bytes')), trim(get($m, 'manufacturer') . ' ' . get($m, 'partNumber')),
            $speed === null ? '' : value_text('Mts', $speed), trim($latency . (get($m, 'latencyNs') === null ? '' : ' (' . value_text('Ns', get($m, 'latencyNs')) . ')'))]);
    }
    $table = '<table class="small"><thead><tr><th>Size</th><th>Model</th><th>Speed</th><th>Latency</th></tr></thead><tbody>';
    foreach (array_count_values($kinds) as $kind => $count) {
        $cells = explode("\n", (string) $kind);
        $cells[0] = times($count, $cells[0]);
        $table .= '<tr><td>' . implode('</td><td>', array_map('h', $cells)) . '</td></tr>';
    }
    $table .= '</tbody></table>';
}
tile(art(logo_name('maker', (string) get($first, 'manufacturer')), 'memory'), 'Memory', trim(memory_text($row['ram']) . ' ' . get($first, 'type')),
    [$modules ? count_text(count($modules), 'module') : null, is_int(get($memory, 'channels')) ? count_text(get($memory, 'channels'), 'channel') : null, get($first, 'formFactor')],
    lines($memory, ['totalBytes' => null, 'modules' => null, 'channels' => null, 'slots' => 'Slots', 'maxCapacityBytes' => 'Room for', 'errorCorrection' => 'Error correction']), $table);

$board = part($details, 'board');
if ($board) {
    if (get($board, 'systemModel') === get($board, 'model')) {
        unset($board['systemVendor'], $board['systemModel']); // self-built: the computer is its motherboard
    }
    $slots = parts($board, 'slots');
    $used = count(array_filter($slots, function ($slot) { return get($slot, 'inUse') === true; }));
    $board['slots'] = $slots ? "$used of " . count($slots) . ' in use' : null;
    $title = trim(get($board, 'model') ?? get($board, 'systemModel') ?? 'Unknown');
    tile(art(logo_name('maker', get($board, 'systemVendor') . ' ' . get($board, 'systemModel')) ?? logo_name('maker', (string) get($board, 'vendor')), 'board'), 'Motherboard', $title, [get($board, 'vendor')],
        lines($board, ['model' => null, 'vendor' => null, 'systemVendor' => 'Computer maker', 'systemModel' => 'Computer model', 'chassis' => 'Case', 'version' => 'Version',
            'biosVendor' => 'BIOS maker', 'biosVersion' => 'BIOS version', 'biosDate' => 'BIOS date', 'slots' => 'Expansion slots']));
}
$storage = part($details, 'storage');
if (get($storage, 'totalBytes') !== null) {
    $size = size_text((float) get($storage, 'totalBytes'), 1000);
    $free = get($storage, 'freeBytes') === null ? null : size_text((float) get($storage, 'freeBytes'), 1000) . ' free';
    tile(art(null, 'storage'), 'All storage', $free ?? $size, [$free === null ? null : "of $size"], lines($storage, ['totalBytes' => null, 'freeBytes' => null]));
}
foreach (parts($details, 'drives') as $drive) {
    tile(art(logo_name('maker', get($drive, 'vendor') . ' ' . get($drive, 'model')), 'storage'), 'Storage', (string) (get($drive, 'model') ?? 'Unknown drive'),
        [get($drive, 'bytes') === null ? null : size_text(get($drive, 'bytes'), 1000), trim(get($drive, 'bus') . ' ' . get($drive, 'kind'))],
        lines($drive, ['model' => null, 'bytes' => null, 'bus' => null, 'kind' => null, 'vendor' => 'Maker', 'link' => 'Connection', 'healthPercent' => 'Health', 'powerOnHours' => 'Used for',
            'powerCycles' => 'Started', 'bytesRead' => 'Read', 'bytesWritten' => 'Written', 'trim' => 'TRIM']));
}
foreach (parts($details, 'displays') as $display) {
    $width = get($display, 'width') ?? get($display, 'nativeWidth');
    $height = get($display, 'height') ?? get($display, 'nativeHeight');
    tile(art(logo_name('maker', get($display, 'manufacturer') . ' ' . get($display, 'name')), 'display'), 'Display', (string) (get($display, 'name') ?? 'Unknown display'),
        [$width && $height ? "$width × $height" : null, get($display, 'refreshHz') === null ? null : value_text('refreshHz', get($display, 'refreshHz')),
            get($display, 'diagonalInches') === null ? null : value_text('diagonalInches', get($display, 'diagonalInches'))],
        lines($display, ['name' => null, 'width' => null, 'height' => null, 'nativeWidth' => null, 'nativeHeight' => null, 'refreshHz' => null, 'diagonalInches' => null,
            'manufacturer' => 'Maker', 'connection' => 'Connection', 'year' => 'Made in', 'primary' => 'Main display', 'bitsPerPixel' => null]));
}
foreach (parts($details, 'networks') as $network) {
    tile(art(logo_name('maker', (string) get($network, 'description')), 'network'), 'Network', short_gpu((string) get($network, 'description')) ?: (string) (get($network, 'kind') ?? 'Unknown adapter'),
        [get($network, 'kind'), get($network, 'bitsPerSecond') === null ? null : value_text('bitsPerSecond', get($network, 'bitsPerSecond'))],
        lines($network, ['description' => null, 'kind' => null, 'bitsPerSecond' => null]));
}
$battery = part($details, 'battery');
if ($battery) {
    tile(art(null, 'battery'), 'Battery', (string) (get($battery, 'manufacturer') ?? 'Battery'),
        [get($battery, 'healthPercent') === null ? null : get($battery, 'healthPercent') . '% health'],
        lines($battery, ['manufacturer' => null, 'healthPercent' => null, 'chemistry' => 'Type', 'designWh' => 'New', 'fullWh' => 'Now', 'cycles' => 'Charge cycles']));
}
$cards = parts($details, 'devices');
if ($cards) {
    tile(art(null, 'other'), 'Built in', count_text(count($cards), 'device'), [], array_map(function (array $card): array {
        return [(string) (get($card, 'category') ?? get($card, 'bus') ?? 'Device'), (string) (get($card, 'name') ?? 'Unknown')];
    }, $cards));
}
// Whole sections this server has never heard of, from a newer client.
$known = ['client', 'os', 'cpu', 'gpus', 'memory', 'board', 'drives', 'storage', 'displays', 'networks', 'battery', 'devices'];
$unknown = array_diff_key($details, array_flip($known));
if ($unknown) {
    tile(art(null, 'other'), 'Also reported', 'More from this computer', [], lines($unknown, []));
}
?>
</div>
<?php page_end();
