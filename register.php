
<?php
session_start();
require_once __DIR__ . '/config/db.php';

$erreur = '';
$succes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($password) < 8) {
        $erreur = "Vérifiez vos informations (8 caractères minimum).";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {
            $erreur = "Cet email existe déjà.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (nom, email, password) VALUES (?, ?, ?)"
            );
            $stmt->execute([$nom, $email, $hash]);
            $succes = "Compte créé ! Vous pouvez vous connecter.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription - StudentTask</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="card">
        <h1>StudentTask - Inscription</h1>
        <?php if ($erreur): ?>
            <p><?= htmlspecialchars($erreur) ?></p>
        <?php endif; ?>
        <?php if ($succes): ?>
            <p><?= htmlspecialchars($succes) ?></p>
        <?php endif; ?>
        <form method="POST">
            <input name="nom" placeholder="Nom complet" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password"
                   placeholder="Mot de passe (8 caractères minimum)"
                   minlength="8" required>
            <button class="btn" type="submit">S'inscrire</button>
        </form>
        <p><a href="login.php">Déjà inscrit ? Connexion</a></p>
    </div>
</div>
</body>
</html>
