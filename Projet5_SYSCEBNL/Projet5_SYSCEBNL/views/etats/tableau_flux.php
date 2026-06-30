<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$pageTitle = "Tableau des flux de trésorerie SYSCEBNL";
include __DIR__ . '/../../includes/header.php';
?>

<style>
    .flux-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        margin-bottom: 20px;
    }
    .flux-card .card-header {
        background: white;
        border-bottom: 2px solid #1b5e20;
        border-radius: 12px 12px 0 0;
        font-weight: 600;
        padding: 15px 20px;
    }
    .flux-item {
        display: flex;
        justify-content: space-between;
        padding: 10px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    .flux-item:last-child {
        border-bottom: none;
    }
    .flux-total {
        font-weight: 700;
        font-size: 1.1rem;
        padding: 12px 0;
        border-top: 2px solid #1b5e20;
        margin-top: 5px;
    }
    .flux-positif { color: #1b5e20; }
    .flux-negatif { color: #c62828; }
    .flux-sous-total {
        font-weight: 600;
        padding: 10px 0;
        border-top: 1px dashed #ccc;
        margin-top: 5px;
    }
</style>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-exchange-alt text-success"></i> Tableau des flux de trésorerie</h2>
        <div>
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Imprimer
            </button>
        </div>
    </div>

    <?php
    // ============================================================
    // RÉCUPÉRER LES DONNÉES
    // ============================================================
    
    // ---- FLUX D'EXPLOITATION ----
    // Encaissements : dons
    $stmt = $pdo->query("SELECT SUM(montant_fcfa) as total FROM dons");
    $encaissements_dons = $stmt->fetch()['total'] ?? 0;
    
    // Décaissements : dépenses validées
    $stmt = $pdo->query("SELECT SUM(montant) as total FROM depenses WHERE statut = 'valide'");
    $decaissements_depenses = $stmt->fetch()['total'] ?? 0;
    
    // Flux d'exploitation net
    $flux_exploitation = $encaissements_dons - $decaissements_depenses;
    
    // ---- FLUX D'INVESTISSEMENT ----
    // Achats d'immobilisations (à adapter selon votre structure)
    $achats_immobilisations = 0;
    
    // Cessions d'immobilisations
    $cessions_immobilisations = 0;
    
    // Flux d'investissement net
    $flux_investissement = $cessions_immobilisations - $achats_immobilisations;
    
    // ---- FLUX DE FINANCEMENT ----
    // Subventions reçues
    $subventions_recues = 0;
    
    // Emprunts reçus
    $emprunts_recus = 0;
    
    // Remboursements d'emprunts
    $remboursements_emprunts = 0;
    
    // Flux de financement net
    $flux_financement = $subventions_recues + $emprunts_recus - $remboursements_emprunts;
    
    // ---- VARIATION DE TRÉSORERIE ----
    $variation_tresorerie = $flux_exploitation + $flux_investissement + $flux_financement;
    
    // Trésorerie initiale (à définir ou calculer)
    $tresorerie_initiale = 0;
    
    // Trésorerie finale
    $tresorerie_finale = $tresorerie_initiale + $variation_tresorerie;
    ?>
    
    <!-- RÉSUMÉ -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card flux-card">
                <div class="card-body text-center">
                    <h6 class="text-muted">Flux d'exploitation</h6>
                    <h3 class="<?= $flux_exploitation >= 0 ? 'flux-positif' : 'flux-negatif' ?>">
                        <?= number_format($flux_exploitation, 0, ',', ' ') ?> F
                    </h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card flux-card">
                <div class="card-body text-center">
                    <h6 class="text-muted">Flux d'investissement</h6>
                    <h3 class="<?= $flux_investissement >= 0 ? 'flux-positif' : 'flux-negatif' ?>">
                        <?= number_format($flux_investissement, 0, ',', ' ') ?> F
                    </h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card flux-card">
                <div class="card-body text-center">
                    <h6 class="text-muted">Flux de financement</h6>
                    <h3 class="<?= $flux_financement >= 0 ? 'flux-positif' : 'flux-negatif' ?>">
                        <?= number_format($flux_financement, 0, ',', ' ') ?> F
                    </h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card flux-card">
                <div class="card-body text-center">
                    <h6 class="text-muted">Variation de trésorerie</h6>
                    <h3 class="<?= $variation_tresorerie >= 0 ? 'flux-positif' : 'flux-negatif' ?>">
                        <?= number_format($variation_tresorerie, 0, ',', ' ') ?> F
                    </h3>
                </div>
            </div>
        </div>
    </div>

    <!-- TABLEAU DÉTAILLÉ -->
    <div class="row">
        <div class="col-md-12">
            <div class="card flux-card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-list"></i> Détail des flux</h5>
                </div>
                <div class="card-body">
                    
                    <!-- 1. FLUX D'EXPLOITATION -->
                    <h6 class="mt-2 text-primary"><i class="fas fa-arrow-right"></i> 1. Flux d'exploitation</h6>
                    <div class="flux-item">
                        <span>Encaissements : Dons reçus</span>
                        <span class="flux-positif">+ <?= number_format($encaissements_dons, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="flux-item">
                        <span>Décaissements : Dépenses payées</span>
                        <span class="flux-negatif">- <?= number_format($decaissements_depenses, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="flux-sous-total">
                        <span><strong>Flux d'exploitation net</strong></span>
                        <span class="<?= $flux_exploitation >= 0 ? 'flux-positif' : 'flux-negatif' ?> fw-bold">
                            <?= number_format($flux_exploitation, 0, ',', ' ') ?> F
                        </span>
                    </div>
                    
                    <!-- 2. FLUX D'INVESTISSEMENT -->
                    <h6 class="mt-4 text-primary"><i class="fas fa-arrow-right"></i> 2. Flux d'investissement</h6>
                    <div class="flux-item">
                        <span>Achats d'immobilisations</span>
                        <span class="flux-negatif">- <?= number_format($achats_immobilisations, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="flux-item">
                        <span>Cessions d'immobilisations</span>
                        <span class="flux-positif">+ <?= number_format($cessions_immobilisations, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="flux-sous-total">
                        <span><strong>Flux d'investissement net</strong></span>
                        <span class="<?= $flux_investissement >= 0 ? 'flux-positif' : 'flux-negatif' ?> fw-bold">
                            <?= number_format($flux_investissement, 0, ',', ' ') ?> F
                        </span>
                    </div>
                    
                    <!-- 3. FLUX DE FINANCEMENT -->
                    <h6 class="mt-4 text-primary"><i class="fas fa-arrow-right"></i> 3. Flux de financement</h6>
                    <div class="flux-item">
                        <span>Subventions reçues</span>
                        <span class="flux-positif">+ <?= number_format($subventions_recues, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="flux-item">
                        <span>Emprunts reçus</span>
                        <span class="flux-positif">+ <?= number_format($emprunts_recus, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="flux-item">
                        <span>Remboursements d'emprunts</span>
                        <span class="flux-negatif">- <?= number_format($remboursements_emprunts, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="flux-sous-total">
                        <span><strong>Flux de financement net</strong></span>
                        <span class="<?= $flux_financement >= 0 ? 'flux-positif' : 'flux-negatif' ?> fw-bold">
                            <?= number_format($flux_financement, 0, ',', ' ') ?> F
                        </span>
                    </div>
                    
                    <!-- 4. VARIATION DE TRÉSORERIE -->
                    <h6 class="mt-4 text-primary"><i class="fas fa-arrow-right"></i> 4. Variation de trésorerie</h6>
                    <div class="flux-sous-total" style="border-top: 2px solid #1b5e20; border-bottom: 2px solid #1b5e20; padding: 12px 0;">
                        <span><strong>VARIATION DE TRÉSORERIE</strong></span>
                        <span class="<?= $variation_tresorerie >= 0 ? 'flux-positif' : 'flux-negatif' ?> fw-bold" style="font-size:1.2rem;">
                            <?= number_format($variation_tresorerie, 0, ',', ' ') ?> F
                        </span>
                    </div>
                    
                    <!-- 5. TRÉSORERIE -->
                    <h6 class="mt-4 text-primary"><i class="fas fa-arrow-right"></i> 5. Trésorerie</h6>
                    <div class="flux-item">
                        <span>Trésorerie initiale</span>
                        <span><?= number_format($tresorerie_initiale, 0, ',', ' ') ?> F</span>
                    </div>
                    <div class="flux-item">
                        <span>Variation de trésorerie</span>
                        <span class="<?= $variation_tresorerie >= 0 ? 'flux-positif' : 'flux-negatif' ?>">
                            <?= number_format($variation_tresorerie, 0, ',', ' ') ?> F
                        </span>
                    </div>
                    <div class="flux-total">
                        <span><strong>TRÉSORERIE FINALE</strong></span>
                        <span class="<?= $tresorerie_finale >= 0 ? 'flux-positif' : 'flux-negatif' ?> fw-bold" style="font-size:1.2rem;">
                            <?= number_format($tresorerie_finale, 0, ',', ' ') ?> F
                        </span>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>
    
    <div class="text-center text-muted small mt-4">
        Tableau des flux de trésorerie établi le <?= date('d/m/Y à H:i') ?> - Conforme au SYSCEBNL
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>