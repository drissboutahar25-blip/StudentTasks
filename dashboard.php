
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

$userId = $_SESSION['user_id'];
$recherche = trim($_GET['recherche'] ?? '');
$statut = $_GET['statut'] ?? '';
$priorite = $_GET['priorite'] ?? '';

$statuts = ['À faire', 'En cours', 'Terminée'];
$priorites = ['Haute', 'Moyenne', 'Basse'];

if (!in_array($statut, $statuts, true)) $statut = '';
if (!in_array($priorite, $priorites, true)) $priorite = '';

function e($valeur) {
    return htmlspecialchars((string)$valeur, ENT_QUOTES, 'UTF-8');
}

// Statistiques globales de l'utilisateur
$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(statut = 'À faire'), 0) AS a_faire,
        COALESCE(SUM(statut = 'En cours'), 0) AS en_cours,
        COALESCE(SUM(statut = 'Terminée'), 0) AS terminees
    FROM tasks
    WHERE user_id = ?
");
$stmt->execute([$userId]);
$stats = $stmt->fetch();

// Liste des tâches avec filtres
$sql = "SELECT * FROM tasks WHERE user_id = ?";
$params = [$userId];

if ($recherche !== '') {
    $sql .= " AND titre LIKE ?";
    $params[] = '%' . $recherche . '%';
}

if ($statut !== '') {
    $sql .= " AND statut = ?";
    $params[] = $statut;
}

if ($priorite !== '') {
    $sql .= " AND priorite = ?";
    $params[] = $priorite;
}

$sql .= " ORDER BY date_limite IS NULL,
                   date_limite ASC, id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$taches = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>Dashboard - StudentTask</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="navbar">
    <a href="dashboard.php" class="logo">StudentTask</a>
    <div class="nav-user">
        <span>Bonjour, <?= e($_SESSION['nom'] ?? 'Étudiant') ?></span>
        <a href="logout.php" class="btn btn-outline">Déconnexion</a>
    </div>
</header>

<main class="container">

    <div class="page-heading">
        <div>
            <h1>Tableau de bord</h1>
            <p>Organisez vos activités universitaires.</p>
        </div>
        <a class="btn" href="add_task.php">+ Nouvelle tâche</a>
    </div>

    <section class="stats-grid">
        <div class="stat-card">
            <span>Total des tâches</span>
            <strong><?= (int)$stats['total'] ?></strong>
        </div>
        <div class="stat-card">
            <span>À faire</span>
            <strong><?= (int)$stats['a_faire'] ?></strong>
        </div>
        <div class="stat-card">
            <span>En cours</span>
            <strong><?= (int)$stats['en_cours'] ?></strong>
        </div>
        <div class="stat-card">
            <span>Terminées</span>
            <strong><?= (int)$stats['terminees'] ?></strong>
        </div>
    </section>

    <section class="card">
        <h2>Mes tâches</h2>

        <form method="GET" class="filters">
            <input
                type="search"
                name="recherche"
                placeholder="Rechercher une tâche..."
                value="<?= e($recherche) ?>"
            >

            <select name="statut">
                <option value="">Tous les statuts</option>
                <?php foreach ($statuts as $s): ?>
                    <option value="<?= e($s) ?>"
                        <?= $statut === $s ? 'selected' : '' ?>>
                        <?= e($s) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="priorite">
                <option value="">Toutes les priorités</option>
                <?php foreach ($priorites as $p): ?>
                    <option value="<?= e($p) ?>"
                        <?= $priorite === $p ? 'selected' : '' ?>>
                        <?= e($p) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button class="btn" type="submit">Filtrer</button>
            <a class="btn btn-outline" href="dashboard.php">
                Réinitialiser
            </a>
        </form>

        <?php if (empty($taches)): ?>
            <p class="empty-state">
                Aucune tâche trouvée.
            </p>
        <?php else: ?>

            <div class="table-wrapper">
                <table class="task-table">
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Priorité</th>
                            <th>Statut</th>
                            <th>Date limite</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($taches as $t): ?>
                        <tr>
                            <td>
                                <strong><?= e($t['titre']) ?></strong>
                                <small><?= e($t['description'] ?? '') ?></small>
                            </td>
                            <td><?= e($t['priorite']) ?></td>
                            <td><?= e($t['statut']) ?></td>
                            <td><?= e($t['date_limite'] ?? '—') ?></td>
                            <td>
                                <div class="task-actions">
                                    <a class="btn btn-small"
                                       href="edit_task.php?id=<?= (int)$t['id'] ?>">
                                        Modifier
                                    </a>

                                    <form action="delete_task.php"
                                          method="POST"
                                          onsubmit="return confirm('Supprimer cette tâche ?')">
                                        <input type="hidden" name="id"
                                               value="<?= (int)$t['id'] ?>">
                                        <input type="hidden" name="csrf_token"
                                               value="<?= e($_SESSION['csrf_token']) ?>">
                                        <button class="btn btn-danger btn-small"
                                                type="submit">
                                            Supprimer
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>
    </section>

</main>
</body>
</html>
