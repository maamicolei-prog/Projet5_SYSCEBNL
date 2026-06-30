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
    $where[] = "(d.nom LIKE ? OR d.email LIKE ? OR d.telephone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter === 'personne_physique') {
    $where[] = "d.type = 'personne_physique'";
} elseif ($filter === 'personne_morale') {
    $where[] = "d.type = 'personne_morale'";
}

$whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";

$sql = "
    SELECT d.*, e.nom as entite_nom 
    FROM donateurs d
    JOIN entites e ON e.id = d.id_entite
    $whereClause
    ORDER BY d.nom
    LIMIT $offset, $perPage
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$donateurs = $stmt->fetchAll();

$countSql = "SELECT COUNT(*) as total FROM donateurs d $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

$pageTitle = "Gestion des donateurs";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-users text-success"></i> Donateurs</h2>
        <a href="create.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Nouveau donateur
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
                        <option value="personne_physique" <?= $filter === 'personne_physique' ? 'selected' : '' ?>>Personnes physiques</option>
                        <option value="personne_morale" <?= $filter === 'personne_morale' ? 'selected' : '' ?>>Personnes morales</option>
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
                        <th>Type</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Pays</th>
                        <th>Entité</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($donateurs)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">Aucun donateur trouvé</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($donateurs as $donateur): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($donateur['nom']) ?></strong></td>
                                <td>
                                    <span class="badge bg-secondary">
                                        <?= htmlspecialchars($donateur['type']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($donateur['email'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($donateur['telephone'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($donateur['pays'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($donateur['entite_nom']) ?></td>
                                <td>
                                    <a href="edit.php?id=<?= $donateur['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="delete.php?id=<?= $donateur['id'] ?>" class="btn btn-sm btn-danger">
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

    <div class="text-muted small">Total : <?= $total ?> donateur(s)</div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>