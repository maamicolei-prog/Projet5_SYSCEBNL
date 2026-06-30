<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: login.php');
    exit();
}

$entites = $pdo->query("SELECT id, nom FROM entites ORDER BY nom")->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['id_entite']) || empty($_POST['nom'])) {
        $error = "L'entité et le nom sont obligatoires";
    } else {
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
            header('Location: donateurs.php?success=1');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur : " . $e->getMessage();
        }
    }
}

$pageTitle = "Nouveau donateur";
include 'includes/header.php';
?>

<div class="container mt-4">
    <h2>Nouveau donateur</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label>Entité *</label>
                    <select name="id_entite" class="form-control" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($entites as $entite): ?>
                            <option value="<?= $entite['id'] ?>"><?= htmlspecialchars($entite['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label>Nom *</label>
                    <input type="text" name="nom" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Type</label>
                    <select name="type" class="form-control">
                        <option value="personne_physique">Personne physique</option>
                        <option value="personne_morale">Personne morale</option>
                        <option value="anonyme">Anonyme</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="mb-3">
                    <label>Téléphone</label>
                    <input type="tel" name="telephone" class="form-control">
                </div>
                <div class="mb-3">
                    <label>Pays</label>
                    <input type="text" name="pays" class="form-control">
                </div>
                <div class="mb-3">
                    <label>Ville</label>
                    <input type="text" name="ville" class="form-control">
                </div>
                <div class="mb-3">
                    <label>Adresse</label>
                    <textarea name="adresse" class="form-control" rows="2"></textarea>
                </div>
                <button type="submit" class="btn btn-success">Enregistrer</button>
                <a href="donateurs.php" class="btn btn-secondary">Annuler</a>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>