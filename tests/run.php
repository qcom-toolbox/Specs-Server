<?php
// Tests a running server through its web address, the way clients use it.
//   php tests/run.php http://127.0.0.1:8080 upgraded|legacy
// It adds reports, so only ever point it at a test database.

[, $server, $database] = $argv;
$upgraded = $database === 'upgraded';
$failures = 0;

function check(string $what, bool $right): void
{
    global $failures;
    if (!$right) {
        $failures++;
        echo "FAIL $what\n";
    }
}

/** Returns [status code, body, address it redirects to]. */
function request(string $url, ?string $body = null, string $type = 'application/json'): array
{
    $options = ['ignore_errors' => true, 'follow_location' => 0, 'timeout' => 10];
    if ($body !== null) {
        $options += ['method' => 'POST', 'header' => "Content-Type: $type", 'content' => $body];
    }
    $text = file_get_contents($url, false, stream_context_create(['http' => $options]));
    preg_match('/ (\d{3})/', $http_response_header[0], $code);
    $location = preg_grep('/^Location:/i', $http_response_header);
    return [(int) $code[1], (string) $text, $location ? trim(substr(reset($location), 9)) : ''];
}

function send(string $json): array
{
    global $server;
    [$code, $text] = request("$server/receiver.php", $json);
    return [$code, json_decode($text, true) ?: []];
}

function page(string $path): string
{
    global $server;
    [$code, $text] = request("$server/$path");
    check("$path answers 200, not $code", $code === 200);
    check("$path has no PHP problem", !preg_match('/(Warning|Notice|Deprecated|Fatal error)<\/b>|(Warning|Notice|Deprecated|Fatal error): /', $text));
    return $text;
}

// Exactly what versions of Specs before v0 send.
$legacy = ['os' => 'Windows 10', 'version' => '10.0', 'cpu' => 'Intel Core i5-12500T', 'cores' => '6', 'threads' => '12', 'gpu' => 'Intel UHD Graphics 770',
    'vram' => 'N/A', 'ram' => '32437', 'owner' => 'Old client', 'denomination' => 'Office PC', 'device' => 'desktop'];
[$code, $answer] = send(json_encode($legacy));
check('a legacy report is taken', $code === 200 && $answer['status'] === 'ok' && $answer['format'] === 'legacy');
$html = page($answer['url']);
check('a legacy report shows its values', strpos($html, 'Office PC') && strpos($html, 'i5-12500T') && strpos($html, '32 GB'));
check('it is marked legacy', $upgraded === (strpos($html, 'badge legacy') !== false));

$v0 = ['denomination' => 'New <b>PC</b> 你好', 'owner' => 'O\'Neil "x"', 'format' => 'v0', 'details' => [
    'client' => ['name' => 'Specs', 'version' => '3.0.0'],
    'memory' => ['slots' => 4, 'channels' => 2, 'modules' => [['slot' => 'A1', 'bytes' => 17179869184, 'type' => 'DDR5', 'manufacturer' => 'Corsair', 'configuredMts' => 6000, 'ratedCasLatency' => 30, 'latencyNs' => 10.0, 'bank' => 'CHANNEL A', 'serial' => 'SECRET1']]],
    'drives' => [['model' => 'Samsung SSD 990 PRO', 'bus' => 'NVMe', 'kind' => 'SSD', 'bytes' => 2000398934016, 'serial' => 'SECRET2']],
    'networks' => [['description' => 'Intel Wi-Fi', 'mac' => 'SECRET3', 'addresses' => ['SECRET4']]],
    'cpu' => ['name' => 'AMD EPYC 7763', 'packages' => 2, 'sockets' => 2, 'features' => ['AVX2', 'AES']],
    'gpus' => [['name' => 'NVIDIA RTX A6000', 'vramBytes' => 51539607552, 'memoryType' => 'GDDR6', 'memoryBytesPerSecond' => 768000000000], ['name' => 'NVIDIA RTX A4000']],
    'storage' => ['totalBytes' => 2000000000000, 'freeBytes' => 500000000000],
    'os' => ['name' => 'Windows 10 Pro', 'hostname' => 'SECRET5'],
]] + $legacy;
[$code, $answer] = send(json_encode($v0));
check('a v0 report is taken', $code === 200 && $answer['format'] === 'v0' && $answer['saved'] === ($upgraded ? 'full' : 'basic'));
$html = page($answer['url']);
check('names are shown as text, in any alphabet', strpos($html, 'New &lt;b&gt;PC&lt;/b&gt; ' . ($upgraded ? '你好' : '??')) !== false);
check('nothing private is shown', strpos($html, 'SECRET') === false);
if ($upgraded) {
    check('details are shown', strpos($html, 'DDR5') && strpos($html, 'Samsung SSD 990 PRO') && strpos($html, '6000 MT/s') && strpos($html, '2 TB'));
    check('every processor and card is counted', strpos($html, '2 × AMD EPYC 7763') && strpos($html, 'Graphics 2 of 2') && strpos($html, 'AVX2, AES'));
    check('memory is described', strpos($html, '48 GB GDDR6') && strpos($html, '768 GB/s') && strpos($html, 'CL30 (10 ns)') && strpos($html, '2 channels'));
    check('free space is shown', strpos($html, '500 GB free') !== false);
    $list = page('index.php?q=EPYC+corsair');
    check('the list counts them too', strpos($list, '2 × ') && strpos($list, '1 more'));
    $stats = page('stats.php');
    check('statistics have them', strpos($stats, 'CL30') && strpos($stats, 'GDDR6') && strpos($stats, '6000 MT/s'));
    check('it is not marked legacy', strpos($html, 'badge legacy') === false);
    check('details can be searched', strpos(page('index.php?q=corsair+ddr5'), 'New &lt;b&gt;') !== false);
    check('legacy reports can be left out', strpos(page('index.php?format=full'), 'Office PC') === false);
    check('and found', strpos(page('index.php?format=legacy'), 'New &lt;b&gt;') === false);
}

