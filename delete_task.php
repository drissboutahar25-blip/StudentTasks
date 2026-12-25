<?php
session_start();
require_once DIR . '/config/db.php';

if (!isset($SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}

if (
    !isset($SESSION['csrf_token']) ||
    !hash_equals(
        $SESSION['csrf_token'],
        $POST['csrf_token'] ?? ''
    )
) {
    http_response_code(403);
    exit('Requête non autorisée.');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    exit('Identifiant invalide.');
}

$stmt = $pdo->prepare(
    "DELETE FROM tasks WHERE id = ? AND user_id = ?"
);

$stmt->execute([$id, $SESSION['user_id']]);

header('Location: dashboard.php');
exit;