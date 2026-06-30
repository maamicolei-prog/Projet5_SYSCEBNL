<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

$where = [];
$params = [];

if ($search) {
    $where[] = "(p.nom LIKE ? OR p.code LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter === 'en_cours') {
    $where[] = "p.statut = 'en_cours'";
} elseif ($filter === 'termine') {
    $where[] = "p.statut = 'termine'";
} elseif ($filter === 'preparation') {
    $where[] = "p.statut = 'preparation'";
}

$whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";

$sql = "
    SELECT p.*, e.nom as entite_nom, b.nom as bailleur_nom
    FROM projets p
    JOIN entites e ON e.id = p.id_entite
    LEFT JOIN bailleurs b ON b.id = p.id_bailleur
    $whereClause
    ORDER BY p.nom
    LIMIT $offset, $perPage
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projets = $stmt->fetchAll();

$countSql = "SELECT COUNT(*) as total FROM projets p $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

$pageTitle = "Gestion des projets";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-project-diagram text-success"></i> Projets</h2>
        <a href="create.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Nouveau projet
        </a>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" 
                           placeholder="🔍 Rechercher..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-3">
                    <select name="filter" class="form-select">
                        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Tous</option>
                        <option value="preparation" <?= $filter === 'preparation' ? 'selected' : '' ?>>Préparation</option>
                        <option value="en_cours" <?= $filter === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                        <option value="termine" <?= $filter === 'termine' ? 'selected' : '' ?>>Terminé</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-success w-100">Filtrer</button>
                </div>
                <div class="col-md-2">
                    <a href="index.php" class="btn btn-secondary w-100">Réinitialiser</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Code</th>
                        <th>Statut</th>
                        <th>Budget</th>
                        <th>Début</th>
                        <th>Fin</th>
                        <th>Entité</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($projets)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted">Aucun projet trouvé</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($projets as $projet): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($projet['nom']) ?></strong></td>
                                <td><code><?= htmlspecialchars($projet['code']) ?></code></td>
                                <td>
                                    <span class="badge bg-<?= $projet['statut'] === 'en_cours' ? 'success' : ($projet['statut'] === 'termine' ? 'secondary' : 'warning') ?>">
                                        <?= htmlspecialchars($projet['statut']) ?>
                                    </span>
                                </td>
                                <td><?= number_format($projet['budget_total'], 0, ',', ' ') ?></td>
                                <td><?= date('d/m/Y', strtotime($projet['date_debut'])) ?></td>
                                <td><?= date('d/m/Y', strtotime($projet['date_fin'])) ?></td>
                                <td><?= htmlspecialchars($projet['entite_nom']) ?></td>
                                <td>
                                    <a href="edit.php?id=<?= $projet['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="delete.php?id=<?= $projet['id'] ?>" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="mt-3">
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&filter=<?= urlencode($filter) ?>">
                            <?= $i ?>
                        </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>

    <div class="text-muted small">Total : <?= $total ?> projet(s)</div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>