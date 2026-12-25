
<?php
session_start();
require_once __DIR__ . '/config/db.php';

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $erreur = "Veuillez remplir tous les champs.";
    } else {
        $stmt = $pdo->prepare(
            "SELECT id, nom, password FROM users WHERE email = ?"
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nom'] = $user['nom'];

            header("Location: dashboard.php");
            exit;
        }

        $erreur = "Email ou mot de passe incorrect.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - StudentTask</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="card">
        <h1>Connexion - StudentTask</h1>

        <?php if ($erreur): ?>
            <p><?= htmlspecialchars($erreur) ?></p>
        <?php endif; ?>

        <form method="POST">
            <input type="email" name="email"
                   placeholder="Adresse email" required>
            <input type="password" name="password"
                   placeholder="Mot de passe" required>
            <button class="btn" type="submit">
                Se connecter
            </button>
        </form>

        <p>Pas de compte ?
            <a href="register.php">S'inscrire</a>
        </p>
    </div>
</div>
</body>
</html>
