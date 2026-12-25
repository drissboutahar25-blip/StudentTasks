
<?php
header('Content-Type: text/plain; charset=utf-8');

$url = getenv('DATABASE_URL');

echo "DATABASE_URL: " .
    ($url ? "AVAILABLE" : "MISSING") . "\n";

echo "PDO: " .
    (class_exists('PDO') ? "AVAILABLE" : "MISSING") . "\n";

echo "pdo_mysql: " .
    (extension_loaded('pdo_mysql') ? "AVAILABLE" : "MISSING") . "\n";

if ($url) {
    $db = parse_url($url);

    echo "URL parsing: " .
        ($db !== false ? "OK" : "FAILED") . "\n";

    echo "MySQL protocol: " .
        (($db['scheme'] ?? '') === 'mysql' ? "OK" : "INVALID") . "\n";
}
