<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$pageTitle = "Compte de résultat SYSCEBNL";
include __DIR__ . '/../../includes/header.php';
?>

<style>
    .resultat-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    }
    .resultat-card .card-header {
        background: white;
        border-bottom: 2px solid #1b5e20;
        border-radius: 12px 12px 0 0;
        font-weight: 600;
        padding: 15px 20px;
    }
    .resultat-card .card-body {
        padding: 20px;
    }
    .resultat-item {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    .resultat-item:last-child {
        border-bottom: none;
    }
    .resultat-total {
        font-weight: 700;
        font-size: 1.1rem;
        padding: 10px 0;
        border-top: 2px solid #1b5e20;
        margin-top: 5px;
    }
    .resultat-excedent {
        background: #e8f5e9;
        padding: 15px;
        border-radius: 8px;
        text-align: center;
        font-weight: 700;
        font-size: 1.2rem;
        color: #1b5e20;
    }
    .resultat-deficit {
        background: #ffebee;
        padding: 15px;
        border-radius: 8px;
        text-align: center;
        font-weight: 700;
        font-size: 1.2rem;
        color: #c62828;
    }
</style>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-chart-bar text-success"></i> Compte de résultat SYSCEBNL</h2>
        <div>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Imprimer
            </button>
            <a href="export_resultat_pdf.php" class="btn btn-danger" target="_blank">
                <i class="fas fa-file-pdf"></i> PDF
            </a>
        </div>
    </div>

    <?php
    // ============================================================
    // RÉCUPÉRER LES DONNÉES POUR LE COMPTE DE RÉSULTAT
    // ============================================================
    
    // ---- PRODUITS ----
    // Total des dons
    $stmt = $pdo->query("SELECT SUM(montant_fcfa) as total FROM dons");
    $total_dons = $stmt->fetch()['total'] ?? 0;
    
    // Total des subventions (à ajouter si vous avez une table subventions)
    $total_subventions = 0;
    
    // Total des cotisations (à ajouter si vous avez une table cotisations)
    $total_cotisations = 0;
    
    // ---- CHARGES ----
    // Total des dépenses validées par type (nature)
    $stmt = $pdo->query("
        SELECT 
            SUM(montant) as total,
            compte_comptable
        FROM depenses 
        WHERE statut = 'valide'
        GROUP BY compte_comptable
        ORDER BY compte_comptable
    ");
    $depenses_par_compte = $stmt->fetchAll();
    
    // Total des charges
    $stmt = $pdo->query("SELECT SUM(montant) as total FROM depenses WHERE statut = 'valide'");
    $total_charges = $stmt->fetch()['total'] ?? 0;
    
    // ---- RÉSULTAT ----
    $total_produits = $total_dons + $total_subventions + $total_cotisations;
    $resultat = $total_produits - $total_charges;
    ?>
    
    <div class="row">
        <!-- PRODUITS -->
        <div class="col-md-6">
            <div class="card resultat-card">
                <div class="card-header">
                    <h5 class="mb-0 text-success"><i class="fas fa-arrow-up"></i> PRODUITS</h5>
                </div>
                <div class="card-body">
                    <div class="resultat-item">
                        <span>Dons</span>
                        <span class="fw-bold"><?= number_format($total_dons, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="resultat-item">
                        <span>Subventions</span>
                        <span class="fw-bold"><?= number_format($total_subventions, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="resultat-item">
                        <span>Cotisations</span>
                        <span class="fw-bold"><?= number_format($total_cotisations, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="resultat-total">
                        <span>TOTAL PRODUITS</span>
                        <span class="text-success"><?= number_format($total_produits, 0, ',', ' ') ?> F</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- CHARGES -->
        <div class="col-md-6">
            <div class="card resultat-card">
                <div class="card-header">
                    <h5 class="mb-0 text-danger"><i class="fas fa-arrow-down"></i> CHARGES</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($depenses_par_compte)): ?>
                        <div class="resultat-item">
                            <span>Aucune charge enregistrée</span>
                            <span class="fw-bold">0 F</span>
                        </div>
                    <?php else: ?>
                        <?php foreach ($depenses_par_compte as $depense): ?>
                            <div class="resultat-item">
                                <span>Compte <?= htmlspecialchars($depense['compte_comptable']) ?></span>
                                <span class="fw-bold"><?= number_format($depense['total'], 0, ',', ' ') ?> F</span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <div class="resultat-total">
                        <span>TOTAL CHARGES</span>
                        <span class="text-danger"><?= number_format($total_charges, 0, ',', ' ') ?> F</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- RÉSULTAT -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card resultat-card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-calculator"></i> RÉSULTAT</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 text-center">
                            <h6>Produits</h6>
                            <div class="display-6 text-success"><?= number_format($total_produits, 0, ',', ' ') ?> F</div>
                        </div>
                        <div class="col-md-4 text-center">
                            <h6>Charges</h6>
                            <div class="display-6 text-danger"><?= number_format($total_charges, 0, ',', ' ') ?> F</div>
                        </div>
                        <div class="col-md-4 text-center">
                            <h6>Résultat</h6>
                            <?php if ($resultat >= 0): ?>
                                <div class="display-6 text-success">+ <?= number_format($resultat, 0, ',', ' ') ?> F</div>
                                <span class="badge bg-success">Excédent</span>
                            <?php else: ?>
                                <div class="display-6 text-danger"><?= number_format($resultat, 0, ',', ' ') ?> F</div>
                                <span class="badge bg-danger">Déficit</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="text-center text-muted small mt-4">
        Compte de résultat établi le <?= date('d/m/Y à H:i') ?> - Conforme au SYSCEBNL
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>