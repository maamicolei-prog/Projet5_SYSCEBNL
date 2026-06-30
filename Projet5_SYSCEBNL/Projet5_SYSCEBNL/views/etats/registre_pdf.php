<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    die("Accès non autorisé");
}

// Récupérer les paramètres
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
$where[] = "d.date_don BETWEEN ? AND ?";
$params[] = $date_debut;
$params[] = $date_fin;

$whereClause = "WHERE " . implode(" AND ", $where);

// Récupérer les données
$sql = "
    SELECT 
        d.*,
        don.nom as donateur_nom,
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

$entite_nom = '';
if ($id_entite > 0) {
    $stmt = $pdo->prepare("SELECT nom FROM entites WHERE id = ?");
    $stmt->execute([$id_entite]);
    $entite_nom = $stmt->fetch()['nom'] ?? '';
}

// Générer le PDF avec TCPDF
require_once __DIR__ . '/../../vendor/autoload.php';

$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('Projet 5 SYSCEBNL');
$pdf->SetAuthor('Étudiant DESCAF 1');
$pdf->SetTitle('Registre des donateurs');
$pdf->SetSubject('Registre SYSCEBNL');
$pdf->SetKeywords('SYSCEBNL, registre, donateurs');

// Supprimer les en-têtes/footers par défaut
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

$pdf->AddPage();

// Titre
$pdf->SetFont('helvetica', 'B', 18);
$pdf->Cell(0, 10, 'REGISTRE DES DONATEURS', 0, 1, 'C');
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 8, $entite_nom ?: 'Toutes les entités', 0, 1, 'C');
$pdf->SetFont('helvetica', '', 11);
$pdf->Cell(0, 6, 'Periode du ' . date('d/m/Y', strtotime($date_debut)) . ' au ' . date('d/m/Y', strtotime($date_fin)), 0, 1, 'C');
$pdf->Ln(5);

// Tableau
$html = '
<table border="1" cellpadding="5" style="width:100%; border-collapse:collapse; font-size:9pt;">
    <thead>
        <tr style="background-color:#e8eaf6; font-weight:bold;">
            <th style="width:8%;">N°</th>
            <th style="width:15%;">Date</th>
            <th style="width:25%;">Donateur</th>
            <th style="width:20%;">Entité</th>
            <th style="width:12%;">Montant</th>
            <th style="width:20%;">Projet</th>
        </tr>
    </thead>
    <tbody>';

if (empty($dons)) {
    $html .= '<tr><td colspan="6" style="text-align:center;">Aucun don enregistré</td></tr>';
} else {
    $total = 0;
    $i = 1;
    foreach ($dons as $don) {
        $total += $don['montant_fcfa'];
        $html .= '
        <tr>
            <td>' . $i++ . '</td>
            <td>' . date('d/m/Y', strtotime($don['date_don'])) . '</td>
            <td><strong>' . htmlspecialchars($don['donateur_nom']) . '</strong><br><small>' . htmlspecialchars($don['type'] ?? '') . '</small></td>
            <td>' . htmlspecialchars($don['entite_nom']) . '</td>
            <td style="text-align:right;">' . number_format($don['montant_fcfa'], 0, ',', ' ') . '</td>
            <td>' . htmlspecialchars($don['projet_nom'] ?? 'Libre') . '</td>
        </tr>';
    }
    $html .= '
        <tr style="font-weight:bold; background-color:#e8eaf6;">
            <td colspan="4" style="text-align:right;">TOTAL</td>
            <td style="text-align:right;">' . number_format($total, 0, ',', ' ') . '</td>
            <td></td>
        </tr>';
}

$html .= '
    </tbody>
</table>';

$pdf->writeHTML($html, true, false, true, false, '');

// Signatures
$pdf->Ln(10);
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(80, 10, 'Le comptable', 0, 0, 'C');
$pdf->Cell(80, 10, 'Le responsable', 0, 1, 'C');
$pdf->Cell(80, 5, '_________________', 0, 0, 'C');
$pdf->Cell(80, 5, '_________________', 0, 1, 'C');

$pdf->Ln(5);
$pdf->SetFont('helvetica', 'I', 8);
$pdf->Cell(0, 5, 'Registre cote et paraphe conforme aux exigences du SYSCEBNL', 0, 1, 'C');
$pdf->Cell(0, 5, 'Genere le ' . date('d/m/Y à H:i'), 0, 1, 'C');

// Sortie du PDF
$pdf->Output('Registre_donateurs_' . date('Y-m-d') . '.pdf', 'D');
exit();
?>