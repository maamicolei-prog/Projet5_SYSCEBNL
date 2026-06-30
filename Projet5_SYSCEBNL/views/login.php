<?php
// ============================================================
// FICHIER : views/login.php
// PROJET 5 : SYSCEBNL - Gestion comptable pour associations et ONG
// ============================================================

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si déjà connecté, rediriger vers le tableau de bord
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

// Inclure la connexion à la base de données
require_once __DIR__ . '/../config/database.php';

$error = null;

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Connexion réussie
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            
            // Rediriger vers le tableau de bord
            header('Location: dashboard.php');
            exit();
        } else {
            $error = "Email ou mot de passe incorrect";
        }
    } catch (PDOException $e) {
        $error = "Erreur de base de données : " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - SYSCEBNL</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            border: none;
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #1b5e20, #2e7d32);
            padding: 30px;
            color: white;
            text-align: center;
        }
        .login-header h2 {
            font-weight: 700;
        }
        .login-body {
            padding: 30px;
            background: white;
        }
        .btn-login {
            background: #1b5e20;
            color: white;
            font-weight: 600;
            padding: 12px;
            border-radius: 50px;
            transition: all 0.3s;
            border: none;
        }
        .btn-login:hover {
            background: #2e7d32;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(27, 94, 32, 0.3);
            color: white;
        }
        .demo-accounts {
            background: #f5f5f5;
            border-radius: 10px;
            padding: 15px;
            margin-top: 15px;
        }
        .demo-accounts code {
            background: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card login-card">
                    <div class="login-header">
                        <i class="fas fa-hand-holding-heart" style="font-size: 2.5rem; opacity: 0.8;"></i>
                        <h2>SYSCEBNL</h2>
                        <p class="mb-0 opacity-75">Gestion comptable pour ONG et associations</p>
                    </div>
                    <div class="login-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Adresse email</label>
                                <input type="email" name="email" class="form-control form-control-lg" 
                                       placeholder="exemple@domaine.com" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Mot de passe</label>
                                <input type="password" name="password" class="form-control form-control-lg" 
                                       placeholder="Entrez votre mot de passe" required>
                            </div>
                            <button type="submit" class="btn btn-login w-100">
                                <i class="fas fa-sign-in-alt"></i> Se connecter
                            </button>
                        </form>
                        
                        <div class="demo-accounts">
                            <p class="text-center mb-2 fw-bold small">Comptes de démonstration</p>
                            <div class="row text-center small">
                                <div class="col-4">
                                    <span class="badge bg-danger">Admin</span><br>
                                    <code>admin@projet5.com</code>
                                </div>
                                <div class="col-4">
                                    <span class="badge bg-warning text-dark">Comptable</span><br>
                                    <code>comptable@projet5.com</code>
                                </div>
                                <div class="col-4">
                                    <span class="badge bg-info">Resp. ONG</span><br>
                                    <code>aminata.diallo@ong.org</code>
                                </div>
                            </div>
                            <p class="text-center mt-2 mb-0 small text-muted">
                                Mot de passe : <strong>password123</strong>
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-3 text-muted small">
                    &copy; <?= date('Y') ?> - Projet 5 SYSCEBNL
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>