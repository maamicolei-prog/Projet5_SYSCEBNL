<?php
session_start();
require_once __DIR__ . '/../../database.php';

// Vérifier que l'utilisateur est admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit();
}

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Filtres
$action = isset($_GET['action']) ? $_GET['action'] : '';
$table = isset($_GET['table']) ? $_GET['table'] : '';
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$date_debut = isset($_GET['date_debut']) ? $_GET['date_debut'] : date('Y-m-d', strtotime('-30 days'));
$date_fin = isset($_GET['date_fin']) ? $_GET['date_fin'] : date('Y-m-d');

// Construction de la requête
$where = [];
$params = [];

if ($action) {
    $where[] = "a.action = ?";
    $params[] = $action;
}
if ($table) {
    $where[] = "a.table_name = ?";
    $params[] = $table;
}
if ($user_id > 0) {
    $where[] = "a.id_user = ?";
    $params[] = $user_id;
}
if ($date_debut && $date_fin) {
    $where[] = "DATE(a.created_at) BETWEEN ? AND ?";
    $params[] = $date_debut;
    $params[] = $date_fin;
}

$whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";

// Récupérer les logs
$sql = "
    SELECT a.*, u.nom, u.prenom, u.email
    FROM audit_logs a
    JOIN users u ON u.id = a.id_user
    $whereClause
    ORDER BY a.created_at DESC
    LIMIT $offset, $perPage
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Compter le total
$countSql = "SELECT COUNT(*) as total FROM audit_logs a $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetch()['total'];
$totalPages = ceil($total / $perPage);

// Récupérer les listes pour les filtres
$actions = $pdo->query("SELECT DISTINCT action FROM audit_logs ORDER BY action")->fetchAll();
$tables = $pdo->query("SELECT DISTINCT table_name FROM audit_logs ORDER BY table_name")->fetchAll();
$users = $pdo->query("SELECT id, nom, prenom, email FROM users ORDER BY nom")->fetchAll();

$pageTitle = "Journal d'audit";
include __DIR__ . '/../../includes/header.php';
?>

