<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    exit('Identifiant invalide.');
}

$stmt = $pdo->prepare(
    "SELECT * FROM tasks WHERE id = ? AND user_id = ?"
);
$stmt->execute([$id, $_SESSION['user_id']]);
$task = $stmt->fetch();

if (!$task) {
    http_response_code(404);
    exit('Tâche introuvable.');
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priorite = $_POST['priorite'] ?? '';
    $statut = $_POST['statut'] ?? '';
    $date_limite = $_POST['date_limite'] ?? '';

    if (
        $titre === '' ||
        !in_array($priorite, ['Haute','Moyenne','Basse'], true) ||
        !in_array($statut, ['À faire','En cours','Terminée'], true)
    ) {
        $erreur = 'Informations invalides.';
    } else {
        $update = $pdo->prepare(
            "UPDATE tasks SET
                titre = ?, description = ?, priorite = ?,
                statut = ?, date_limite = ?
             WHERE id = ? AND user_id = ?"
        );

        $update->execute([
            $titre, $description, $priorite, $statut,
            $date_limite !== '' ? $date_limite : null,
            $id, $_SESSION['user_id']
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
    <title>Modifier une tâche</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <div class="card">
        <h1>Modifier une tâche</h1>

        <?php if ($erreur): ?>
            <p><?= htmlspecialchars($erreur) ?></p>
        <?php endif; ?>

        <form method="POST">
            <input name="titre" required maxlength="150"
                value="<?= htmlspecialchars($task['titre']) ?>">

            <textarea name="description"><?= htmlspecialchars($task['description'] ?? '') ?></textarea>

            <select name="priorite">
                <?php foreach (['Haute','Moyenne','Basse'] as $p): ?>
                    <option value="<?= $p ?>"
                        <?= $task['priorite'] === $p ? 'selected' : '' ?>>
                        <?= $p ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="statut">
                <?php foreach (['À faire','En cours','Terminée'] as $s): ?>
                    <option value="<?= $s ?>"
                        <?= $task['statut'] === $s ? 'selected' : '' ?>>
                        <?= $s ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input type="date" name="date_limite"
                value="<?= htmlspecialchars($task['date_limite'] ?? '') ?>">

            <button class="btn" type="submit">Enregistrer</button>
        </form>

        <p><a href="dashboard.php">Retour</a></p>
    </div>
</div>
</body>
</html>
message.txt
4 Ko