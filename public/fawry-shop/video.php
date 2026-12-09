<?php
/**
 * HTTP Byte-Range (206 Partial Content) video streamer for guide-3d.mp4.
 * Enables instant chapter seeking and timeline scrubbing even on PHP's built-in server.
 */
declare(strict_types=1);

define('FP_APP', true);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/gate.php';
fp_enforce_coming_soon_gate('raw');

$file = __DIR__ . '/guide-3d.mp4';
if (!is_file($file)) {
    http_response_code(404);
    exit('Video not found');
}

$size = filesize($file);
if ($size === false || $size <= 0) {
    http_response_code(500);
    exit('Invalid video');
}

$start = 0;
$end = $size - 1;
$status = 200;

if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/i', $_SERVER['HTTP_RANGE'], $m)) {
    $reqStart = $m[1] !== '' ? (int) $m[1] : null;
    $reqEnd   = $m[2] !== '' ? (int) $m[2] : null;

    if ($reqStart === null && $reqEnd !== null) {
        $start = max(0, $size - $reqEnd);
        $end = $size - 1;
    } else {
        $start = $reqStart ?? 0;
        $end = ($reqEnd !== null && $reqEnd < $size) ? $reqEnd : ($size - 1);
    }

    if ($start > $end || $start >= $size) {
        http_response_code(416);
        header("Content-Range: bytes */{$size}");
        exit;
    }
    $status = 206;
}

$length = $end - $start + 1;

if (function_exists('session_write_close') && session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
while (ob_get_level() > 0) {
    ob_end_clean();
}

http_response_code($status);
header('Content-Type: video/mp4');
header('Accept-Ranges: bytes');
header('Content-Length: ' . $length);
header('Cache-Control: public, max-age=86400');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', (int) filemtime($file)) . ' GMT');
if ($status === 206) {
    header("Content-Range: bytes {$start}-{$end}/{$size}");
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
    exit;
}

$fp = fopen($file, 'rb');
if (!$fp) {
    http_response_code(500);
    exit;
}

fseek($fp, $start);
$remaining = $length;
$chunkSize = 65536;
while ($remaining > 0 && !feof($fp) && !connection_aborted()) {
    $read = (int) min($chunkSize, $remaining);
    $buf = fread($fp, $read);
    if ($buf === false || $buf === '') {
        break;
    }
    echo $buf;
    flush();
    $remaining -= strlen($buf);
}
fclose($fp);
