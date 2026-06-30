<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { header('Location: index.php'); exit(); }

$stmt = $pdo->prepare("SELECT * FROM depenses WHERE id = ?");
$stmt->execute([$id]);
$depense = $stmt->fetch();
if (!$depense) { header('Location: index.php'); exit(); }

$entites = $pdo->query("SELECT id, nom FROM entites ORDER BY nom")->fetchAll();
$projets = $pdo->query("SELECT id, nom FROM projets ORDER BY nom")->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    if (empty($_POST['id_entite'])) $errors[] = "L'entité est obligatoire";
    if (empty($_POST['id_projet'])) $errors[] = "Le projet est obligatoire";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE depenses SET
                    id_entite = ?, id_projet = ?, numero_piece = ?,
                    date_depense = ?, description = ?, montant = ?,
                    compte_comptable = ?, imputation = ?, statut = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['id_entite'],
                $_POST['id_projet'],
                $_POST['numero_piece'],
                $_POST['date_depense'],
                $_POST['description'],
                $_POST['montant'],
                $_POST['compte_comptable'] ?? null,
                $_POST['imputation'] ?? 'projet',
                $_POST['statut'] ?? 'brouillon',
                $id
            ]);

            header('Location: index.php?success=1');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur : " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

$pageTitle = "Modifier la dépense";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
    <h2><i class="fas fa-edit text-warning"></i> Modifier la dépense</h2>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Entité *</label>
                        <select name="id_entite" class="form-select" required>
                            <?php foreach ($entites as $entite): ?>
                                <option value="<?= $entite['id'] ?>" <?= $entite['id'] == $depense['id_entite'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($entite['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Projet *</label>
                        <select name="id_projet" class="form-select" required>
                            <?php foreach ($projets as $projet): ?>
                                <option value="<?= $projet['id'] ?>" <?= $projet['id'] == $depense['id_projet'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($projet['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Numéro de pièce *</label>
                        <input type="text" name="numero_piece" class="form-control" value="<?= htmlspecialchars($depense['numero_piece']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Date *</label>
                        <input type="date" name="date_depense" class="form-control" value="<?= htmlspecialchars($depense['date_depense']) ?>" required>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Description *</label>
                        <textarea name="description" class="form-control" rows="2" required><?= htmlspecialchars($depense['description']) ?></textarea>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Montant (FCFA) *</label>
                        <input type="number" name="montant" class="form-control" step="100" min="0" value="<?= htmlspecialchars($depense['montant']) ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Compte comptable</label>
                        <input type="text" name="compte_comptable" class="form-control" value="<?= htmlspecialchars($depense['compte_comptable']) ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Imputation</label>
                        <select name="imputation" class="form-select">
                            <option value="projet" <?= $depense['imputation'] === 'projet' ? 'selected' : '' ?>>Projet</option>
                            <option value="bailleur" <?= $depense['imputation'] === 'bailleur' ? 'selected' : '' ?>>Bailleur</option>
                            <option value="general" <?= $depense['imputation'] === 'general' ? 'selected' : '' ?>>Général</option>
                        </select>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Statut</label>
                        <select name="statut" class="form-select">
                            <option value="brouillon" <?= $depense['statut'] === 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
                            <option value="soumis" <?= $depense['statut'] === 'soumis' ? 'selected' : '' ?>>Soumis</option>
                            <option value="valide" <?= $depense['statut'] === 'valide' ? 'selected' : '' ?>>Validé</option>
                            <option value="rejete" <?= $depense['statut'] === 'rejete' ? 'selected' : '' ?>>Rejeté</option>
                        </select>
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