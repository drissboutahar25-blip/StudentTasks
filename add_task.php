
<?php
session_start();

require_once __DIR__ . '/config/db.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Générer un token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$erreur = '';
$titre = '';
$description = '';
$priorite = 'Moyenne';
$date_limite = '';

// Traitement du formulaire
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

    // Récupération des informations
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priorite = $_POST['priorite'] ?? 'Moyenne';
    $date_limite = $_POST['date_limite'] ?? '';

    // Validation des données
    if ($titre === '') {
        $erreur = 'Le titre est obligatoire.';
    } elseif (mb_strlen($titre) > 150) {
        $erreur = 'Le titre ne doit pas dépasser 150 caractères.';
    } elseif (!in_array(
        $priorite,
        ['Haute', 'Moyenne', 'Basse'],
        true
    )) {
        $erreur = 'Priorité invalide.';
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

        // Insertion sécurisée avec PDO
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

        // Redirection vers le dashboard
        header('Location: dashboard.php');
        exit;
    }
}

// Protection de l'affichage HTML
function e($valeur) {
    return htmlspecialchars(
        (string) $valeur,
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

    <title>Ajouter une tâche - StudentTask</title>

    <link rel="stylesheet"
          href="assets/css/style.css">
</head>

<body>

<header class="navbar">
    <a href="dashboard.php" class="logo">
        StudentTask
    </a>

    <div class="nav-user">
        <span>
            Bonjour,
            <?= e($_SESSION['nom'] ?? 'Étudiant') ?>
        </span>

        <a href="logout.php" class="btn btn-outline">
            Déconnexion
        </a>
    </div>
</header>

<main class="container">

    <div class="card">

        <h1>Ajouter une nouvelle tâche</h1>

        <p>Organisez vos activités universitaires.</p>

        <?php if ($erreur !== ''): ?>
            <p style="color: #dc2626;">
                <?= e($erreur) ?>
            </p>
        <?php endif; ?>

        <form method="POST"
              action="add_task.php">

            <!-- Protection CSRF -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <label for="titre">
                Titre de la tâche
            </label>

            <input
                type="text"
                id="titre"
                name="titre"
                placeholder="Ex : Préparer examen PHP"
                maxlength="150"
                value="<?= e($titre) ?>"
                required
            >

            <label for="description">
                Description
            </label>

            <textarea
                id="description"
                name="description"
                placeholder="Description de la tâche..."
            ><?= e($description) ?></textarea>

            <label for="priorite">
                Priorité
            </label>

            <select id="priorite" name="priorite">

                <?php foreach (
                    ['Haute', 'Moyenne', 'Basse'] as $p
                ): ?>
                    <option
                        value="<?= e($p) ?>"
                        <?= $priorite === $p ? 'selected' : '' ?>
                    >
                        <?= e($p) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label for="date_limite">
                Date limite
            </label>

            <input
                type="date"
                id="date_limite"
                name="date_limite"
                value="<?= e($date_limite) ?>"
            >

            <button
                type="submit"
                class="btn"
            >
                Ajouter la tâche
            </button>

            <a
                href="dashboard.php"
                class="btn btn-outline"
            >
                Annuler
            </a>

        </form>

    </div>

</main>

</body>
</html>
