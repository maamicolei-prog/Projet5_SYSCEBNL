<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    if (empty($_POST['nom'])) $errors[] = "Le nom est obligatoire";
    if (empty($_POST['type'])) $errors[] = "Le type est obligatoire";
    if (empty($_POST['regime_comptable'])) $errors[] = "Le régime comptable est obligatoire";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO entites (
                    nom, sigle, type, regime_comptable, ninea, rccm,
                    siege_social, telephone, email, site_web,
                    responsable_nom, responsable_titre, annee_creation, actif
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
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
                isset($_POST['actif']) ? 1 : 0
            ]);

            // ============================================================
            // AUDIT : Création d'entité
            // ============================================================
            $id = $pdo->lastInsertId();
            try {
                $stmt2 = $pdo->prepare("INSERT INTO audit_logs (id_user, action, table_name, record_id, ip_address) VALUES (?, ?, ?, ?, ?)");
                $stmt2->execute([$_SESSION['user_id'], 'CREATE', 'entites', $id, $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0']);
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

$pageTitle = "Nouvelle entité";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
    <h2><i class="fas fa-plus-circle text-success"></i> Nouvelle entité</h2>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Sigle</label>
                        <input type="text" name="sigle" class="form-control">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Type *</label>
                        <select name="type" class="form-select" required>
                            <option value="">-- Sélectionner --</option>
                            <option value="association">Association</option>
                            <option value="ong">ONG</option>
                            <option value="fondation">Fondation</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Régime comptable *</label>
                        <select name="regime_comptable" class="form-select" required>
                            <option value="">-- Sélectionner --</option>
                            <option value="SMT">SMT (&lt; 30M FCFA)</option>
                            <option value="SN">Système Normal</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Année de création</label>
                        <input type="number" name="annee_creation" class="form-control" min="1900" max="<?= date('Y') ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">NINEA</label>
                        <input type="text" name="ninea" class="form-control">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">RCCM</label>
                        <input type="text" name="rccm" class="form-control">
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Siège social</label>
                        <textarea name="siege_social" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Téléphone</label>
                        <input type="tel" name="telephone" class="form-control">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Site web</label>
                        <input type="url" name="site_web" class="form-control">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Responsable</label>
                        <input type="text" name="responsable_nom" class="form-control">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Titre du responsable</label>
                        <input type="text" name="responsable_titre" class="form-control">
                    </div>
                    <div class="col-md-12 mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="actif" class="form-check-input" id="actif" checked>
                            <label class="form-check-label" for="actif">Entité active</label>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Créer l'entité
                </button>
                <a href="index.php" class="btn btn-secondary">Annuler</a>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>