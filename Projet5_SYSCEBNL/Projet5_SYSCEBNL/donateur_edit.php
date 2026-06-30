<?php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: donateurs.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM donateurs WHERE id = ?");
$stmt->execute([$id]);
$donateur = $stmt->fetch();
if (!$donateur) {
    header('Location: donateurs.php');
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
                UPDATE donateurs SET id_entite=?, nom=?, type=?, adresse=?,
                telephone=?, email=?, pays=?, ville=? WHERE id=?
            ");
            $stmt->execute([
                $_POST['id_entite'],
                $_POST['nom'],
                $_POST['type'] ?? 'personne_physique',
                $_POST['adresse'] ?? null,
                $_POST['telephone'] ?? null,
                $_POST['email'] ?? null,
                $_POST['pays'] ?? null,
                $_POST['ville'] ?? null,
                $id
            ]);
            header('Location: donateurs.php?success=1');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur : " . $e->getMessage();
        }
    }
}

$pageTitle = "Modifier le donateur";
include 'includes/header.php';
?>

<div class="container mt-4">
    <h2>Modifier le donateur</h2>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label>Entité *</label>
                    <select name="id_entite" class="form-control" required>
                        <?php foreach ($entites as $entite): ?>
                            <option value="<?= $entite['id'] ?>" <?= $entite['id'] == $donateur['id_entite'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($entite['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label>Nom *</label>
                    <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($donateur['nom']) ?>" required>
                </div>
                <div class="mb-3">
                    <label>Type</label>
                    <select name="type" class="form-control">
                        <option value="personne_physique" <?= $donateur['type'] === 'personne_physique' ? 'selected' : '' ?>>Personne physique</option>
                        <option value="personne_morale" <?= $donateur['type'] === 'personne_morale' ? 'selected' : '' ?>>Personne morale</option>
                        <option value="anonyme" <?= $donateur['type'] === 'anonyme' ? 'selected' : '' ?>>Anonyme</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($donateur['email']) ?>">
                </div>
                <div class="mb-3">
                    <label>Téléphone</label>
                    <input type="tel" name="telephone" class="form-control" value="<?= htmlspecialchars($donateur['telephone']) ?>">
                </div>
                <div class="mb-3">
                    <label>Pays</label>
                    <input type="text" name="pays" class="form-control" value="<?= htmlspecialchars($donateur['pays']) ?>">
                </div>
                <div class="mb-3">
                    <label>Ville</label>
                    <input type="text" name="ville" class="form-control" value="<?= htmlspecialchars($donateur['ville']) ?>">
                </div>
                <div class="mb-3">
                    <label>Adresse</label>
                    <textarea name="adresse" class="form-control" rows="2"><?= htmlspecialchars($donateur['adresse']) ?></textarea>
                </div>
                <button type="submit" class="btn btn-warning">Mettre à jour</button>
                <a href="donateurs.php" class="btn btn-secondary">Annuler</a>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>