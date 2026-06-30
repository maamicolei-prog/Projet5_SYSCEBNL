<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { header('Location: index.php'); exit(); }

$stmt = $pdo->prepare("SELECT * FROM dons WHERE id = ?");
$stmt->execute([$id]);
$don = $stmt->fetch();
if (!$don) { header('Location: index.php'); exit(); }

$entites = $pdo->query("SELECT id, nom FROM entites ORDER BY nom")->fetchAll();
$donateurs = $pdo->query("SELECT id, nom FROM donateurs ORDER BY nom")->fetchAll();
$projets = $pdo->query("SELECT id, nom FROM projets ORDER BY nom")->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    if (empty($_POST['id_entite'])) $errors[] = "L'entité est obligatoire";
    if (empty($_POST['id_donateur'])) $errors[] = "Le donateur est obligatoire";

    if (empty($errors)) {
        try {
            $montant_fcfa = $_POST['montant'];
            if ($_POST['devise'] !== 'FCFA') {
                $montant_fcfa = $_POST['montant'] * ($_POST['taux_change'] ?? 1);
            }

            $stmt = $pdo->prepare("
                UPDATE dons SET
                    id_entite = ?, id_donateur = ?, id_projet = ?,
                    date_don = ?, montant = ?, nature = ?,
                    devise = ?, taux_change = ?, montant_fcfa = ?,
                    affectation = ?, description = ?, recu_emis = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['id_entite'],
                $_POST['id_donateur'],
                $_POST['id_projet'] ?? null,
                $_POST['date_don'],
                $_POST['montant'],
                $_POST['nature'] ?? 'especes',
                $_POST['devise'] ?? 'FCFA',
                $_POST['taux_change'] ?? 1,
                $montant_fcfa,
                $_POST['affectation'] ?? 'libre',
                $_POST['description'] ?? null,
                isset($_POST['recu_emis']) ? 1 : 0,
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

$pageTitle = "Modifier le don";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
    <h2><i class="fas fa-edit text-warning"></i> Modifier le don</h2>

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
                                <option value="<?= $entite['id'] ?>" <?= $entite['id'] == $don['id_entite'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($entite['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Donateur *</label>
                        <select name="id_donateur" class="form-select" required>
                            <?php foreach ($donateurs as $donateur): ?>
                                <option value="<?= $donateur['id'] ?>" <?= $donateur['id'] == $don['id_donateur'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($donateur['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Projet</label>
                        <select name="id_projet" class="form-select">
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($projets as $projet): ?>
                                <option value="<?= $projet['id'] ?>" <?= $projet['id'] == $don['id_projet'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($projet['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Date du don *</label>
                        <input type="date" name="date_don" class="form-control" value="<?= htmlspecialchars($don['date_don']) ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Montant *</label>
                        <input type="number" name="montant" class="form-control" step="0.01" min="0" value="<?= htmlspecialchars($don['montant']) ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Devise</label>
                        <select name="devise" class="form-select">
                            <option value="FCFA" <?= $don['devise'] === 'FCFA' ? 'selected' : '' ?>>FCFA</option>
                            <option value="EUR" <?= $don['devise'] === 'EUR' ? 'selected' : '' ?>>EUR</option>
                            <option value="USD" <?= $don['devise'] === 'USD' ? 'selected' : '' ?>>USD</option>
                            <option value="autre" <?= $don['devise'] === 'autre' ? 'selected' : '' ?>>Autre</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Taux de change</label>
                        <input type="number" name="taux_change" class="form-control" step="0.01" value="<?= htmlspecialchars($don['taux_change'] ?? 1) ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Nature</label>
                        <select name="nature" class="form-select">
                            <option value="especes" <?= $don['nature'] === 'especes' ? 'selected' : '' ?>>Espèces</option>
                            <option value="cheque" <?= $don['nature'] === 'cheque' ? 'selected' : '' ?>>Chèque</option>
                            <option value="virement" <?= $don['nature'] === 'virement' ? 'selected' : '' ?>>Virement</option>
                            <option value="mobile_money" <?= $don['nature'] === 'mobile_money' ? 'selected' : '' ?>>Mobile Money</option>
                            <option value="nature" <?= $don['nature'] === 'nature' ? 'selected' : '' ?>>En nature</option>
                            <option value="autre" <?= $don['nature'] === 'autre' ? 'selected' : '' ?>>Autre</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Affectation</label>
                        <select name="affectation" class="form-select">
                            <option value="libre" <?= $don['affectation'] === 'libre' ? 'selected' : '' ?>>Libre</option>
                            <option value="affecte" <?= $don['affectation'] === 'affecte' ? 'selected' : '' ?>>Affecté</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="form-check mt-4">
                            <input type="checkbox" name="recu_emis" class="form-check-input" id="recu_emis" <?= $don['recu_emis'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="recu_emis">Reçu émis</label>
                        </div>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($don['description']) ?></textarea>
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