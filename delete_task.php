
<?php
session_start();

require_once __DIR__ . '/config/db.php';

// Vérifier la connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Autoriser uniquement POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}

// Vérifier le token CSRF
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Requête non autorisée.');
}

// Valider l'identifiant
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    exit('Identifiant invalide.');
}

// Supprimer uniquement la tâche du propriétaire
$stmt = $pdo->prepare(
    "DELETE FROM tasks WHERE id = ? AND user_id = ?"
);

$stmt->execute([
    $id,
    $_SESSION['user_id']
]);

header('Location: dashboard.php');
exit;
