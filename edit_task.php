
<?php
session_start();
require_once __DIR__ . '/config/db.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Générer le token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Vérifier l'identifiant
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(400);
    exit('Identifiant de tâche invalide.');
}

// Charger uniquement la tâche de l'utilisateur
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

    // Vérification CSRF
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        exit('Requête non autorisée : token CSRF invalide.');
    }

    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priorite = $_POST['priorite'] ?? '';
    $statut = $_POST['statut'] ?? '';
    $date_limite = $_POST['date_limite'] ?? '';

    if ($titre === '' || mb_strlen($titre) > 150) {
        $erreur = 'Titre invalide (150 caractères maximum).';
    } elseif (!in_array(
        $priorite,
        ['Haute', 'Moyenne', 'Basse'],
        true
    )) {
        $erreur = 'Priorité invalide.';
    } elseif (!in_array(
        $statut,
        ['À faire', 'En cours', 'Terminée'],
        true
    )) {
        $erreur = 'Statut invalide.';
    } elseif (
        $date_limite !== '' &&
        (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_limite) ||
            !checkdate(
                (int) substr($date_limite, 5, 2),
                (int) substr($date_limite, 8, 2),
                (int) substr($date_limite, 0, 4)
            )
        )
    ) {
        $erreur = 'Date limite invalide.';
    } else {

        $update = $pdo->prepare(
            "UPDATE tasks SET
                titre = ?,
                description = ?,
                priorite = ?,
                statut = ?,
                date_limite = ?
             WHERE id = ? AND user_id = ?"
        );

        $update->execute([
            $titre,
            $description,
            $priorite,
            $statut,
            $date_limite !== '' ? $date_limite : null,
            $id,
            $_SESSION['user_id']
        ]);

        header('Location: dashboard.php');
        exit;
    }

    // Préserver les valeurs du formulaire en cas d'erreur
    $task['titre'] = $titre;
    $task['description'] = $description;
    $task['priorite'] = $priorite;
    $task['statut'] = $statut;
    $task['date_limite'] = $date_limite;
}

function e($valeur) {
    return htmlspecialchars(
        (string)$valeur,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>Modifier une tâche - StudentTask</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="navbar">
    <a href="dashboard.php" class="logo">StudentTask</a>
    <div class="nav-user">
        <span>Bonjour, <?= e($_SESSION['nom'] ?? 'Étudiant') ?></span>
        <a href="logout.php" class="btn btn-outline">
            Déconnexion
        </a>
    </div>
</header>

<main class="container">
    <div class="card">
        <h1>Modifier une tâche</h1>

        <?php if ($erreur !== ''): ?>
            <p style="color:#dc2626;"><?= e($erreur) ?></p>
        <?php endif; ?>

        <form method="POST"
              action="edit_task.php?id=<?= (int)$id ?>">

            <input type="hidden" name="csrf_token"
                   value="<?= e($_SESSION['csrf_token']) ?>">

            <label for="titre">Titre de la tâche</label>
            <input type="text" id="titre" name="titre"
                   maxlength="150" required
                   value="<?= e($task['titre']) ?>">

            <label for="description">Description</label>
            <textarea id="description"
                      name="description"><?= e($task['description'] ?? '') ?></textarea>

            <label for="priorite">Priorité</label>
            <select id="priorite" name="priorite">
                <?php foreach (['Haute','Moyenne','Basse'] as $p): ?>
                    <option value="<?= e($p) ?>"
                        <?= $task['priorite'] === $p ? 'selected' : '' ?>>
                        <?= e($p) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="statut">Statut</label>
            <select id="statut" name="statut">
                <?php foreach (
                    ['À faire','En cours','Terminée'] as $s
                ): ?>
                    <option value="<?= e($s) ?>"
                        <?= $task['statut'] === $s ? 'selected' : '' ?>>
                        <?= e($s) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="date_limite">Date limite</label>
            <input type="date" id="date_limite"
                   name="date_limite"
                   value="<?= e($task['date_limite'] ?? '') ?>">

            <button class="btn" type="submit">
                Enregistrer
            </button>
            <a href="dashboard.php" class="btn btn-outline">
                Annuler
            </a>
        </form>
    </div>
</main>

</body>
</html>
