<?php
// Reads a report sent by Specs, whatever its version.
//
// Every report has the same basic fields, so any client can send to any server:
//   os, version, cpu, cores, threads, gpu, vram, ram, owner, denomination, device
// From v0 on it also has "format": "v0" and "details" with everything else. Reports without a format are legacy.
// A newer format than this server knows is welcome: its details are kept and shown as well as possible.

const NEWEST_FORMAT = 'v0';
const MAX_REPORT_BYTES = 262144;

/** Returns the values to store, by column. Throws InvalidArgumentException with a message for the sender. */
function parse_report(string $json): array
{
    if (strlen($json) > MAX_REPORT_BYTES) {
        throw new InvalidArgumentException('The report is too large');
    }
    $data = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $json), true, 32);
    if (!is_array($data)) {
        throw new InvalidArgumentException('Invalid JSON data');
    }
    $report = [
        'os' => clean_text($data['os'] ?? null, 100),
        'version' => clean_text($data['version'] ?? null, is_upgraded() ? 100 : 50),
        'cpu' => clean_text($data['cpu'] ?? null, is_upgraded() ? 255 : 100),
        'cores' => clean_number($data['cores'] ?? null),
        'threads' => clean_number($data['threads'] ?? null),
        'gpu' => clean_text($data['gpu'] ?? null, is_upgraded() ? 255 : 100),
        'vram' => clean_number($data['vram'] ?? null),
        'ram' => clean_number($data['ram'] ?? null),
        'owner' => clean_text($data['owner'] ?? null, 100),
        'denomination' => clean_text($data['denomination'] ?? null, 100),
        'device' => clean_text($data['device'] ?? null, 50),
    ];
    if ($report['os'] === null && $report['cpu'] === null && $report['gpu'] === null) {
        throw new InvalidArgumentException('Missing required data: a report needs at least an os, cpu or gpu');
    }
    $format = $data['format'] ?? null;
    $report['format'] = is_string($format) && preg_match('/^v\d{1,4}$/', $format) ? $format : 'legacy';
    $report['details'] = null;
    if ($report['format'] !== 'legacy' && is_array($data['details'] ?? null)) {
        $details = clean_details($data['details']);
        $report['details'] = $details ? json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) : null;
    }
    return $report;
}

/** Saves a report and returns its number. */
function save_report(array $report): int
{
    $report = array_intersect_key($report, array_flip(columns()));
    $sql = 'INSERT INTO system_specs (' . implode(', ', array_keys($report)) . ') VALUES (' . implode(', ', array_fill(0, count($report), '?')) . ')';
    try {
        query($sql, array_values($report));
    } catch (mysqli_sql_exception $problem) {
        if (!is_foreign_alphabet($problem)) {
            throw $problem;
        }
        // A legacy table may not know every alphabet. A name with question marks is better than no report.
        query($sql, array_map(function ($value) {
            return is_string($value) ? preg_replace('/[^\x20-\x7E]/u', '?', $value) : $value;
        }, array_values($report)));
    }
    return (int) db()->insert_id;
}

function clean_text($value, int $longest): ?string
{
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        return null;
    }
    $text = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string) $value));
    if ($text === '') {
        return null;
    }
    // Characters, not bytes, without needing the mbstring extension.
    return preg_match('/^.{0,' . $longest . '}/us', $text, $m) ? $m[0] : null;
}

/** Clients send numbers as text, "N/A" or -1 when they do not know. */
function clean_number($value): ?int
{
    return is_numeric($value) && $value >= 0 && $value <= 2147483647 ? (int) $value : null;
}

/** Keeps details to a sane size, and drops what identifies a machine even if a client sends it: these pages are public. */
function clean_details(array $details, int $depth = 0): array
{
    $clean = [];
    foreach ($details as $key => $value) {
        if (count($clean) >= 64) {
            break;
        }
        if (is_string($key) && (strlen($key) > 40 || !preg_match('/^\w+$/', $key)
            || preg_match('/serial|uuid|^mac$|macaddress|^ip|address|hostname|username|password/i', $key))) {
            continue;
        }
        if (is_array($value)) {
            $value = $depth < 4 ? clean_details($value, $depth + 1) : [];
            if (!$value) {
                continue;
            }
        } elseif (is_string($value)) {
            $value = clean_text($value, 200);
        }
        if ($value !== null) {
            $clean[$key] = $value;
        }
    }
    return $clean;
}
