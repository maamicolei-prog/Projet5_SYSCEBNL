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
    $where[] = "(don.nom LIKE ? OR d.numero_don LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter === 'affecte') {
    $where[] = "d.affectation = 'affecte'";
} elseif ($filter === 'libre') {
    $where[] = "d.affectation = 'libre'";
}

$whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";

$sql = "
    SELECT d.*, don.nom as donateur_nom, e.nom as entite_nom, p.nom as projet_nom
    FROM dons d
    JOIN donateurs don ON don.id = d.id_donateur
    JOIN entites e ON e.id = d.id_entite
    LEFT JOIN projets p ON p.id = d.id_projet
    $whereClause
    ORDER BY d.date_don DESC
    LIMIT $offset, $perPage
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$dons = $stmt->fetchAll();

$countSql = "SELECT COUNT(*) as total FROM dons d $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

$pageTitle = "Gestion des dons";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-gift text-success"></i> Dons</h2>
        <a href="create.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Nouveau don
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
                        <option value="affecte" <?= $filter === 'affecte' ? 'selected' : '' ?>>Affectés</option>
                        <option value="libre" <?= $filter === 'libre' ? 'selected' : '' ?>>Libres</option>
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
                        <th>N° Don</th>
                        <th>Donateur</th>
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Affectation</th>
                        <th>Projet</th>
                        <th>Reçu</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dons)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted">Aucun don trouvé</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dons as $don): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($don['numero_don']) ?></code></td>
                                <td><?= htmlspecialchars($don['donateur_nom']) ?></td>
                                <td><?= date('d/m/Y', strtotime($don['date_don'])) ?></td>
                                <td><strong><?= number_format($don['montant_fcfa'], 0, ',', ' ') ?></strong></td>
                                <td>
                                    <span class="badge bg-<?= $don['affectation'] === 'affecte' ? 'primary' : 'secondary' ?>">
                                        <?= htmlspecialchars($don['affectation'] ?? 'libre') ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($don['projet_nom'] ?? 'Libre') ?></td>
                                <td>
                                    <span class="badge bg-<?= $don['recu_emis'] ? 'success' : 'warning' ?>">
                                        <?= $don['recu_emis'] ? '✅ Émis' : '⏳ En attente' ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="edit.php?id=<?= $don['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="delete.php?id=<?= $don['id'] ?>" class="btn btn-sm btn-danger">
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

    <div class="text-muted small">Total : <?= $total ?> don(s)</div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>