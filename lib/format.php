<?php
// Turns values into text for people.

function h($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function decimals(float $value): string
{
    $digits = $value >= 100 ? 0 : ($value >= 10 ? 1 : 2);
    $text = number_format($value, $digits, '.', '');
    return strpos($text, '.') === false ? $text : rtrim(rtrim($text, '0'), '.');
}

/** Memory counts in 1024, drives in 1000, as on their boxes. */
function size_text($bytes, int $step = 1024): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
    $value = (float) $bytes;
    for ($i = 0; $value >= $step && $i < 5; $i++) {
        $value /= $step;
    }
    return decimals($value) . ' ' . $units[$i];
}

function megabytes_text($megabytes): string
{
    return $megabytes === null ? 'Unknown' : size_text($megabytes * 1048576.0);
}

/** Installed memory is a little less than what was bought: 32,680 MB is shown as 32 GB. */
function memory_text($megabytes): string
{
    if ($megabytes === null) {
        return 'Unknown';
    }
    $gigabytes = $megabytes / 1024;
    foreach ([1, 2, 3, 4, 6, 8, 12, 16, 18, 20, 24, 32, 36, 40, 48, 64, 96, 128, 192, 256, 384, 512, 768, 1024] as $sold) {
        if ($gigabytes <= $sold && $gigabytes > $sold * 0.93) {
            return "$sold GB";
        }
    }
    return megabytes_text($megabytes);
}

function short_cpu(string $name): string
{
    $short = preg_replace(['/\(.*?\)/', '/\s*@?\s*\d+(\.\d+)?\s*GHz/i', '/\b\d{1,2}(st|nd|rd|th)\s+gen\b/i', '/\s+\d+-core\b|\s+(CPU|Processor)\b/i', '/\s+/'],
        ['', '', '', '', ' '], $name);
    return trim($short) === '' ? $name : trim($short);
}

function short_gpu(string $name): string
{
    return trim(preg_replace(['/\((R|TM|C)\)/i', '/\s+/'], ['', ' '], $name));
}

/** "Linux" with version "Arch Linux 6.14.3" is Arch Linux 6.14.3; "Windows 11" is version 10.0 for Java, which helps nobody. */
function system_title(array $row): string
{
    $os = (string) $row['os'];
    $version = (string) $row['version'];
    if (stripos($os, 'windows') === 0) {
        return $os;
    }
    if (preg_match('/^(linux|gnu|unix)/i', $os)) {
        return $version === '' ? $os : $version;
    }
    if (stripos($os, 'mac') === 0) {
        return trim("macOS $version");
    }
    return stripos($version, $os) === 0 ? $version : trim("$os $version");
}

/** "maxCapacityBytes" is "Max capacity". */
function words(string $key): string
{
    $words = preg_replace('/(BytesPerSecond|Bytes|Hz|Mts|Watts|Bits|Wh|Ns)$/', '', $key);
    $words = strtolower(trim(preg_replace(['/_+/', '/(?<=[a-z\d])(?=[A-Z])/'], ' ', $words === '' ? $key : $words)));
    return ucfirst($words);
}

/** A value from the details, its unit taken from the end of its key. */
function value_text(string $key, $value): string
{
    if (is_bool($value)) {
        return $value ? 'Yes' : 'No';
    }
    if (is_int($value) || is_float($value)) {
        $units = ['Mts' => ' MT/s', 'Watts' => ' W', 'Wh' => ' Wh', 'Ns' => ' ns', 'Percent' => '%', 'Hours' => ' h', 'Inches' => '″', 'Bits' => '-bit'];
        if (preg_match('/BytesPerSecond$/', $key)) {
            return decimals($value / 1e9) . ' GB/s';
        }
        if (preg_match('/^bytes(Read|Written)/', $key)) {
            return size_text($value, 1000);
        }
        if (preg_match('/bytes$/i', $key)) {
            return size_text($value);
        }
        if ($key === 'bitsPerSecond') {
            return $value >= 1e9 ? decimals($value / 1e9) . ' Gb/s' : decimals($value / 1e6) . ' Mb/s';
        }
        if ($key === 'refreshHz') {
            return decimals($value) . ' Hz';
        }
        if (preg_match('/hz$/i', $key)) {
            return $value >= 1e9 ? decimals($value / 1e9) . ' GHz' : decimals($value / 1e6) . ' MHz';
        }
        foreach ($units as $end => $unit) {
            if (substr($key, -strlen($end)) === $end) {
                return decimals($value) . $unit;
            }
        }
        return is_int($value) ? (string) $value : decimals($value);
    }
    if (is_array($value)) {
        $parts = [];
        foreach ($value as $k => $v) {
            $parts[] = (is_int($k) ? '' : words($k) . ': ') . value_text((string) $k, $v);
        }
        return implode(', ', $parts);
    }
    return (string) $value;
}

/** "2 × AMD EPYC 7763" when there are two. */
function times($count, string $name): string
{
    return is_int($count) && $count > 1 && $count < 1000 ? "$count × $name" : $name;
}

function when_text(?string $timestamp): string
{
    return $timestamp === null ? '' : date('j M Y', strtotime($timestamp));
}
