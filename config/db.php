
<?php

$url = getenv('mysql://u_cmy3bkdrt09o701qp5jw1v8yl:4142effca8bc33ccc38815276d08480e66a2bf1781c48ea3@ethiodeploy-shared-mysql:3306/a_cmy3bkdrt09o701qp5jw1v8yl');

if (!$url) {
    error_log('DATABASE_URL manquante');
    http_response_code(500);
    exit('Erreur de connexion à la base de données.');
}

$db = parse_url($url);

if (
    $db === false ||
    empty($db['host']) ||
    empty($db['path']) ||
    !isset($db['user'], $db['pass'])
) {
    error_log('DATABASE_URL invalide');
    http_response_code(500);
    exit('Erreur de connexion à la base de données.');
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
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 5,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {
    error_log('StudentTask DB: ' . $e->getMessage());
    http_response_code(500);
    exit('Erreur de connexion à la base de données.');
}
