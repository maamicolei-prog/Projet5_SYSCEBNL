<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// ============================================================
// CHEMIN CORRECT : database.php est à la racine
// ============================================================
require_once __DIR__ . '/database.php';

$nom = $_SESSION['nom'] ?? 'Utilisateur';
$prenom = $_SESSION['prenom'] ?? '';
$role = $_SESSION['role'] ?? '';

try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM entites");
    $nbEntites = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM donateurs");
    $nbDonateurs = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM bailleurs");
    $nbBailleurs = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM projets");
    $nbProjets = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT SUM(montant_fcfa) as total FROM dons");
    $totalDons = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT SUM(montant) as total FROM depenses WHERE statut = 'valide'");
    $totalDepenses = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->query("
        SELECT d.*, don.nom as donateur, p.nom as projet
        FROM dons d
        JOIN donateurs don ON don.id = d.id_donateur
        LEFT JOIN projets p ON p.id = d.id_projet
        ORDER BY d.date_don DESC
        LIMIT 5
    ");
    $derniersDons = $stmt->fetchAll();
    
    // Données pour les graphiques
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(date_don, '%b %Y') as mois,
            SUM(montant_fcfa) as total
        FROM dons
        WHERE date_don >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(date_don, '%Y-%m')
        ORDER BY date_don ASC
    ");
    $evolutionDons = $stmt->fetchAll();
    
    $stmt = $pdo->query("
        SELECT 
            p.nom as projet,
            SUM(d.montant_fcfa) as total
        FROM dons d
        JOIN projets p ON p.id = d.id_projet
        GROUP BY p.id
        ORDER BY total DESC
        LIMIT 6
    ");
    $donsParProjet = $stmt->fetchAll();
    
    $stmt = $pdo->query("
        SELECT 
            compte_comptable,
            SUM(montant) as total
        FROM depenses
        WHERE statut = 'valide'
        GROUP BY compte_comptable
        ORDER BY total DESC
        LIMIT 6
    ");
    $depensesParCompte = $stmt->fetchAll();
    
    $mois = array_column($evolutionDons, 'mois');
    $montants = array_column($evolutionDons, 'total');
    
} catch (PDOException $e) {
    $nbEntites = 0;
    $nbDonateurs = 0;
    $nbBailleurs = 0;
    $nbProjets = 0;
    $totalDons = 0;
    $totalDepenses = 0;
    $derniersDons = [];
    $evolutionDons = [];
    $donsParProjet = [];
    $depensesParCompte = [];
    $mois = [];
    $montants = [];
}

$pageTitle = "Tableau de bord";
include 'includes/header.php';
?>

<style>
    .dashboard-stat {
        border-radius: 16px;
        padding: 20px 25px;
        color: white;
        transition: all 0.3s ease;
        cursor: default;
        position: relative;
        overflow: hidden;
        height: 100%;
    }
    .dashboard-stat:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 30px rgba(0,0,0,0.15);
    }
    .dashboard-stat .stat-icon {
        font-size: 2.8rem;
        opacity: 0.3;
        position: absolute;
        right: 15px;
        bottom: 10px;
    }
    .dashboard-stat .stat-number {
        font-size: 2.2rem;
        font-weight: 800;
        line-height: 1.2;
    }
    .dashboard-stat .stat-label {
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        opacity: 0.85;
        font-weight: 500;
    }
    .stat-primary { background: linear-gradient(135deg, #1565c0, #0d47a1); }
    .stat-success { background: linear-gradient(135deg, #1b5e20, #2e7d32); }
    .stat-info { background: linear-gradient(135deg, #00695c, #00897b); }
    .stat-warning { background: linear-gradient(135deg, #e65100, #f57c00); }
    .stat-purple { background: linear-gradient(135deg, #4a148c, #6a1b9a); }
    .stat-teal { background: linear-gradient(135deg, #004d40, #00695c); }
    
    .welcome-banner {
        background: linear-gradient(135deg, #1b5e20, #388e3c);
        border-radius: 16px;
        padding: 25px 35px;
        color: white;
        position: relative;
        overflow: hidden;
    }
    .welcome-banner::after {
        content: '';
        position: absolute;
        top: -50%;
        right: -20%;
        width: 400px;
        height: 400px;
        background: rgba(255,255,255,0.05);
        border-radius: 50%;
    }
    .welcome-banner h3, .welcome-banner p { position: relative; z-index: 1; }
    .role-badge-lg {
        background: rgba(255,255,255,0.2);
        padding: 4px 16px;
        border-radius: 50px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    .chart-card {
        border-radius: 16px;
        border: none;
        box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    }
    .chart-card .card-header {
        background: white;
        border-bottom: 2px solid #1b5e20;
        border-radius: 16px 16px 0 0;
        font-weight: 600;
        padding: 15px 20px;
    }
    .activity-table thead {
        background: #1b5e20;
        color: white;
    }
    .activity-table thead th {
        padding: 12px 15px;
        font-weight: 500;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    .activity-table tbody td {
        padding: 12px 15px;
        vertical-align: middle;
    }
    .activity-table tbody tr:hover {
        background: #f5f8f5;
    }
    .quick-access-btn {
        border-radius: 50px;
        padding: 10px 22px;
        font-weight: 500;
        transition: all 0.3s ease;
    }
    .quick-access-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    }
    .chart-container {
        position: relative;
        height: 250px;
    }
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .fade-in { animation: fadeInUp 0.6s ease forwards; }
</style>

<div class="container-fluid mt-4">

    <!-- Bannière de bienvenue -->
    <div class="welcome-banner fade-in mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h3 class="mb-1"><i class="fas fa-hand-peace me-2"></i> Bonjour, <?= htmlspecialchars($prenom . ' ' . $nom) ?></h3>
                <p class="mb-0 opacity-75"><i class="fas fa-calendar-alt me-1"></i> <?= date('l d F Y') ?></p>
            </div>
            <div class="d-flex align-items-center gap-2 mt-2 mt-sm-0">
                <span class="role-badge-lg"><i class="fas fa-user-circle me-1"></i> <?= htmlspecialchars($role) ?></span>
                <span class="role-badge-lg"><i class="fas fa-clock me-1"></i> <?= date('H:i') ?></span>
            </div>
        </div>
    </div>

    <!-- Statistiques -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6 fade-in">
            <div class="dashboard-stat stat-primary">
                <div class="stat-icon"><i class="fas fa-building"></i></div>
                <div class="stat-label">Entités</div>
                <div class="stat-number"><?= $nbEntites ?></div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 fade-in">
            <div class="dashboard-stat stat-success">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-label">Donateurs</div>
                <div class="stat-number"><?= $nbDonateurs ?></div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 fade-in">
            <div class="dashboard-stat stat-info">
                <div class="stat-icon"><i class="fas fa-handshake"></i></div>
                <div class="stat-label">Bailleurs</div>
                <div class="stat-number"><?= $nbBailleurs ?></div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6 fade-in">
            <div class="dashboard-stat stat-warning">
                <div class="stat-icon"><i class="fas fa-project-diagram"></i></div>
                <div class="stat-label">Projets</div>
                <div class="stat-number"><?= $nbProjets ?></div>
            </div>
        </div>
    </div>

    <!-- Deuxième ligne -->
    <div class="row g-3 mb-4">
        <div class="col-xl-6 col-lg-6 fade-in">
            <div class="dashboard-stat stat-purple">
                <div class="stat-icon"><i class="fas fa-gift"></i></div>
                <div class="stat-label">Total des dons</div>
                <div class="stat-number"><?= number_format($totalDons, 0, ',', ' ') ?></div>
                <div style="font-size:0.8rem; opacity:0.7;">FCFA</div>
            </div>
        </div>
        <div class="col-xl-6 col-lg-6 fade-in">
            <div class="dashboard-stat stat-teal">
                <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                <div class="stat-label">Dépenses validées</div>
                <div class="stat-number"><?= number_format($totalDepenses, 0, ',', ' ') ?></div>
                <div style="font-size:0.8rem; opacity:0.7;">FCFA</div>
            </div>
        </div>
    </div>

    <!-- GRAPHIQUES -->
    <div class="row g-3 mb-4">
        
        <?php if (!empty($evolutionDons)): ?>
        <div class="col-xl-6 fade-in">
            <div class="card chart-card">
                <div class="card-header">
                    <i class="fas fa-chart-line text-success me-2"></i>
                    Évolution des dons
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="chartEvolution"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($donsParProjet)): ?>
        <div class="col-xl-6 fade-in">
            <div class="card chart-card">
                <div class="card-header">
                    <i class="fas fa-chart-bar text-success me-2"></i>
                    Dons par projet
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="chartProjets"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
    </div>
    
    <?php if (!empty($depensesParCompte)): ?>
    <div class="row g-3 mb-4">
        <div class="col-xl-6 fade-in">
            <div class="card chart-card">
                <div class="card-header">
                    <i class="fas fa-chart-pie text-success me-2"></i>
                    Répartition des dépenses
                </div>
                <div class="card-body">
                    <div class="chart-container" style="height: 280px;">
                        <canvas id="chartDepenses"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-6 fade-in">
            <div class="card chart-card">
                <div class="card-header">
                    <i class="fas fa-chart-area text-success me-2"></i>
                    Résumé des flux
                </div>
                <div class="card-body text-center">
                    <div class="row">
                        <div class="col-6">
                            <div class="p-3 bg-success bg-opacity-10 rounded">
                                <h6 class="text-muted">Total Dons</h6>
                                <h4 class="text-success"><?= number_format($totalDons, 0, ',', ' ') ?> F</h4>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-danger bg-opacity-10 rounded">
                                <h6 class="text-muted">Total Dépenses</h6>
                                <h4 class="text-danger"><?= number_format($totalDepenses, 0, ',', ' ') ?> F</h4>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <?php $solde = $totalDons - $totalDepenses; ?>
                        <div class="p-3 bg-<?= $solde >= 0 ? 'success' : 'danger' ?> bg-opacity-10 rounded">
                            <h6 class="text-muted">Solde</h6>
                            <h4 class="text-<?= $solde >= 0 ? 'success' : 'danger' ?>">
                                <?= number_format($solde, 0, ',', ' ') ?> F
                            </h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Accès rapide -->
    <div class="card chart-card fade-in mb-4">
        <div class="card-header"><i class="fas fa-bolt text-warning me-2"></i> Accès rapide</div>
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2">
                <a href="views/entites/index.php" class="btn btn-primary quick-access-btn">
                    <i class="fas fa-building me-1"></i> Entités
                </a>
                <a href="donateurs.php" class="btn btn-success quick-access-btn">
                    <i class="fas fa-users me-1"></i> Donateurs
                </a>
                <a href="views/bailleurs/index.php" class="btn btn-info quick-access-btn text-white">
                    <i class="fas fa-handshake me-1"></i> Bailleurs
                </a>
                <a href="views/projets/index.php" class="btn btn-warning quick-access-btn text-white">
                    <i class="fas fa-project-diagram me-1"></i> Projets
                </a>
                <a href="views/dons/index.php" class="btn btn-danger quick-access-btn">
                    <i class="fas fa-gift me-1"></i> Dons
                </a>
                <a href="views/depenses/index.php" class="btn btn-secondary quick-access-btn">
                    <i class="fas fa-receipt me-1"></i> Dépenses
                </a>
                <a href="views/etats/registre_donateurs.php" class="btn btn-dark quick-access-btn">
                    <i class="fas fa-book me-1"></i> Registre
                </a>
            </div>
        </div>
    </div>

    <!-- Derniers dons -->
    <?php if (!empty($derniersDons)): ?>
    <div class="card chart-card fade-in">
        <div class="card-header"><i class="fas fa-clock text-success me-2"></i> Derniers dons enregistrés</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table activity-table mb-0">
                    <thead>
                        <tr>
                            <th>N° Don</th>
                            <th>Donateur</th>
                            <th>Date</th>
                            <th>Montant</th>
                            <th>Projet</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($derniersDons as $don): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($don['numero_don']) ?></code></td>
                                <td><strong><?= htmlspecialchars($don['donateur']) ?></strong></td>
                                <td><?= date('d/m/Y', strtotime($don['date_don'])) ?></td>
                                <td><span class="fw-bold"><?= number_format($don['montant_fcfa'], 0, ',', ' ') ?> FCFA</span></td>
                                <td><?= htmlspecialchars($don['projet'] ?? 'Libre') ?></td>
                                <td>
                                    <span class="badge bg-<?= $don['recu_emis'] ? 'success' : 'warning' ?>">
                                        <?= $don['recu_emis'] ? '✅ Reçu émis' : '⏳ En attente' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="text-center text-muted small mt-4 py-3 border-top">
        &copy; <?= date('Y') ?> - Projet 5 SYSCEBNL - Gestion ONG/Associations
    </div>
</div>

<!-- Scripts Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const colors = ['#1b5e20', '#2e7d32', '#388e3c', '#43a047', '#4caf50', '#66bb6a'];
    const colorsPie = ['#1b5e20', '#2e7d32', '#388e3c', '#43a047', '#4caf50', '#66bb6a'];
    
    <?php if (!empty($evolutionDons)): ?>
    const ctx1 = document.getElementById('chartEvolution').getContext('2d');
    const evolutionData = <?= json_encode($evolutionDons) ?>;
    const mois = <?= json_encode($mois) ?>;
    const montants = <?= json_encode($montants) ?>;
    
    new Chart(ctx1, {
        type: 'line',
        data: {
            labels: mois,
            datasets: [{
                label: 'Dons (FCFA)',
                data: montants,
                borderColor: '#1b5e20',
                backgroundColor: 'rgba(27, 94, 32, 0.1)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#1b5e20',
                pointBorderColor: 'white',
                pointBorderWidth: 2,
                pointRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: function(value) { return value.toLocaleString() + ' F'; } }
                }
            }
        }
    });
    <?php endif; ?>
    
    <?php if (!empty($donsParProjet)): ?>
    const ctx2 = document.getElementById('chartProjets').getContext('2d');
    const projetData = <?= json_encode($donsParProjet) ?>;
    const projetLabels = projetData.map(d => d.projet);
    const projetValues = projetData.map(d => parseFloat(d.total) || 0);
    
    new Chart(ctx2, {
        type: 'bar',
        data: {
            labels: projetLabels,
            datasets: [{
                label: 'Dons (FCFA)',
                data: projetValues,
                backgroundColor: colors.slice(0, projetLabels.length),
                borderRadius: 8,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: function(value) { return value.toLocaleString() + ' F'; } }
                }
            }
        }
    });
    <?php endif; ?>
    
    <?php if (!empty($depensesParCompte)): ?>
    const ctx3 = document.getElementById('chartDepenses').getContext('2d');
    const depensesData = <?= json_encode($depensesParCompte) ?>;
    const depensesLabels = depensesData.map(d => 'Compte ' + d.compte_comptable);
    const depensesValues = depensesData.map(d => parseFloat(d.total) || 0);
    
    new Chart(ctx3, {
        type: 'doughnut',
        data: {
            labels: depensesLabels,
            datasets: [{
                data: depensesValues,
                backgroundColor: colorsPie.slice(0, depensesLabels.length),
                borderWidth: 2,
                borderColor: 'white'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 10,
                        usePointStyle: true,
                        pointStyle: 'circle'
                    }
                }
            }
        }
    });
    <?php endif; ?>
});
</script>

<?php include 'includes/footer.php'; ?>