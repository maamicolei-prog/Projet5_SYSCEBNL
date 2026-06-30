<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: index.php');
    exit();
}

// Récupérer l'entité pour l'audit
$stmt = $pdo->prepare("SELECT * FROM entites WHERE id = ?");
$stmt->execute([$id]);
$entite = $stmt->fetch();

if (!$entite) {
    header('Location: index.php');
    exit();
}

$error = null;

if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    try {
        $stmt = $pdo->prepare("DELETE FROM entites WHERE id = ?");
        $stmt->execute([$id]);

        // ============================================================
        // AUDIT : Suppression d'entité
        // ============================================================
        try {
            $stmt2 = $pdo->prepare("INSERT INTO audit_logs (id_user, action, table_name, record_id, ip_address) VALUES (?, ?, ?, ?, ?)");
            $stmt2->execute([$_SESSION['user_id'], 'DELETE', 'entites', $id, $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0']);
        } catch (PDOException $e) {
            // Ignorer les erreurs
        }

        header('Location: index.php?deleted=1');
        exit();
    } catch (PDOException $e) {
        $error = "Impossible de supprimer cette entité car elle est utilisée ailleurs (dons, projets, etc.)";
    }
}

$pageTitle = "Supprimer l'entité";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0"><i class="fas fa-exclamation-triangle"></i> Confirmation de suppression</h5>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                        <a href="index.php" class="btn btn-secondary">Retour à la liste</a>
                    <?php else: ?>
                        <p>Êtes-vous sûr de vouloir supprimer l'entité suivante ?</p>
                        <div class="alert alert-warning">
                            <p><strong>Nom :</strong> <?= htmlspecialchars($entite['nom']) ?></p>
                            <p><strong>Sigle :</strong> <?= htmlspecialchars($entite['sigle']) ?></p>
                            <p><strong>Type :</strong> <?= htmlspecialchars($entite['type']) ?></p>
                        </div>
                        <p class="text-danger"><i class="fas fa-exclamation-circle"></i> Cette action est irréversible.</p>

                        <div class="d-flex gap-2">
                            <a href="?id=<?= $id ?>&confirm=yes" class="btn btn-danger">
                                <i class="fas fa-trash"></i> Oui, supprimer
                            </a>
                            <a href="index.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>