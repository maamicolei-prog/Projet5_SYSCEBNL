<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SYSCEBNL - Gestion ONG/Associations</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background: #f0f4f0; font-family: 'Segoe UI', sans-serif; }
        .hero {
            background: linear-gradient(135deg, #1b5e20, #2e7d32);
            color: white;
            padding: 60px 0;
            border-radius: 16px;
        }
        .btn-custom {
            padding: 12px 35px;
            border-radius: 50px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="hero text-center">
            <h1><i class="fas fa-hand-holding-heart"></i> SYSCEBNL</h1>
            <p class="lead">Gestion comptable pour associations et ONG</p>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <p>Vous êtes connecté en tant que <strong><?= $_SESSION['prenom'] . ' ' . $_SESSION['nom'] ?></strong></p>
                <a href="dashboard.php" class="btn btn-light btn-custom">📊 Tableau de bord</a>
                <a href="logout.php" class="btn btn-outline-light btn-custom">🚪 Déconnexion</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-light btn-custom">🔐 Se connecter</a>
            <?php endif; ?>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-4 text-center">
                <i class="fas fa-building fa-3x text-success"></i>
                <h5>Entités</h5>
            </div>
            <div class="col-md-4 text-center">
                <i class="fas fa-users fa-3x text-success"></i>
                <h5>Donateurs</h5>
            </div>
            <div class="col-md-4 text-center">
                <i class="fas fa-file-alt fa-3x text-success"></i>
                <h5>États financiers</h5>
            </div>
        </div>
        
        <hr>
        <p class="text-center text-muted small">&copy; <?= date('Y') ?> - Projet 5 SYSCEBNL</p>
    </div>
</body>
</html>