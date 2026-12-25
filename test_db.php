
<?php
header('Content-Type: text/plain; charset=utf-8');

$url = getenv('DATABASE_URL');

if (!$url) {
    exit('ERROR: DATABASE_URL manquante');
}

if (!extension_loaded('pdo_mysql')) {
    exit('ERROR: pdo_mysql manquant');
}

$db = parse_url($url);

if (
    $db === false ||
    empty($db['host']) ||
    empty($db['path']) ||
    !isset($db['user'], $db['pass'])
) {
    exit('ERROR: DATABASE_URL invalide');
}

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $db['host'],
        $db['port'] ?? 3306,
        ltrim($db['path'], '/')
    );

    $pdo = new PDO(
        $dsn,
        rawurldecode($db['user']),
        rawurldecode($db['pass']),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5
        ]
    );

    echo "SUCCESS: MySQL connected\n";

    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    echo "users: " . (in_array('users', $tables) ? 'OK' : 'MISSING') . "\n";
    echo "tasks: " . (in_array('tasks', $tables) ? 'OK' : 'MISSING') . "\n";

} catch (PDOException $e) {
    echo "ERROR: SQLSTATE " . $e->getCode() . "\n";
    error_log("StudentTask MySQL diagnostic: " . $e->getMessage());
}
