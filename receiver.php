<?php
// Takes reports: JSON from the app, or a file from upload.php.
// The app gets a JSON answer with a status code, a person gets a page.

require __DIR__ . '/lib/database.php';
require __DIR__ . '/lib/report.php';

$fromForm = isset($_FILES['jsonFile']);

function answer(int $code, array $answer): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($answer, JSON_UNESCAPED_SLASHES);
    exit;
}

function refuse(int $code, string $message, bool $fromForm): void
{
    if ($fromForm) {
        header('Location: upload.php?error=' . rawurlencode($message), true, 303);
        exit;
    }
    answer($code, ['status' => 'error', 'message' => $message, 'newestFormat' => NEWEST_FORMAT]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: upload.php', true, 303);
    exit;
}

if ($fromForm) {
    $file = $_FILES['jsonFile'];
    $json = $file['error'] === UPLOAD_ERR_OK && $file['size'] <= MAX_REPORT_BYTES ? file_get_contents($file['tmp_name']) : '';
} else {
    $json = (string) file_get_contents('php://input', false, null, 0, MAX_REPORT_BYTES + 1);
}
if ($json === '') {
    refuse(400, 'No JSON data provided', $fromForm);
}

try {
    $report = parse_report($json);
    $id = save_report($report);
} catch (InvalidArgumentException $problem) {
    refuse(400, $problem->getMessage(), $fromForm);
} catch (Throwable $problem) {
    error_log((string) $problem);
    refuse(500, 'The server could not save the report', $fromForm);
}

if ($fromForm) {
    header("Location: view.php?id=$id&new=1", true, 303);
    exit;
}
answer(200, [
    'status' => 'ok',
    'format' => $report['format'],
    'newestFormat' => NEWEST_FORMAT,
    'saved' => $report['details'] === null || is_upgraded() ? 'full' : 'basic',
    'id' => $id,
    'url' => "view.php?id=$id",
]);
