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
    $where[] = "(nom LIKE ? OR sigle LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter === 'public') {
    $where[] = "type = 'public'";
} elseif ($filter === 'prive') {
    $where[] = "type = 'prive'";
} elseif ($filter === 'international') {
    $where[] = "type = 'international'";
}

$whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";

$sql = "SELECT b.*, e.nom as entite_nom 
        FROM bailleurs b
        JOIN entites e ON e.id = b.id_entite
        $whereClause
        ORDER BY b.nom
        LIMIT $offset, $perPage";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bailleurs = $stmt->fetchAll();

$countSql = "SELECT COUNT(*) as total FROM bailleurs b $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

$pageTitle = "Gestion des bailleurs";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-handshake text-success"></i> Bailleurs</h2>
        <a href="create.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Nouveau bailleur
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
                        <option value="all" <?= $filter === 'all' ? 'selected' : '' ?>>Tous</option>
                        <option value="public" <?= $filter === 'public' ? 'selected' : '' ?>>Public</option>
                        <option value="prive" <?= $filter === 'prive' ? 'selected' : '' ?>>Privé</option>
                        <option value="international" <?= $filter === 'international' ? 'selected' : '' ?>>International</option>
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
                        <th>Email</th>
                        <th>Contact</th>
                        <th>Entité</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bailleurs)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">Aucun bailleur trouvé</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bailleurs as $bailleur): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($bailleur['nom']) ?></strong></td>
                                <td><?= htmlspecialchars($bailleur['sigle']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $bailleur['type'] === 'international' ? 'primary' : ($bailleur['type'] === 'public' ? 'info' : 'secondary') ?>">
                                        <?= htmlspecialchars($bailleur['type']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($bailleur['email'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($bailleur['contact_nom'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($bailleur['entite_nom']) ?></td>
                                <td>
                                    <a href="edit.php?id=<?= $bailleur['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="delete.php?id=<?= $bailleur['id'] ?>" class="btn btn-sm btn-danger">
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

    <div class="text-muted small">Total : <?= $total ?> bailleur(s)</div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>