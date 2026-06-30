<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

// Récupérer les entités pour le filtre
$entites = $pdo->query("SELECT id, nom FROM entites ORDER BY nom")->fetchAll();

$id_entite = isset($_GET['id_entite']) ? intval($_GET['id_entite']) : 0;
$date_debut = isset($_GET['date_debut']) ? $_GET['date_debut'] : date('Y-m-01');
$date_fin = isset($_GET['date_fin']) ? $_GET['date_fin'] : date('Y-m-t');

// Construction de la requête
$where = [];
$params = [];

if ($id_entite > 0) {
    $where[] = "d.id_entite = ?";
    $params[] = $id_entite;
}

if ($date_debut && $date_fin) {
    $where[] = "d.date_don BETWEEN ? AND ?";
    $params[] = $date_debut;
    $params[] = $date_fin;
}

$whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";

// Récupérer les dons pour le registre
$sql = "
    SELECT 
        d.*,
        don.nom as donateur_nom,
        don.type as donateur_type,
        e.nom as entite_nom,
        p.nom as projet_nom
    FROM dons d
    JOIN donateurs don ON don.id = d.id_donateur
    JOIN entites e ON e.id = d.id_entite
    LEFT JOIN projets p ON p.id = d.id_projet
    $whereClause
    ORDER BY d.date_don ASC, d.id ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$dons = $stmt->fetchAll();

// Récupérer le nom de l'entité pour l'en-tête
$entite_nom = '';
if ($id_entite > 0) {
    $stmt = $pdo->prepare("SELECT nom FROM entites WHERE id = ?");
    $stmt->execute([$id_entite]);
    $entite_nom = $stmt->fetch()['nom'] ?? '';
}

$pageTitle = "Registre des donateurs";
include __DIR__ . '/../../includes/header.php';
?>

<style>
    .registre-papier {
        background: white;
        padding: 30px;
        border: 2px solid #333;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        font-family: 'Times New Roman', Times, serif;
        max-width: 1100px;
        margin: 0 auto;
    }
    .registre-papier .titre {
        text-align: center;
        font-size: 1.8rem;
        font-weight: bold;
        text-transform: uppercase;
        border-bottom: 3px double #333;
        padding-bottom: 10px;
        margin-bottom: 15px;
    }
    .registre-papier .sous-titre {
        text-align: center;
        font-size: 1.1rem;
        margin-bottom: 10px;
    }
    .registre-papier .periode {
        text-align: center;
        font-size: 0.95rem;
        margin-bottom: 20px;
        color: #555;
    }
    .registre-papier table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.85rem;
    }
    .registre-papier th {
        background-color: #e8eaf6;
        border: 1px solid #333;
        padding: 8px 10px;
        text-align: left;
        font-weight: bold;
    }
    .registre-papier td {
        border: 1px solid #333;
        padding: 6px 10px;
    }
    .registre-papier .signature-block {
        margin-top: 30px;
        display: flex;
        justify-content: space-between;
        font-size: 0.9rem;
        border-top: 1px solid #ccc;
        padding-top: 15px;
    }
    .registre-papier .signature-block div {
        text-align: center;
    }
    .registre-papier .signature-line {
        margin-top: 30px;
        border-top: 1px solid #333;
        padding-top: 5px;
        width: 200px;
        display: inline-block;
    }
    .registre-papier .numero-page {
        text-align: right;
        font-size: 0.8rem;
        color: #888;
        margin-top: 10px;
    }
    @media print {
        .no-print { display: none !important; }
        .registre-papier { border: none; box-shadow: none; padding: 20px; }
    }
</style>

<div class="container-fluid mt-4">
    
    <!-- Filtres (non imprimables) -->
    <div class="no-print mb-4">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-filter"></i> Filtrer le registre
            </div>
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Entité</label>
                        <select name="id_entite" class="form-select">
                            <option value="0">-- Toutes les entités --</option>
                            <?php foreach ($entites as $entite): ?>
                                <option value="<?= $entite['id'] ?>" <?= $id_entite == $entite['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($entite['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Date début</label>
                        <input type="date" name="date_debut" class="form-control" value="<?= htmlspecialchars($date_debut) ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Date fin</label>
                        <input type="date" name="date_fin" class="form-control" value="<?= htmlspecialchars($date_fin) ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-search"></i> Filtrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="d-flex gap-2 mt-3">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Imprimer / PDF
            </button>
            <a href="export_registre_pdf.php?id_entite=<?= $id_entite ?>&date_debut=<?= urlencode($date_debut) ?>&date_fin=<?= urlencode($date_fin) ?>" 
               class="btn btn-danger" target="_blank">
                <i class="fas fa-file-pdf"></i> Exporter en PDF (TCPDF)
            </a>
        </div>
    </div>

    <!-- Registre -->
    <div class="registre-papier" id="registre">
        <div class="titre">REGISTRE DES DONATEURS</div>
        <div class="sous-titre">
            <?= htmlspecialchars($entite_nom ?: 'Toutes les entités') ?>
        </div>
        <div class="periode">
            Période du <?= date('d/m/Y', strtotime($date_debut)) ?> au <?= date('d/m/Y', strtotime($date_fin)) ?>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th style="width:8%;">N°</th>
                    <th style="width:15%;">Date</th>
                    <th style="width:25%;">Donateur</th>
                    <th style="width:20%;">Entité</th>
                    <th style="width:12%;">Montant (FCFA)</th>
                    <th style="width:20%;">Projet</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($dons)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; padding:20px;">
                            Aucun don enregistré sur cette période
                        </td>
                    </tr>
                <?php else: ?>
                    <?php 
                    $total = 0;
                    $i = 1;
                    foreach ($dons as $don): 
                        $total += $don['montant_fcfa'];
                    ?>
                        <tr>
                            <td><?= $i++ ?></td>
                            <td><?= date('d/m/Y', strtotime($don['date_don'])) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($don['donateur_nom']) ?></strong>
                                <br><small style="color:#666;"><?= htmlspecialchars($don['donateur_type']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($don['entite_nom']) ?></td>
                            <td style="text-align:right;">
                                <?= number_format($don['montant_fcfa'], 0, ',', ' ') ?>
                            </td>
                            <td><?= htmlspecialchars($don['projet_nom'] ?? 'Libre') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr style="font-weight:bold; background:#e8eaf6;">
                        <td colspan="4" style="text-align:right;">TOTAL</td>
                        <td style="text-align:right;"><?= number_format($total, 0, ',', ' ') ?></td>
                        <td></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        
        <!-- Signatures -->
        <div class="signature-block">
            <div>
                <div class="signature-line">&nbsp;</div>
                <strong>Le comptable</strong>
            </div>
            <div>
                <div class="signature-line">&nbsp;</div>
                <strong>Le responsable</strong>
            </div>
        </div>
        
        <div style="text-align:center; margin-top:10px; font-size:0.8rem; color:#888;">
            Registre coté et paraphé conforme aux exigences du SYSCEBNL
        </div>
        <div class="numero-page">
            Page 1/1 - Généré le <?= date('d/m/Y à H:i') ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>