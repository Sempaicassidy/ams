<?php
// processors/view_file.php
// Securely serve files (e.g., PDFs) from allowed directories under the project.

// Important: Do not expose arbitrary filesystem paths. Only serve from whitelisted bases.

$relative = isset($_GET['path']) ? (string)$_GET['path'] : '';
if ($relative === '') {
    http_response_code(404);
    echo 'Not Found';
    exit;
}

// Normalize separators and strip leading slashes/backslashes
$relative = str_replace(['\\'], '/', $relative);
$relative = ltrim($relative, '/');

$projectRoot = realpath(__DIR__ . '/..'); // .../pmctemo
if ($projectRoot === false) {
    http_response_code(500);
    echo 'Server error';
    exit;
}

// Whitelisted base directories relative to project root
$allowedBases = [
    $projectRoot . '/assets',
    $projectRoot . '/uploads',
    $projectRoot, // allow paths already relative to project root like assets/manuals/...
];

$targetPath = null;
foreach ($allowedBases as $base) {
    $candidate = realpath($base . '/' . $relative);
    if ($candidate !== false && strpos($candidate, $base) === 0 && is_file($candidate)) {
        $targetPath = $candidate;
        break;
    }
}

if ($targetPath === null) {
    // If the path is actually an absolute http(s) URL, redirect (optional)
    if (preg_match('/^https?:\/\//i', $relative)) {
        header('Location: ' . $relative);
        exit;
    }
    http_response_code(404);
    echo 'Not Found';
    exit;
}

// Detect mime type
$ext = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
$mime = 'application/octet-stream';
if ($ext === 'pdf') $mime = 'application/pdf';
elseif ($ext === 'png') $mime = 'image/png';
elseif ($ext === 'jpg' || $ext === 'jpeg') $mime = 'image/jpeg';
elseif ($ext === 'gif') $mime = 'image/gif';

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
// Allow inline display for PDFs/images
header('Content-Disposition: inline; filename="' . basename($targetPath) . '"');
header('Content-Length: ' . filesize($targetPath));
readfile($targetPath);
exit;
