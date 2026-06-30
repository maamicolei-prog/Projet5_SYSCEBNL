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

$entites = $pdo->query("SELECT id, nom FROM entites ORDER BY nom")->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    if (empty($_POST['id_entite'])) $errors[] = "L'entité est obligatoire";
    if (empty($_POST['nom'])) $errors[] = "Le nom est obligatoire";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE bailleurs SET
                    id_entite = ?, nom = ?, sigle = ?, type = ?,
                    adresse = ?, telephone = ?, email = ?, contact_nom = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['id_entite'],
                $_POST['nom'],
                $_POST['sigle'] ?? null,
                $_POST['type'] ?? 'international',
                $_POST['adresse'] ?? null,
                $_POST['telephone'] ?? null,
                $_POST['email'] ?? null,
                $_POST['contact_nom'] ?? null,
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

$pageTitle = "Modifier le bailleur";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
    <h2><i class="fas fa-edit text-warning"></i> Modifier le bailleur</h2>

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
                                <option value="<?= $entite['id'] ?>" <?= $entite['id'] == $bailleur['id_entite'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($entite['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($bailleur['nom']) ?>" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Sigle</label>
                        <input type="text" name="sigle" class="form-control" value="<?= htmlspecialchars($bailleur['sigle']) ?>">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-select">
                            <option value="public" <?= $bailleur['type'] === 'public' ? 'selected' : '' ?>>Public</option>
                            <option value="prive" <?= $bailleur['type'] === 'prive' ? 'selected' : '' ?>>Privé</option>
                            <option value="international" <?= $bailleur['type'] === 'international' ? 'selected' : '' ?>>International</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Téléphone</label>
                        <input type="tel" name="telephone" class="form-control" value="<?= htmlspecialchars($bailleur['telephone']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($bailleur['email']) ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact</label>
                        <input type="text" name="contact_nom" class="form-control" value="<?= htmlspecialchars($bailleur['contact_nom']) ?>" placeholder="Nom du contact">
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Adresse</label>
                        <textarea name="adresse" class="form-control" rows="2"><?= htmlspecialchars($bailleur['adresse']) ?></textarea>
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