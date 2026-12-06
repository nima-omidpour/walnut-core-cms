<?php

declare(strict_types=1);

// Zips a folder the same way every time (task 2.2): sorted entries, fixed modification time,
// folders 0755 and files 0644 (artisan 0755), no top-level folder. The same input gives the
// same bytes, so a checksum can be reproduced.
//
//   php zip.php <folder> <output.zip>

if (PHP_SAPI !== 'cli' || $argc !== 3) {
    fwrite(STDERR, "usage: php zip.php <folder> <output.zip>\n");
    exit(2);
}

[, $source, $target] = $argv;
$source = realpath($source) ?: '';

if ($source === '' || ! is_dir($source)) {
    fwrite(STDERR, "error: folder not found\n");
    exit(1);
}

$zip = new ZipArchive;
if (is_file($target)) {
    unlink($target);
}
if ($zip->open($target, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
    fwrite(STDERR, "error: cannot create {$target}\n");
    exit(1);
}

$entries = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST,
);

foreach ($iterator as $item) {
    if ($item->isLink()) {
        fwrite(STDERR, 'error: symlink in release: '.$item->getPathname()."\n");
        exit(1);
    }

    $entries[substr($item->getPathname(), strlen($source) + 1)] = $item->isDir();
}

ksort($entries, SORT_STRING);

// 2020-01-01 00:00:00 UTC: zip stores local time; any fixed value keeps the bytes stable.
$time = 1577836800;

foreach ($entries as $relative => $isDirectory) {
    $name = str_replace('\\', '/', $relative);

    if ($isDirectory) {
        $zip->addEmptyDir($name);
        $mode = 0755;
    } else {
        $zip->addFile($source.'/'.$relative, $name);
        $mode = $name === 'artisan' ? 0755 : 0644;
    }

    $zip->setMtimeName($name.($isDirectory ? '/' : ''), $time);
    $zip->setExternalAttributesName(
        $name.($isDirectory ? '/' : ''),
        ZipArchive::OPSYS_UNIX,
        (($isDirectory ? 0040000 : 0100000) | $mode) << 16,
    );
}

if (! $zip->close()) {
    fwrite(STDERR, "error: could not write the zip\n");
    exit(1);
}

printf("%d entries, %.1f MB\n", count($entries), filesize($target) / 1048576);
