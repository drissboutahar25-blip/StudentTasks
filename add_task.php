<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priorite = $_POST['priorite'] ?? 'Moyenne';
    $date_limite = $_POST['date_limite'] ?? '';

    if ($titre === '') {
        $erreur = "Le titre est obligatoire.";
    } elseif (!in_array($priorite, ['Haute', 'Moyenne', 'Basse'], true)) {
        $erreur = "Priorité invalide.";
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO tasks
            (user_id, titre, description, priorite, statut, date_limite)
            VALUES (?, ?, ?, ?, 'À faire', ?)"
        );

        $stmt->execute([
            $_SESSION['user_id'],
            $titre,
            $description,
            $priorite,
            $date_limite !== '' ? $date_limite : null
        ]);

        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajouter une tâche - StudentTask</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="card">
        <h1>Ajouter une tâche</h1>
        <?php if ($erreur): ?>
            <p><?= htmlspecialchars($erreur) ?></p>
        <?php endif; ?>

        <form method="POST">
            <input name="titre" maxlength="150"
                   placeholder="Titre" required>
            <textarea name="description"
                      placeholder="Description"></textarea>
            <select name="priorite">
                <option>Haute</option>
                <option selected>Moyenne</option>
                <option>Basse</option>
            </select>
            <input type="date" name="date_limite">
            <button class="btn" type="submit">Ajouter</button>
        </form>

        <p><a href="dashboard.php">Retour</a></p>
    </div>
</div>
</body>
</html>