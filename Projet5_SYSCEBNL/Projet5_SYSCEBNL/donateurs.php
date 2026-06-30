<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: login.php');
    exit();
}

// Récupérer les donateurs
$donateurs = $pdo->query("
    SELECT d.*, e.nom as entite_nom 
    FROM donateurs d
    JOIN entites e ON e.id = d.id_entite
    ORDER BY d.nom
")->fetchAll();

$pageTitle = "Gestion des donateurs";
include 'includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-users text-success"></i> Donateurs</h2>
        <a href="donateur_create.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Nouveau donateur
        </a>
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
                                    <a href="donateur_edit.php?id=<?= $donateur['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="donateur_delete.php?id=<?= $donateur['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer ce donateur ?')">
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

    <div class="text-muted small">Total : <?= count($donateurs) ?> donateur(s)</div>
</div>

<?php include 'includes/footer.php'; ?>