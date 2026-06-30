<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

$entites = $pdo->query("SELECT id, nom FROM entites ORDER BY nom")->fetchAll();
$projets = $pdo->query("SELECT id, nom FROM projets ORDER BY nom")->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    if (empty($_POST['id_entite'])) $errors[] = "L'entité est obligatoire";
    if (empty($_POST['id_projet'])) $errors[] = "Le projet est obligatoire";
    if (empty($_POST['numero_piece'])) $errors[] = "Le numéro de pièce est obligatoire";
    if (empty($_POST['date_depense'])) $errors[] = "La date est obligatoire";
    if (empty($_POST['description'])) $errors[] = "La description est obligatoire";
    if (empty($_POST['montant']) || $_POST['montant'] <= 0) $errors[] = "Le montant est obligatoire";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO depenses (id_entite, id_projet, numero_piece, date_depense, 
                description, montant, compte_comptable, imputation, statut)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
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
                $_POST['statut'] ?? 'brouillon'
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

$pageTitle = "Nouvelle dépense";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
    <h2><i class="fas fa-plus-circle text-success"></i> Nouvelle dépense</h2>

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
                        <label class="form-label">Projet *</label>
                        <select name="id_projet" class="form-select" required>
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($projets as $projet): ?>
                                <option value="<?= $projet['id'] ?>"><?= htmlspecialchars($projet['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Numéro de pièce *</label>
                        <input type="text" name="numero_piece" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Date *</label>
                        <input type="date" name="date_depense" class="form-control" required>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Description *</label>
                        <textarea name="description" class="form-control" rows="2" required></textarea>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Montant (FCFA) *</label>
                        <input type="number" name="montant" class="form-control" step="100" min="0" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Compte comptable</label>
                        <input type="text" name="compte_comptable" class="form-control" placeholder="Ex: 612">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Imputation</label>
                        <select name="imputation" class="form-select">
                            <option value="projet">Projet</option>
                            <option value="bailleur">Bailleur</option>
                            <option value="general">Général</option>
                        </select>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Statut</label>
                        <select name="statut" class="form-select">
                            <option value="brouillon">Brouillon</option>
                            <option value="soumis">Soumis</option>
                            <option value="valide">Validé</option>
                            <option value="rejete">Rejeté</option>
                        </select>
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