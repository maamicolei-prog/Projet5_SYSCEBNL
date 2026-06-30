<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

$where = [];
$params = [];

if ($search) {
    $where[] = "(nom LIKE ? OR sigle LIKE ? OR ninea LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter === 'ong') {
    $where[] = "type = 'ong'";
} elseif ($filter === 'association') {
    $where[] = "type = 'association'";
} elseif ($filter === 'actif') {
    $where[] = "actif = 1";
} elseif ($filter === 'inactif') {
    $where[] = "actif = 0";
}

$whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";

// Récupérer les entités
$sql = "SELECT * FROM entites $whereClause ORDER BY nom LIMIT $offset, $perPage";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$entites = $stmt->fetchAll();

$countSql = "SELECT COUNT(*) as total FROM entites $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

$pageTitle = "Gestion des entités";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-building text-success"></i> Entités (ONG / Associations)</h2>
        <a href="create.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Nouvelle entité
        </a>
    </div>

    <!-- Filtres -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" 
                           placeholder="🔍 Rechercher..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-3">
                    <select name="filter" class="form-select">
                        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Toutes</option>
                        <option value="ong" <?= $filter === 'ong' ? 'selected' : '' ?>>ONG</option>
                        <option value="association" <?= $filter === 'association' ? 'selected' : '' ?>>Associations</option>
                        <option value="actif" <?= $filter === 'actif' ? 'selected' : '' ?>>Actives</option>
                        <option value="inactif" <?= $filter === 'inactif' ? 'selected' : '' ?>>Inactives</option>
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

    <!-- Tableau -->
    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Sigle</th>
                        <th>Type</th>
                        <th>Régime</th>
                        <th>NINEA</th>
                        <th>Responsable</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($entites)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted">Aucune entité trouvée</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($entites as $entite): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($entite['nom']) ?></strong></td>
                                <td><?= htmlspecialchars($entite['sigle']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $entite['type'] === 'ong' ? 'primary' : 'info' ?>">
                                        <?= htmlspecialchars($entite['type']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?= htmlspecialchars($entite['regime_comptable']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($entite['ninea'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($entite['responsable_nom'] ?? '-') ?></td>
                                <td>
                                    <span class="badge bg-<?= $entite['actif'] ? 'success' : 'danger' ?>">
                                        <?= $entite['actif'] ? 'Actif' : 'Inactif' ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="edit.php?id=<?= $entite['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="delete.php?id=<?= $entite['id'] ?>" class="btn btn-sm btn-danger">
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

    <!-- Pagination -->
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

    <div class="text-muted small">Total : <?= $total ?> entité(s)</div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>