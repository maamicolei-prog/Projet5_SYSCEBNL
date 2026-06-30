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
    $where[] = "(dp.description LIKE ? OR dp.numero_piece LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter === 'valide') {
    $where[] = "dp.statut = 'valide'";
} elseif ($filter === 'brouillon') {
    $where[] = "dp.statut = 'brouillon'";
} elseif ($filter === 'soumis') {
    $where[] = "dp.statut = 'soumis'";
} elseif ($filter === 'rejete') {
    $where[] = "dp.statut = 'rejete'";
}

$whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";

$sql = "
    SELECT dp.*, e.nom as entite_nom, p.nom as projet_nom
    FROM depenses dp
    JOIN entites e ON e.id = dp.id_entite
    JOIN projets p ON p.id = dp.id_projet
    $whereClause
    ORDER BY dp.date_depense DESC
    LIMIT $offset, $perPage
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$depenses = $stmt->fetchAll();

$countSql = "SELECT COUNT(*) as total FROM depenses dp $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

$pageTitle = "Gestion des dépenses";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-receipt text-success"></i> Dépenses</h2>
        <a href="create.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Nouvelle dépense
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
                        <option value="brouillon" <?= $filter === 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
                        <option value="soumis" <?= $filter === 'soumis' ? 'selected' : '' ?>>Soumis</option>
                        <option value="valide" <?= $filter === 'valide' ? 'selected' : '' ?>>Validé</option>
                        <option value="rejete" <?= $filter === 'rejete' ? 'selected' : '' ?>>Rejeté</option>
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
                        <th>N° Pièce</th>
                        <th>Description</th>
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Compte</th>
                        <th>Statut</th>
                        <th>Projet</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($depenses)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted">Aucune dépense trouvée</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($depenses as $depense): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($depense['numero_piece']) ?></code></td>
                                <td><?= htmlspecialchars(substr($depense['description'], 0, 30)) ?>...</td>
                                <td><?= date('d/m/Y', strtotime($depense['date_depense'])) ?></td>
                                <td><strong><?= number_format($depense['montant'], 0, ',', ' ') ?></strong></td>
                                <td><?= htmlspecialchars($depense['compte_comptable']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $depense['statut'] === 'valide' ? 'success' : ($depense['statut'] === 'rejete' ? 'danger' : ($depense['statut'] === 'soumis' ? 'warning' : 'secondary')) ?>">
                                        <?= htmlspecialchars($depense['statut']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($depense['projet_nom']) ?></td>
                                <td>
                                    <a href="edit.php?id=<?= $depense['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="delete.php?id=<?= $depense['id'] ?>" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    <?php if ($depense['statut'] !== 'valide'): ?>
                                        <a href="valider.php?id=<?= $depense['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Valider cette dépense ?')">
                                            <i class="fas fa-check"></i>
                                        </a>
                                    <?php endif; ?>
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

    <div class="text-muted small">Total : <?= $total ?> dépense(s)</div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>