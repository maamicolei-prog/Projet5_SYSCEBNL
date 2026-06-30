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

// Récupérer l'entité (pour l'audit et le formulaire)
$stmt = $pdo->prepare("SELECT * FROM entites WHERE id = ?");
$stmt->execute([$id]);
$entite = $stmt->fetch();

if (!$entite) {
    header('Location: index.php');
    exit();
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oldValues = $entite;
    
    $errors = [];
    if (empty($_POST['nom'])) $errors[] = "Le nom est obligatoire";
    if (empty($_POST['type'])) $errors[] = "Le type est obligatoire";
    if (empty($_POST['regime_comptable'])) $errors[] = "Le régime comptable est obligatoire";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE entites SET
                    nom = ?, sigle = ?, type = ?, regime_comptable = ?,
                    ninea = ?, rccm = ?, siege_social = ?, telephone = ?,
                    email = ?, site_web = ?, responsable_nom = ?,
                    responsable_titre = ?, annee_creation = ?, actif = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $_POST['nom'],
                $_POST['sigle'] ?? null,
                $_POST['type'],
                $_POST['regime_comptable'],
                $_POST['ninea'] ?? null,
                $_POST['rccm'] ?? null,
                $_POST['siege_social'] ?? null,
                $_POST['telephone'] ?? null,
                $_POST['email'] ?? null,
                $_POST['site_web'] ?? null,
                $_POST['responsable_nom'] ?? null,
                $_POST['responsable_titre'] ?? null,
                $_POST['annee_creation'] ?? null,
                isset($_POST['actif']) ? 1 : 0,
                $id
            ]);

            // ============================================================
            // AUDIT : Modification d'entité
            // ============================================================
            try {
                $stmt2 = $pdo->prepare("INSERT INTO audit_logs (id_user, action, table_name, record_id, ip_address) VALUES (?, ?, ?, ?, ?)");
                $stmt2->execute([$_SESSION['user_id'], 'UPDATE', 'entites', $id, $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0']);
            } catch (PDOException $e) {
                // Ignorer les erreurs
            }

            header('Location: index.php?success=1');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur : " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

$pageTitle = "Modifier l'entité";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
    <h2><i class="fas fa-edit text-warning"></i> Modifier l'entité</h2>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($entite['nom']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Sigle</label>
                        <input type="text" name="sigle" class="form-control" value="<?= htmlspecialchars($entite['sigle']) ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Type *</label>
                        <select name="type" class="form-select" required>
                            <option value="association" <?= $entite['type'] === 'association' ? 'selected' : '' ?>>Association</option>
                            <option value="ong" <?= $entite['type'] === 'ong' ? 'selected' : '' ?>>ONG</option>
                            <option value="fondation" <?= $entite['type'] === 'fondation' ? 'selected' : '' ?>>Fondation</option>
                            <option value="autre" <?= $entite['type'] === 'autre' ? 'selected' : '' ?>>Autre</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Régime comptable *</label>
                        <select name="regime_comptable" class="form-select" required>
                            <option value="SMT" <?= $entite['regime_comptable'] === 'SMT' ? 'selected' : '' ?>>SMT (&lt; 30M FCFA)</option>
                            <option value="SN" <?= $entite['regime_comptable'] === 'SN' ? 'selected' : '' ?>>Système Normal</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Année de création</label>
                        <input type="number" name="annee_creation" class="form-control" value="<?= htmlspecialchars($entite['annee_creation']) ?>" min="1900" max="<?= date('Y') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">NINEA</label>
                        <input type="text" name="ninea" class="form-control" value="<?= htmlspecialchars($entite['ninea']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">RCCM</label>
                        <input type="text" name="rccm" class="form-control" value="<?= htmlspecialchars($entite['rccm']) ?>">
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Siège social</label>
                        <textarea name="siege_social" class="form-control" rows="2"><?= htmlspecialchars($entite['siege_social']) ?></textarea>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Téléphone</label>
                        <input type="tel" name="telephone" class="form-control" value="<?= htmlspecialchars($entite['telephone']) ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($entite['email']) ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Site web</label>
                        <input type="url" name="site_web" class="form-control" value="<?= htmlspecialchars($entite['site_web']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Responsable</label>
                        <input type="text" name="responsable_nom" class="form-control" value="<?= htmlspecialchars($entite['responsable_nom']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Titre du responsable</label>
                        <input type="text" name="responsable_titre" class="form-control" value="<?= htmlspecialchars($entite['responsable_titre']) ?>">
                    </div>
                    <div class="col-md-12 mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="actif" class="form-check-input" id="actif" <?= $entite['actif'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="actif">Entité active</label>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-warning">
                    <i class="fas fa-save"></i> Mettre à jour
                </button>
                <a href="index.php" class="btn btn-secondary">Annuler</a>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>