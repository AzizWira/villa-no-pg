<?php

$requiredPhp = '8.3.0';
$extensions = [
    'ctype',
    'fileinfo',
    'mbstring',
    'openssl',
    'pdo',
    'pdo_mysql',
    'tokenizer',
    'xml',
    'curl',
];

$ok = true;

echo "N2K Villa Portal - Pemeriksaan Environment\n";
echo "=========================================\n";
echo 'PHP executable : '.PHP_BINARY.PHP_EOL;
echo 'PHP version    : '.PHP_VERSION.PHP_EOL;

if (version_compare(PHP_VERSION, $requiredPhp, '<')) {
    echo "[GAGAL] Laravel 13 membutuhkan PHP >= {$requiredPhp}.\n";
    $ok = false;
} else {
    echo "[OK] Versi PHP memenuhi syarat Laravel 13.\n";
}

echo PHP_EOL."Ekstensi PHP:\n";
foreach ($extensions as $extension) {
    $loaded = extension_loaded($extension);
    echo sprintf("[%s] %s\n", $loaded ? 'OK' : 'GAGAL', $extension);
    if (!$loaded) {
        $ok = false;
    }
}

echo PHP_EOL;
if ($ok) {
    echo "Environment PHP siap untuk menjalankan project.\n";
    exit(0);
}

echo "Ada requirement yang belum aktif. Periksa php.ini yang digunakan oleh PHP CLI dengan: php --ini\n";
exit(1);
