<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);
header('Content-Type: text/plain; charset=utf-8');

echo "Step 1: PHP is running. Version: " . PHP_VERSION . "\n";

$autoload = __DIR__ . '/vendor/autoload.php';
echo "Step 2: vendor/autoload.php exists? " . (is_file($autoload) ? 'YES' : 'NO - this is missing!') . "\n";

if (is_file($autoload)) {
    require $autoload;
    echo "Step 3: autoload.php loaded OK.\n";

    $edgeTtsFile = __DIR__ . '/vendor/afaya/edge-tts/src/Service/EdgeTTS.php';
    echo "Step 4: edge-tts package file exists? " . (is_file($edgeTtsFile) ? 'YES' : 'NO - this is missing!') . "\n";

    echo "Step 5: EdgeTTS class loadable? " . (class_exists('\Afaya\EdgeTTS\Service\EdgeTTS') ? 'YES' : 'NO') . "\n";
}

$configFile = __DIR__ . '/db/config.php';
echo "Step 6: db/config.php exists? " . (is_file($configFile) ? 'YES' : 'NO') . "\n";

echo "Step 7: Now trying to load db/config.php...\n";
require $configFile;
echo "Step 8: db/config.php loaded OK — database connected fine.\n";

echo "ALL GOOD.\n";
