<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { header('Location: index.php'); exit(); }

$stmt = $pdo->prepare("SELECT * FROM bailleurs WHERE id = ?");
$stmt->execute([$id]);
$bailleur = $stmt->fetch();
if (!$bailleur) { header('Location: index.php'); exit(); }

$error = null;

if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    try {
        $stmt = $pdo->prepare("DELETE FROM bailleurs WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: index.php?deleted=1');
        exit();
    } catch (PDOException $e) {
        $error = "Impossible de supprimer ce bailleur car il est utilisé ailleurs.";
    }
}

$pageTitle = "Supprimer le bailleur";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <h5><i class="fas fa-exclamation-triangle"></i> Confirmation</h5>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                        <a href="index.php" class="btn btn-secondary">Retour</a>
                    <?php else: ?>
                        <p>Supprimer le bailleur :</p>
                        <div class="alert alert-warning">
                            <strong><?= htmlspecialchars($bailleur['nom']) ?></strong>
                        </div>
                        <p class="text-danger">Cette action est irréversible.</p>
                        <a href="?id=<?= $id ?>&confirm=yes" class="btn btn-danger">Oui, supprimer</a>
                        <a href="index.php" class="btn btn-secondary">Annuler</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>