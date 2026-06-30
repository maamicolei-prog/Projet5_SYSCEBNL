<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

$entites = $pdo->query("SELECT id, nom FROM entites ORDER BY nom")->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    if (empty($_POST['id_entite'])) $errors[] = "L'entité est obligatoire";
    if (empty($_POST['nom'])) $errors[] = "Le nom est obligatoire";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO donateurs (id_entite, nom, type, adresse, telephone, email, pays, ville)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['id_entite'],
                $_POST['nom'],
                $_POST['type'] ?? 'personne_physique',
                $_POST['adresse'] ?? null,
                $_POST['telephone'] ?? null,
                $_POST['email'] ?? null,
                $_POST['pays'] ?? null,
                $_POST['ville'] ?? null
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

$pageTitle = "Nouveau donateur";
include __DIR__ . '/../../includes/header.php';
?>

<div class="container mt-4">
    <h2><i class="fas fa-user-plus text-success"></i> Nouveau donateur</h2>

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
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" class="form-control" required>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-select">
                            <option value="personne_physique">Personne physique</option>
                            <option value="personne_morale">Personne morale</option>
                            <option value="anonyme">Anonyme</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Téléphone</label>
                        <input type="tel" name="telephone" class="form-control">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Pays</label>
                        <input type="text" name="pays" class="form-control">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Ville</label>
                        <input type="text" name="ville" class="form-control">
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Adresse</label>
                        <textarea name="adresse" class="form-control" rows="2"></textarea>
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