<?php
require __DIR__ . '/lib/page.php';

const PER_PAGE = 50;
$fields = ['all' => 'Everything', 'os' => 'System', 'version' => 'Version', 'cpu' => 'Processor', 'cores' => 'Cores', 'threads' => 'Threads',
    'gpu' => 'Graphics', 'vram' => 'Graphics memory (MB)', 'ram' => 'Memory (MB)', 'owner' => 'Owner', 'denomination' => 'Name', 'device' => 'Type'];
$orders = ['new' => ['Newest first', 'id DESC'], 'old' => ['Oldest first', 'id'], 'ram' => ['Most memory', 'ram DESC, id DESC'],
    'cores' => ['Most cores', 'cores DESC, threads DESC, id DESC'], 'vram' => ['Most graphics memory', 'vram DESC, id DESC'],
    'cpu' => ['Processor, A to Z', 'cpu, id DESC'], 'gpu' => ['Graphics, A to Z', 'gpu, id DESC'],
    'os' => ['System, A to Z', 'os, version, id DESC'], 'owner' => ['Owner, A to Z', 'owner, id DESC']];

/** A setting from the address, or '' when it is missing or not text. */
function setting(string $name): string
{
    return isset($_GET[$name]) && is_string($_GET[$name]) && preg_match('//u', $_GET[$name]) ? trim($_GET[$name]) : '';
}

$text = preg_match('/^.{0,100}/us', setting('q'), $m) ? $m[0] : '';
$field = isset($fields[setting('in')]) ? setting('in') : 'all';
$order = isset($orders[setting('sort')]) ? setting('sort') : 'new';
$kind = in_array(setting('format'), ['legacy', 'full'], true) && is_upgraded() ? setting('format') : '';
$page = max(1, (int) setting('page'));

$where = [];
$values = [];
$columns = array_diff(array_keys($fields), ['all']);
if (is_upgraded()) {
    $columns[] = 'details'; // so that "Corsair" or "DDR5" finds something
}
$columns = array_intersect($field === 'all' ? $columns : [$field], columns());
if ($text !== '' && $columns) {
    // Each word has to be somewhere, so "ryzen nvidia" works.
    foreach (preg_split('/\s+/', $text) as $word) {
        $where[] = '(' . implode(' LIKE ? OR ', $columns) . ' LIKE ?)';
        foreach ($columns as $column) {
            $values[] = '%' . addcslashes($word, '\\%_') . '%';
        }
    }
}
if ($kind !== '') {
    $where[] = $kind === 'legacy' ? "format = 'legacy'" : "format <> 'legacy'";
}
$filter = $where ? ' WHERE ' . implode(' AND ', $where) : '';
try {
    $total = (int) query("SELECT COUNT(*) FROM system_specs$filter", $values)->fetch_row()[0];
} catch (mysqli_sql_exception $problem) {
    if (!is_foreign_alphabet($problem)) {
        throw $problem;
    }
    $filter = ' WHERE 1 = 0'; // a table that cannot hold the word cannot have it either
    $values = [];
    $total = 0;
}
$pages = max(1, (int) ceil($total / PER_PAGE));
$page = min($page, $pages);
$rows = query("SELECT * FROM system_specs$filter ORDER BY {$orders[$order][1]} LIMIT " . PER_PAGE . ' OFFSET ' . ($page - 1) * PER_PAGE, $values);

function page_link(int $page): string
{
    global $text, $field, $order, $kind;
    return 'index.php?' . http_build_query(array_filter(['q' => $text, 'in' => $field, 'format' => $kind, 'sort' => $order, 'page' => $page]));
}

page_start('Specs', 'index.php');
?>
<h1>Computers</h1>
<form class="filters" method="get" role="search">
    <input type="search" name="q" value="<?= h($text) ?>" placeholder="Search, for example ryzen 32" aria-label="Search">
    <select name="in" aria-label="Search in">
        <?php foreach ($fields as $key => $name): ?>
            <option value="<?= $key ?>"<?= $key === $field ? ' selected' : '' ?>><?= $name ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (is_upgraded()): ?>
        <select name="format" aria-label="Kind of report">
            <?php foreach (['' => 'All reports', 'full' => 'With details', 'legacy' => 'Legacy'] as $key => $name): ?>
                <option value="<?= $key ?>"<?= $key === $kind ? ' selected' : '' ?>><?= $name ?></option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>
    <select name="sort" aria-label="Order">
        <?php foreach ($orders as $key => $name): ?>
            <option value="<?= $key ?>"<?= $key === $order ? ' selected' : '' ?>><?= $name[0] ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Search</button>
</form>
<p class="quiet"><?= number_format($total) ?> <?= $total === 1 ? 'computer' : 'computers' ?><?= $filter ? ' found' : '' ?></p>
<?php if ($total === 0): ?>
    <p class="empty"><?= $filter ? 'Nothing matches. <a href="index.php">Show all</a>' : 'No computers yet. <a href="upload.php">Add yours</a>' ?></p>
<?php else: ?>
    <table class="list">
        <thead><tr><th>Computer</th><th>System</th><th>Processor</th><th>Graphics</th><th>Memory</th><?= is_upgraded() ? '<th>Report</th>' : '' ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): $row = normal_row($row); $cpu = (string) $row['cpu']; $gpu = (string) $row['gpu'];
            $details = details_of($row); $more = isset($details['gpus']) && is_array($details['gpus']) ? count($details['gpus']) - 1 : 0; ?>
            <tr>
                <td data-label="Computer">
                    <a class="name" href="view.php?id=<?= (int) $row['id'] ?>"><?= h($row['denomination'] ?? 'Unnamed') ?></a>
                    <small><?= h(implode(' · ', array_filter([$row['owner'], when_text($row['timestamp'])]))) ?></small>
                </td>
                <td data-label="System"><div class="part"><?= art(system_logo((string) $row['os'], (string) $row['version'])) ?>
                    <div><?= h(system_title($row) ?: 'Unknown') ?><small><?= h(ucfirst((string) $row['device'])) ?></small></div></div></td>
                <td data-label="Processor"><div class="part"><?= art(logo_name('cpu', $cpu, 'Unknown CPU')) ?>
                    <div><?= h($cpu === '' ? 'Unknown' : times($details['cpu']['packages'] ?? 1, short_cpu($cpu))) ?><small><?= $row['cores'] === null ? '' : h("$row[cores] cores") . ($row['threads'] === null ? '' : h(" · $row[threads] threads")) ?></small></div></div></td>
                <td data-label="Graphics"><div class="part"><?= art(logo_name('gpu', $gpu, 'Unknown GPU')) ?>
                    <div><?= h($gpu === '' ? 'Unknown' : short_gpu($gpu)) ?><small><?= h(implode(' · ', array_filter([$row['vram'] ? memory_text($row['vram']) : '', $more > 0 ? "$more more" : '']))) ?></small></div></div></td>
                <td data-label="Memory"><?= h(memory_text($row['ram'])) ?></td>
                <?php if (is_upgraded()): ?><td data-label="Report"><?= badge($row['format']) ?></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($pages > 1): ?>
        <nav class="pages" aria-label="Pages">
            <?= $page > 1 ? '<a rel="prev" href="' . h(page_link($page - 1)) . '">Previous</a>' : '' ?>
            <span>Page <?= $page ?> of <?= $pages ?></span>
            <?= $page < $pages ? '<a rel="next" href="' . h(page_link($page + 1)) . '">Next</a>' : '' ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<?php page_end();