<style>
    .audit-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    }
    .audit-card .card-header {
        background: white;
        border-bottom: 2px solid #1b5e20;
        border-radius: 12px 12px 0 0;
        font-weight: 600;
        padding: 15px 20px;
    }
    .badge-action {
        font-weight: 500;
        padding: 4px 12px;
        border-radius: 50px;
        font-size: 0.7rem;
        text-transform: uppercase;
    }
    .badge-login { background: #e8f5e9; color: #1b5e20; }
    .badge-logout { background: #ffebee; color: #c62828; }
    .badge-create { background: #e3f2fd; color: #0d47a1; }
    .badge-update { background: #fff3e0; color: #e65100; }
    .badge-delete { background: #ffebee; color: #c62828; }
    .badge-validate { background: #e8f5e9; color: #1b5e20; }
    .badge-other { background: #f5f5f5; color: #616161; }
    .filtre-form label {
        font-weight: 500;
        font-size: 0.85rem;
    }
</style>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-clipboard-list text-success"></i> Journal d'audit</h2>
        <div>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Imprimer
            </button>
            <a href="export_audit.php" class="btn btn-success">
                <i class="fas fa-file-excel"></i> Exporter Excel
            </a>
        </div>
    </div>

    <!-- Filtres -->
    <div class="card audit-card mb-3">
        <div class="card-header">
            <i class="fas fa-filter me-2"></i> Filtres
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3 filtre-form">
                <div class="col-md-2">
                    <label>Action</label>
                    <select name="action" class="form-select form-select-sm">
                        <option value="">Toutes</option>
                        <?php foreach ($actions as $a): ?>
                            <option value="<?= htmlspecialchars($a['action']) ?>" <?= $action === $a['action'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($a['action']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label>Table</label>
                    <select name="table" class="form-select form-select-sm">
                        <option value="">Toutes</option>
                        <?php foreach ($tables as $t): ?>
                            <option value="<?= htmlspecialchars($t['table_name']) ?>" <?= $table === $t['table_name'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t['table_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label>Utilisateur</label>
                    <select name="user_id" class="form-select form-select-sm">
                        <option value="0">Tous</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= $user_id == $u['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label>Date début</label>
                    <input type="date" name="date_debut" class="form-control form-control-sm" value="<?= htmlspecialchars($date_debut) ?>">
                </div>
                <div class="col-md-2">
                    <label>Date fin</label>
                    <input type="date" name="date_fin" class="form-control form-control-sm" value="<?= htmlspecialchars($date_fin) ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-success btn-sm w-100">
                        <i class="fas fa-search"></i> Filtrer
                    </button>
                    <a href="index.php" class="btn btn-secondary btn-sm w-100 ms-1">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tableau des logs -->
    <div class="card audit-card">
        <div class="card-body table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th style="width:15%;">Date/Heure</th>
                        <th style="width:15%;">Utilisateur</th>
                        <th style="width:12%;">Action</th>
                        <th style="width:12%;">Table</th>
                        <th style="width:8%;">ID</th>
                        <th style="width:15%;">IP</th>
                        <th style="width:23%;">Détails</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-info-circle"></i> Aucun log trouvé
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): 
                            $badgeClass = 'badge-other';
                            if ($log['action'] == 'LOGIN') $badgeClass = 'badge-login';
                            elseif ($log['action'] == 'LOGOUT') $badgeClass = 'badge-logout';
                            elseif ($log['action'] == 'CREATE') $badgeClass = 'badge-create';
                            elseif ($log['action'] == 'UPDATE') $badgeClass = 'badge-update';
                            elseif ($log['action'] == 'DELETE') $badgeClass = 'badge-delete';
                            elseif ($log['action'] == 'VALIDATE') $badgeClass = 'badge-validate';
                        ?>
                            <tr>
                                <td><small><?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?></small></td>
                                <td>
                                    <strong><?= htmlspecialchars($log['prenom'] . ' ' . $log['nom']) ?></strong>
                                    <br><small class="text-muted"><?= htmlspecialchars($log['email']) ?></small>
                                </td>
                                <td>
                                    <span class="badge-action <?= $badgeClass ?>">
                                        <?= htmlspecialchars($log['action']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($log['table_name']) ?></td>
                                <td><?= $log['record_id'] ?? '-' ?></td>
                                <td><small><?= htmlspecialchars($log['ip_address'] ?? '-') ?></small></td>
                                <td>
                                    <?php if ($log['anciennes_valeurs'] || $log['nouvelles_valeurs']): ?>
                                        <button class="btn btn-sm btn-outline-secondary" type="button" 
                                                data-bs-toggle="collapse" data-bs-target="#details<?= $log['id'] ?>">
                                            <i class="fas fa-eye"></i> Voir
                                        </button>
                                        <div class="collapse mt-1" id="details<?= $log['id'] ?>">
                                            <?php if ($log['anciennes_valeurs']): ?>
                                                <div class="small text-danger">
                                                    <strong>Avant :</strong> 
                                                    <?= htmlspecialchars(substr($log['anciennes_valeurs'], 0, 100)) ?>
                                                    <?= strlen($log['anciennes_valeurs']) > 100 ? '...' : '' ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($log['nouvelles_valeurs']): ?>
                                                <div class="small text-success">
                                                    <strong>Après :</strong> 
                                                    <?= htmlspecialchars(substr($log['nouvelles_valeurs'], 0, 100)) ?>
                                                    <?= strlen($log['nouvelles_valeurs']) > 100 ? '...' : '' ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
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
                        <a class="page-link" href="?page=<?= $i ?>&action=<?= urlencode($action) ?>&table=<?= urlencode($table) ?>&user_id=<?= $user_id ?>&date_debut=<?= urlencode($date_debut) ?>&date_fin=<?= urlencode($date_fin) ?>">
                            <?= $i ?>
                        </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>

    <div class="text-muted small">Total : <?= $total ?> enregistrement(s)</div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>