// A client from the future: more fields, and some gone.
[$code, $answer] = send(json_encode(['os' => 'Linux', 'version' => 'Arch Linux 7.0', 'cpu' => 'Rockchip RK3588', 'format' => 'v1', 'shiny' => [1, 2], 'details' => [
    'cpu' => ['name' => 'Rockchip RK3588', 'neuralCores' => 3, 'cacheBytes' => 1048576], 'quantum' => ['qubits' => 12, 'deep' => ['er' => 'yes']], 'gpus' => 'odd', 'memory' => ['modules' => [5, 'x']]]]));
check('a v1 report is taken', $code === 200 && $answer['format'] === 'v1');
$html = page($answer['url']);
check('what is new in it is shown', !$upgraded || strpos($html, 'Neural cores') && strpos($html, 'Quantum') && strpos($html, '1 MB'));

// A legacy client cannot send details, and odd tags do no harm.
foreach ([null, '', 'v', 'V0', 'v0; DROP', 'v99999', ['v0'], 7] as $tag) {
    [$code, $answer] = send(json_encode(['format' => $tag, 'details' => ['os' => ['name' => 'x']]] + $legacy));
    check('format ' . json_encode($tag) . ' counts as legacy', $code === 200 && $answer['format'] === 'legacy');
}

// Things of the wrong kind in every place must neither fail nor break a page.
foreach (['x', 5, 1.5, true, [], [[]], ['a' => ['b' => 1]], str_repeat('é', 250), null] as $odd) {
    $details = array_fill_keys(['client', 'os', 'cpu', 'gpus', 'memory', 'board', 'drives', 'displays', 'networks', 'battery', 'devices'], $odd);
    [$code, $answer] = send(json_encode(['os' => 'FreeBSD', 'format' => 'v0', 'details' => $details, 'cpu' => $odd, 'cores' => $odd, 'owner' => $odd]));
    check('odd values are taken', $code === 200);
    page($answer['url']);
    foreach ([['name', 'vendor', 'version', 'manufacturer', 'description', 'model'], ['bytes', 'width', 'height', 'kind', 'bus', 'type', 'vramBytes', 'modules', 'primary', 'healthPercent', 'packages', 'sockets', 'channels', 'slots', 'features', 'latencyNs', 'ratedCasLatency', 'memoryType', 'memoryBytesPerSecond', 'configuredMts', 'totalBytes', 'freeBytes']] as $keys) {
        $one = array_fill_keys($keys, $odd);
        $details = ['os' => $one, 'cpu' => $one, 'gpus' => [$one], 'memory' => ['modules' => [$one]] + $one, 'board' => $one, 'drives' => [$one], 'displays' => [$one, $one], 'networks' => [$one], 'storage' => $one, 'battery' => $one, 'devices' => [$one]];
        [$code, $answer] = send(json_encode(['os' => 'Mac OS X', 'version' => '15.4', 'format' => 'v0', 'details' => $details], JSON_UNESCAPED_UNICODE));
        check('odd values inside are taken', $code === 200);
        page($answer['url']);
    }
}

// What is refused, with a reason.
foreach (['no JSON' => 'hello', 'a list' => '[]', 'text' => '"os"', 'no hardware' => '{"owner":"x"}', 'nothing' => '', 'too much' => '{"os":"' . str_repeat('x', 300000) . '"}'] as $name => $body) {
    [$code, $answer] = send($body);
    check("$name is refused", $code === 400 && $answer['status'] === 'error' && $answer['message'] !== '');
}

// The form on upload.php.
$form = function (string $file): array {
    global $server;
    return request("$server/receiver.php", "--b\r\nContent-Disposition: form-data; name=\"jsonFile\"; filename=\"a.json\"\r\nContent-Type: text/plain\r\n\r\n$file\r\n--b--\r\n", 'multipart/form-data; boundary=b');
};
[$code, , $to] = $form("\xEF\xBB\xBF" . json_encode($v0));
check('a file is taken', $code === 303 && preg_match('/^view\.php\?id=\d+&new=1$/', $to));
[$code, , $to] = $form('nonsense');
check('a wrong file goes back to the form', $code === 303 && strpos($to, 'upload.php?error=') === 0);
check('with the reason', strpos(page($to), 'Invalid JSON data') !== false);

foreach (['', 'index.php', 'stats.php', 'upload.php', 'index.php?q=%25', "index.php?q='%22%3Cscript%3E", 'index.php?q[]=1&in[]=2&sort[]=3&format[]=4&page[]=5', 'index.php?page=999&sort=ram',
    'index.php?in=owner&q=old', 'index.php?q=%FF', 'index.php?q=%E4%BD%A0%E5%A5%BD', 'index.php?in=owner&q=%F0%9F%98%80', 'index.php?page=-5', 'upload.php?error[]=x'] as $path) {
    check("$path shows no script", strpos(page($path), '<script>') === false);
}
check('an unknown computer is a 404', request("$server/view.php?id=99999999")[0] === 404 && request("$server/view.php?id[]=1")[0] === 404);

echo $failures === 0 ? "All tests passed on a $database database\n" : "$failures failures on a $database database\n";
exit($failures === 0 ? 0 : 1);
