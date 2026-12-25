<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$userId = $_SESSION['user_id'];
$erreur = '';
$succes = '';

$stmt = $pdo->prepare(
    "SELECT nom, email FROM users WHERE id = ?"
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Requête non autorisée.');
    }

    $nom = trim($_POST['nom'] ?? '');

    if ($nom === '' || mb_strlen($nom) > 100) {
        $erreur = 'Le nom doit contenir entre 1 et 100 caractères.';
    } else {
        $stmt = $pdo->prepare(
            "UPDATE users SET nom = ? WHERE id = ?"
        );
        $stmt->execute([$nom, $userId]);

        $_SESSION['nom'] = $nom;
        $user['nom'] = $nom;
        $succes = 'Profil modifié avec succès.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>Mon profil - StudentTask</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="navbar">
    <a href="dashboard.php" class="logo">StudentTask</a>
    <div class="nav-user">
        <a href="dashboard.php" class="btn btn-outline">
            Tableau de bord
        </a>
        <a href="logout.php" class="btn btn-outline">
            Déconnexion
        </a>
    </div>
</header>

<main class="container">
    <div class="card">
        <h1>Mon profil</h1>
        <p>Gérez vos informations personnelles.</p>

        <?php if ($erreur): ?>
            <p style="color:#dc2626;"><?= e($erreur) ?></p>
        <?php endif; ?>

        <?php if ($succes): ?>
            <p style="color:#15803d;"><?= e($succes) ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION['csrf_token']) ?>">

            <label for="nom">Nom complet</label>
            <input type="text" id="nom" name="nom"
                   maxlength="100" required
                   value="<?= e($user['nom']) ?>">

            <label for="email">Adresse email</label>
            <input type="email" id="email"
                   value="<?= e($user['email']) ?>"
                   disabled>

            <button type="submit" class="btn">
                Enregistrer les modifications
            </button>
        </form>
    </div>
</main>

</body>
</html>