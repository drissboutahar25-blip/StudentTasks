
<?php

$url = getenv('mysql://u_cmy3bkdrt09o701qp5jw1v8yl:4142effca8bc33ccc38815276d08480e66a2bf1781c48ea3@ethiodeploy-shared-mysql:3306/a_cmy3bkdrt09o701qp5jw1v8yl');

try {
    if ($url) {
        // Connexion MySQL sur EthioDeploy
        $db = parse_url($url);

        if (
            $db === false ||
            !isset(
                $db['host'],
                $db['user'],
                $db['pass'],
                $db['path']
            )
        ) {
            throw new RuntimeException(
                'Configuration MySQL invalide.'
            );
        }

        $host = $db['host'];
        $port = $db['port'] ?? 3306;
        $dbname = ltrim($db['path'], '/');
        $username = rawurldecode($db['user']);
        $password = rawurldecode($db['pass']);

    } else {
        // Connexion locale XAMPP
        $host = getenv('DB_HOST') ?: 'localhost';
        $port = getenv('DB_PORT') ?: 3306;
        $dbname = getenv('DB_NAME') ?: 'studenttask_db';
        $username = getenv('DB_USER') ?: 'root';
        $password = getenv('DB_PASSWORD') ?: '';
    }

    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Erreur de connexion à la base de données.');
}
