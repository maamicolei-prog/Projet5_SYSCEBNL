<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$pageTitle = "Bilan SYSCEBNL";
include __DIR__ . '/../../includes/header.php';
?>

<style>
    .bilan-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        margin-bottom: 20px;
    }
    .bilan-card .card-header {
        background: white;
        border-bottom: 2px solid #1b5e20;
        border-radius: 12px 12px 0 0;
        font-weight: 600;
        padding: 15px 20px;
    }
    .bilan-item {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    .bilan-item:last-child {
        border-bottom: none;
    }
    .bilan-total {
        font-weight: 700;
        font-size: 1.1rem;
        padding: 12px 0;
        border-top: 2px solid #1b5e20;
        margin-top: 5px;
    }
    .actif { color: #1565c0; }
    .passif { color: #c62828; }
</style>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-balance-scale text-success"></i> Bilan SYSCEBNL</h2>
        <div>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Imprimer
            </button>
        </div>
    </div>

    <?php
    // ============================================================
    // RÉCUPÉRER LES DONNÉES POUR LE BILAN
    // ============================================================
    
    // ---- ACTIF ----
    // Actif immobilisé (à adapter selon votre structure)
    $actif_immobilise = 0;
    
    // Actif circulant (créances, etc.)
    $actif_circulant = 0;
    
    // Trésorerie (somme des dons - dépenses)
    $stmt = $pdo->query("SELECT SUM(montant_fcfa) as total FROM dons");
    $total_dons = $stmt->fetch()['total'] ?? 0;
    
    $stmt = $pdo->query("SELECT SUM(montant) as total FROM depenses WHERE statut = 'valide'");
    $total_depenses = $stmt->fetch()['total'] ?? 0;
    
    $tresorerie = $total_dons - $total_depenses;
    
    // Total actif
    $total_actif = $actif_immobilise + $actif_circulant + $tresorerie;
    
    // ---- PASSIF ----
    // Fonds propres (à adapter)
    $fonds_propres = 0;
    
    // Dettes (à adapter)
    $dettes = 0;
    
    // Fonds dédiés (subventions non encore utilisées)
    $fonds_dedies = 0;
    
    // Total passif
    $total_passif = $fonds_propres + $dettes + $fonds_dedies;
    ?>

    <div class="row">
        <!-- ACTIF -->
        <div class="col-md-6">
            <div class="card bilan-card">
                <div class="card-header">
                    <h5 class="mb-0 text-primary"><i class="fas fa-arrow-right"></i> ACTIF</h5>
                </div>
                <div class="card-body">
                    <div class="bilan-item">
                        <span>Actif immobilisé</span>
                        <span class="fw-bold actif"><?= number_format($actif_immobilise, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="bilan-item">
                        <span>Actif circulant</span>
                        <span class="fw-bold actif"><?= number_format($actif_circulant, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="bilan-item">
                        <span>Trésorerie</span>
                        <span class="fw-bold actif"><?= number_format($tresorerie, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="bilan-total">
                        <span><strong>TOTAL ACTIF</strong></span>
                        <span class="text-primary fw-bold"><?= number_format($total_actif, 0, ',', ' ') ?> F</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- PASSIF -->
        <div class="col-md-6">
            <div class="card bilan-card">
                <div class="card-header">
                    <h5 class="mb-0 text-danger"><i class="fas fa-arrow-left"></i> PASSIF</h5>
                </div>
                <div class="card-body">
                    <div class="bilan-item">
                        <span>Fonds propres</span>
                        <span class="fw-bold passif"><?= number_format($fonds_propres, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="bilan-item">
                        <span>Dettes</span>
                        <span class="fw-bold passif"><?= number_format($dettes, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="bilan-item">
                        <span>Fonds dédiés</span>
                        <span class="fw-bold passif"><?= number_format($fonds_dedies, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="bilan-total">
                        <span><strong>TOTAL PASSIF</strong></span>
                        <span class="text-danger fw-bold"><?= number_format($total_passif, 0, ',', ' ') ?> F</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Vérification de l'équilibre -->
    <div class="row mt-3">
        <div class="col-md-12">
            <div class="card bilan-card">
                <div class="card-body text-center">
                    <?php if ($total_actif == $total_passif): ?>
                        <h5 class="text-success">
                            <i class="fas fa-check-circle"></i> 
                            Bilan équilibré : Actif = Passif (<?= number_format($total_actif, 0, ',', ' ') ?> F)
                        </h5>
                    <?php else: ?>
                        <h5 class="text-warning">
                            <i class="fas fa-exclamation-triangle"></i> 
                            Écart de <?= number_format(abs($total_actif - $total_passif), 0, ',', ' ') ?> F
                            (<?= $total_actif > $total_passif ? 'Actif supérieur' : 'Passif supérieur' ?>)
                        </h5>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="text-center text-muted small mt-4">
        Bilan établi le <?= date('d/m/Y à H:i') ?> - Conforme au SYSCEBNL
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>