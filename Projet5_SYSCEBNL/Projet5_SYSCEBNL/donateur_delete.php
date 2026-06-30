<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: donateurs.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM donateurs WHERE id = ?");
$stmt->execute([$id]);
$donateur = $stmt->fetch();
if (!$donateur) {
    header('Location: donateurs.php');
    exit();
}

if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    try {
        $stmt = $pdo->prepare("DELETE FROM donateurs WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: donateurs.php?deleted=1');
        exit();
    } catch (PDOException $e) {
        $error = "Impossible de supprimer ce donateur.";
    }
}

$pageTitle = "Supprimer le donateur";
include 'includes/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <h5>Confirmation</h5>
                </div>
                <div class="card-body">
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                        <a href="donateurs.php" class="btn btn-secondary">Retour</a>
                    <?php else: ?>
                        <p>Supprimer le donateur :</p>
                        <div class="alert alert-warning">
                            <strong><?= htmlspecialchars($donateur['nom']) ?></strong>
                        </div>
                        <p class="text-danger">Cette action est irréversible.</p>
                        <a href="?id=<?= $id ?>&confirm=yes" class="btn btn-danger">Oui, supprimer</a>
                        <a href="donateurs.php" class="btn btn-secondary">Annuler</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>