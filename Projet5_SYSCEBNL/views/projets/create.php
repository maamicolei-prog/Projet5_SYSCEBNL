<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

$entites = $pdo->query("SELECT id, nom FROM entites ORDER BY nom")->fetchAll();
$bailleurs = $pdo->query("SELECT id, nom FROM bailleurs ORDER BY nom")->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    if (empty($_POST['id_entite'])) $errors[] = "L'entité est obligatoire";
    if (empty($_POST['nom'])) $errors[] = "Le nom est obligatoire";
    if (empty($_POST['date_debut'])) $errors[] = "La date de début est obligatoire";
    if (empty($_POST['date_fin'])) $errors[] = "La date de fin est obligatoire";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO projets (id_entite, id_bailleur, nom, code, description, objectif, budget_total, date_debut, date_fin, statut)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['id_entite'],
                $_POST['id_bailleur'] ?? null,
                $_POST['nom'],
                $_POST['code'] ?? null,
                $_POST['description'] ?? null,
                $_POST['objectif'] ?? null,
                $_POST['budget_total'] ?? 0,
                $_POST['date_debut'],
                $_POST['date_fin'],
                $_POST['statut'] ?? 'preparation'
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

$pageTitle = "Nouveau projet";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
    <h2><i class="fas fa-plus-circle text-success"></i> Nouveau projet</h2>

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
                        <label class="form-label">Bailleur</label>
                        <select name="id_bailleur" class="form-select">
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($bailleurs as $bailleur): ?>
                                <option value="<?= $bailleur['id'] ?>"><?= htmlspecialchars($bailleur['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Code</label>
                        <input type="text" name="code" class="form-control" placeholder="Ex: PROJ-2025-001">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Date début *</label>
                        <input type="date" name="date_debut" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Date fin *</label>
                        <input type="date" name="date_fin" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Budget total (FCFA)</label>
                        <input type="number" name="budget_total" class="form-control" step="1000" min="0">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Statut</label>
                        <select name="statut" class="form-select">
                            <option value="preparation">Préparation</option>
                            <option value="en_cours">En cours</option>
                            <option value="termine">Terminé</option>
                            <option value="suspendu">Suspendu</option>
                        </select>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Objectif</label>
                        <textarea name="objectif" class="form-control" rows="2"></textarea>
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