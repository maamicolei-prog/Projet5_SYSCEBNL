<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

$entites = $pdo->query("SELECT id, nom FROM entites ORDER BY nom")->fetchAll();
$donateurs = $pdo->query("SELECT id, nom FROM donateurs ORDER BY nom")->fetchAll();
$projets = $pdo->query("SELECT id, nom FROM projets ORDER BY nom")->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    if (empty($_POST['id_entite'])) $errors[] = "L'entité est obligatoire";
    if (empty($_POST['id_donateur'])) $errors[] = "Le donateur est obligatoire";
    if (empty($_POST['date_don'])) $errors[] = "La date est obligatoire";
    if (empty($_POST['montant']) || $_POST['montant'] <= 0) $errors[] = "Le montant est obligatoire";

    if (empty($errors)) {
        try {
            $numero_don = genererNumeroDon($pdo, $_POST['id_entite']);
            $montant_fcfa = $_POST['montant'];
            if ($_POST['devise'] !== 'FCFA') {
                $montant_fcfa = $_POST['montant'] * ($_POST['taux_change'] ?? 1);
            }

            $stmt = $pdo->prepare("
                INSERT INTO dons (id_entite, id_donateur, id_projet, numero_don, date_don, 
                montant, nature, devise, taux_change, montant_fcfa, affectation, description, recu_emis)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['id_entite'],
                $_POST['id_donateur'],
                $_POST['id_projet'] ?? null,
                $numero_don,
                $_POST['date_don'],
                $_POST['montant'],
                $_POST['nature'] ?? 'especes',
                $_POST['devise'] ?? 'FCFA',
                $_POST['taux_change'] ?? 1,
                $montant_fcfa,
                $_POST['affectation'] ?? 'libre',
                $_POST['description'] ?? null,
                isset($_POST['recu_emis']) ? 1 : 0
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

$pageTitle = "Nouveau don";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
    <h2><i class="fas fa-gift text-success"></i> Nouveau don</h2>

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
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($entites as $entite): ?>
                                <option value="<?= $entite['id'] ?>"><?= htmlspecialchars($entite['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Donateur *</label>
                        <select name="id_donateur" class="form-select" required>
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($donateurs as $donateur): ?>
                                <option value="<?= $donateur['id'] ?>"><?= htmlspecialchars($donateur['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Projet</label>
                        <select name="id_projet" class="form-select">
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($projets as $projet): ?>
                                <option value="<?= $projet['id'] ?>"><?= htmlspecialchars($projet['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Date du don *</label>
                        <input type="date" name="date_don" class="form-control" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Montant *</label>
                        <input type="number" name="montant" class="form-control" step="0.01" min="0" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Devise</label>
                        <select name="devise" class="form-select">
                            <option value="FCFA">FCFA</option>
                            <option value="EUR">EUR</option>
                            <option value="USD">USD</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Taux de change</label>
                        <input type="number" name="taux_change" class="form-control" step="0.01" value="1">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Nature</label>
                        <select name="nature" class="form-select">
                            <option value="especes">Espèces</option>
                            <option value="cheque">Chèque</option>
                            <option value="virement">Virement</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="nature">En nature</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Affectation</label>
                        <select name="affectation" class="form-select">
                            <option value="libre">Libre</option>
                            <option value="affecte">Affecté</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="form-check mt-4">
                            <input type="checkbox" name="recu_emis" class="form-check-input" id="recu_emis">
                            <label class="form-check-label" for="recu_emis">Reçu émis</label>
                        </div>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>

                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
                <a href="index.php" class="btn btn-secondary">Annuler</a>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>