<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { header('Location: index.php'); exit(); }

$stmt = $pdo->prepare("SELECT * FROM projets WHERE id = ?");
$stmt->execute([$id]);
$projet = $stmt->fetch();
if (!$projet) { header('Location: index.php'); exit(); }

$entites = $pdo->query("SELECT id, nom FROM entites ORDER BY nom")->fetchAll();
$bailleurs = $pdo->query("SELECT id, nom FROM bailleurs ORDER BY nom")->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    if (empty($_POST['id_entite'])) $errors[] = "L'entité est obligatoire";
    if (empty($_POST['nom'])) $errors[] = "Le nom est obligatoire";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE projets SET
                    id_entite = ?, id_bailleur = ?, nom = ?, code = ?,
                    description = ?, objectif = ?, budget_total = ?,
                    date_debut = ?, date_fin = ?, statut = ?
                WHERE id = ?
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
                $_POST['statut'] ?? 'preparation',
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

$pageTitle = "Modifier le projet";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
    <h2><i class="fas fa-edit text-warning"></i> Modifier le projet</h2>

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
                                <option value="<?= $entite['id'] ?>" <?= $entite['id'] == $projet['id_entite'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($entite['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Bailleur</label>
                        <select name="id_bailleur" class="form-select">
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($bailleurs as $bailleur): ?>
                                <option value="<?= $bailleur['id'] ?>" <?= $bailleur['id'] == $projet['id_bailleur'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($bailleur['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($projet['nom']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Code</label>
                        <input type="text" name="code" class="form-control" value="<?= htmlspecialchars($projet['code']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Date début *</label>
                        <input type="date" name="date_debut" class="form-control" value="<?= htmlspecialchars($projet['date_debut']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Date fin *</label>
                        <input type="date" name="date_fin" class="form-control" value="<?= htmlspecialchars($projet['date_fin']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Budget total (FCFA)</label>
                        <input type="number" name="budget_total" class="form-control" step="1000" min="0" value="<?= htmlspecialchars($projet['budget_total']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Statut</label>
                        <select name="statut" class="form-select">
                            <option value="preparation" <?= $projet['statut'] === 'preparation' ? 'selected' : '' ?>>Préparation</option>
                            <option value="en_cours" <?= $projet['statut'] === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                            <option value="termine" <?= $projet['statut'] === 'termine' ? 'selected' : '' ?>>Terminé</option>
                            <option value="suspendu" <?= $projet['statut'] === 'suspendu' ? 'selected' : '' ?>>Suspendu</option>
                        </select>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($projet['description']) ?></textarea>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Objectif</label>
                        <textarea name="objectif" class="form-control" rows="2"><?= htmlspecialchars($projet['objectif']) ?></textarea>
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