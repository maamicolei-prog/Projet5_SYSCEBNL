<?php
// ============================================================
// FICHIER : includes/header.php
// PROJET 5 : SYSCEBNL - Gestion comptable pour associations et ONG
// ============================================================

// Démarrer la session UNIQUEMENT si elle n'est pas déjà active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclure la base de données
require_once __DIR__ . '/../database.php';

// Déterminer la page active pour le menu
$current_page = basename($_SERVER['PHP_SELF']);
$current_path = $_SERVER['REQUEST_URI'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle : 'SYSCEBNL Gestion' ?></title>
    
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: #f0f4f0; }
        
        .navbar-custom {
            background: linear-gradient(135deg, #1b5e20, #2e7d32) !important;
            padding: 10px 0;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
        }
        .navbar-custom .navbar-brand {
            font-weight: 800;
            color: white;
            font-size: 1.3rem;
        }
        .navbar-custom .navbar-brand i { margin-right: 8px; }
        .navbar-custom .nav-link {
            color: rgba(255,255,255,0.85) !important;
            font-weight: 500;
            padding: 6px 16px;
            border-radius: 8px;
            transition: all 0.3s;
            font-size: 0.9rem;
        }
        .navbar-custom .nav-link:hover {
            background: rgba(255,255,255,0.15);
            color: white !important;
        }
        .navbar-custom .nav-link.active {
            background: rgba(255,255,255,0.2);
            color: white !important;
        }
        .navbar-custom .nav-link i { margin-right: 6px; }
        .role-badge {
            background: rgba(255,255,255,0.2);
            padding: 2px 12px;
            border-radius: 50px;
            font-size: 0.65rem;
            color: white;
            margin-left: 5px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .footer-custom {
            background: white;
            border-top: 1px solid #e8ece8;
            padding: 15px 0;
            margin-top: 30px;
        }
        
        @media (max-width: 992px) {
            .navbar-custom .navbar-nav {
                padding-top: 10px;
            }
            .navbar-custom .nav-link {
                padding: 8px 16px;
            }
        }
    </style>
</head>
<body>

<!-- ============================================================
BARRE DE NAVIGATION
============================================================ -->
<nav class="navbar navbar-expand-lg navbar-custom">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="/Projet5_SYSCEBNL/index.php">
            <i class="fas fa-hand-holding-heart"></i> SYSCEBNL
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    
                    <!-- ========== DASHBOARD ========== -->
                    <li class="nav-item">
                        <a class="nav-link <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>" 
                           href="/Projet5_SYSCEBNL/dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    
                    <!-- ========== ENTITÉS ========== -->
                    <li class="nav-item">
                        <a class="nav-link <?= (strpos($current_path, '/entites/') !== false) ? 'active' : '' ?>" 
                           href="/Projet5_SYSCEBNL/views/entites/index.php">
                            <i class="fas fa-building"></i> Entités
                        </a>
                    </li>
                    
                    <!-- ========== DONATEURS ========== -->
                    <li class="nav-item">
                        <a class="nav-link <?= ($current_page == 'donateurs.php' || strpos($current_path, 'donateur_') !== false) ? 'active' : '' ?>" 
                           href="/Projet5_SYSCEBNL/donateurs.php">
                            <i class="fas fa-users"></i> Donateurs
                        </a>
                    </li>
                    
                    <!-- ========== BAILLEURS ========== -->
                    <li class="nav-item">
                        <a class="nav-link <?= (strpos($current_path, '/bailleurs/') !== false) ? 'active' : '' ?>" 
                           href="/Projet5_SYSCEBNL/views/bailleurs/index.php">
                            <i class="fas fa-handshake"></i> Bailleurs
                        </a>
                    </li>
                    
                    <!-- ========== PROJETS ========== -->
                    <li class="nav-item">
                        <a class="nav-link <?= (strpos($current_path, '/projets/') !== false) ? 'active' : '' ?>" 
                           href="/Projet5_SYSCEBNL/views/projets/index.php">
                            <i class="fas fa-project-diagram"></i> Projets
                        </a>
                    </li>
                    
                    <!-- ========== DONS ========== -->
                    <li class="nav-item">
                        <a class="nav-link <?= (strpos($current_path, '/dons/') !== false) ? 'active' : '' ?>" 
                           href="/Projet5_SYSCEBNL/views/dons/index.php">
                            <i class="fas fa-gift"></i> Dons
                        </a>
                    </li>
                    
                    <!-- ========== DÉPENSES ========== -->
                    <li class="nav-item">
                        <a class="nav-link <?= (strpos($current_path, '/depenses/') !== false) ? 'active' : '' ?>" 
                           href="/Projet5_SYSCEBNL/views/depenses/index.php">
                            <i class="fas fa-receipt"></i> Dépenses
                        </a>
                    </li>
                    
                    <!-- ========== REGISTRE DES DONATEURS ========== -->
                    <li class="nav-item">
                        <a class="nav-link <?= (strpos($current_path, '/etats/registre_donateurs') !== false) ? 'active' : '' ?>" 
                           href="/Projet5_SYSCEBNL/views/etats/registre_donateurs.php">
                            <i class="fas fa-book"></i> Registre
                        </a>
                    </li>
                    
                    <!-- ========== ÉTATS SYSCEBNL (Dropdown) ========== -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= (strpos($current_path, '/etats/') !== false && strpos($current_path, 'registre_donateurs') === false) ? 'active' : '' ?>" 
                           href="#" id="etatsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-file-alt"></i> États SYSCEBNL
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="etatsDropdown">
                            <li>
                                <a class="dropdown-item <?= (strpos($current_path, 'bilan') !== false) ? 'active' : '' ?>" 
                                   href="/Projet5_SYSCEBNL/views/etats/bilan.php">
                                    <i class="fas fa-balance-scale"></i> Bilan
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= (strpos($current_path, 'compte_resultat') !== false) ? 'active' : '' ?>" 
                                   href="/Projet5_SYSCEBNL/views/etats/compte_resultat.php">
                                    <i class="fas fa-chart-bar"></i> Compte de résultat
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item <?= (strpos($current_path, 'tableau_flux') !== false) ? 'active' : '' ?>" 
                                   href="/Projet5_SYSCEBNL/views/etats/tableau_flux.php">
                                    <i class="fas fa-exchange-alt"></i> Tableau des flux
                                </a>
                            </li>
                        </ul>
                    </li>
                    
                    <!-- ========== AUDIT (admin uniquement) ========== -->
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= (strpos($current_path, '/audit/') !== false) ? 'active' : '' ?>" 
                               href="/Projet5_SYSCEBNL/views/audit/index.php">
                                <i class="fas fa-clipboard-list"></i> Audit
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <!-- ========== SAUVEGARDE (admin uniquement) ========== -->
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= (strpos($current_path, '/admin/') !== false) ? 'active' : '' ?>" 
                               href="/Projet5_SYSCEBNL/views/admin/backup.php">
                                <i class="fas fa-database"></i> Sauvegarde
                            </a>
                        </li>
                    <?php endif; ?>
                    
                <?php endif; ?>
            </ul>
            
            <!-- ========== PARTIE DROITE ========== -->
            <ul class="navbar-nav">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item d-flex align-items-center">
                        <span class="nav-link text-white">
                            <i class="fas fa-user-circle"></i>
                            <?= htmlspecialchars($_SESSION['prenom'] ?? 'Utilisateur') ?>
                            <span class="role-badge"><?= htmlspecialchars($_SESSION['role'] ?? '') ?></span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/Projet5_SYSCEBNL/logout.php" title="Déconnexion">
                            <i class="fas fa-sign-out-alt text-danger"></i>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/Projet5_SYSCEBNL/login.php">
                            <i class="fas fa-sign-in-alt"></i> Connexion
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main>