<?php
session_start();
require_once __DIR__ . '/../../database.php';

// Vérifier que l'utilisateur est admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit();
}

$message = '';
$error = '';

// ============================================================
// 1. CRÉER UNE SAUVEGARDE
// ============================================================
if (isset($_GET['action']) && $_GET['action'] === 'create') {
    $backupDir = __DIR__ . '/../../backups/';
    
    // Créer le dossier backups s'il n'existe pas
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0777, true);
    }
    
    $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
    $filepath = $backupDir . $filename;
    
    // Commande mysqldump
    $dbName = 'projet5_syscebnl';
    $user = 'root';
    $pass = '';
    $host = 'localhost';
    
    // Chemin vers mysqldump (Windows)
    $mysqldump = 'C:\xampp\mysql\bin\mysqldump.exe';
    
    // Construire la commande
    $command = "\"$mysqldump\" --user=$user --password=$pass --host=$host --add-drop-table $dbName > \"$filepath\" 2>&1";
    
    exec($command, $output, $returnCode);
    
    if ($returnCode === 0) {
        // Log de l'action
        logAction($pdo, $_SESSION['user_id'], 'BACKUP', 'database', 0);
        $message = "✅ Sauvegarde créée avec succès : <strong>$filename</strong>";
    } else {
        $error = "❌ Erreur lors de la sauvegarde : " . implode(' ', $output);
    }
}

// ============================================================
// 2. SUPPRIMER UNE SAUVEGARDE
// ============================================================
if (isset($_GET['delete'])) {
    $file = basename($_GET['delete']);
    $filepath = __DIR__ . '/../../backups/' . $file;
    
    if (file_exists($filepath) && unlink($filepath)) {
        $message = "✅ Sauvegarde supprimée : <strong>$file</strong>";
    } else {
        $error = "❌ Impossible de supprimer le fichier.";
    }
}

// ============================================================
// 3. TÉLÉCHARGER UNE SAUVEGARDE
// ============================================================
if (isset($_GET['download'])) {
    $file = basename($_GET['download']);
    $filepath = __DIR__ . '/../../backups/' . $file;
    
    if (file_exists($filepath)) {
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit();
    } else {
        $error = "❌ Fichier introuvable.";
    }
}

// ============================================================
// 4. LISTER LES SAUVEGARDES
// ============================================================
$backupDir = __DIR__ . '/../../backups/';
$backups = [];

if (is_dir($backupDir)) {
    $files = scandir($backupDir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
            $backups[] = [
                'name' => $file,
                'size' => filesize($backupDir . $file),
                'date' => date('d/m/Y H:i:s', filemtime($backupDir . $file))
            ];
        }
    }
    // Trier par date décroissante
    usort($backups, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
}

$pageTitle = "Sauvegarde de la base de données";
include __DIR__ . '/../../includes/header.php';
?>

<style>
    .backup-card {
        border-radius: 12px;
        border: none;
        box-shadow: 0 4px 15px rgba(0,0,0,0.06);
    }
    .backup-card .card-header {
        background: white;
        border-bottom: 2px solid #1b5e20;
        border-radius: 12px 12px 0 0;
        font-weight: 600;
        padding: 15px 20px;
    }
    .backup-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 15px;
        border-bottom: 1px solid #f0f0f0;
    }
    .backup-item:last-child {
        border-bottom: none;
    }
    .backup-item .file-name {
        font-weight: 500;
    }
    .backup-item .file-size {
        color: #666;
        font-size: 0.85rem;
    }
    .backup-item .file-date {
        color: #888;
        font-size: 0.8rem;
    }
    .btn-action {
        padding: 4px 12px;
        font-size: 0.8rem;
        border-radius: 50px;
    }
    .btn-backup {
        background: linear-gradient(135deg, #1b5e20, #2e7d32);
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 50px;
        font-weight: 600;
        transition: all 0.3s;
    }
    .btn-backup:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(27, 94, 32, 0.3);
        color: white;
    }
</style>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2><i class="fas fa-database text-success"></i> Sauvegarde de la base de données</h2>
    </div>

    <!-- Messages -->
    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i> <?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle"></i> <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Bouton de sauvegarde -->
    <div class="card backup-card mb-4">
        <div class="card-body text-center">
            <h5 class="mb-3">Créer une nouvelle sauvegarde</h5>
            <p class="text-muted small">
                <i class="fas fa-info-circle"></i> 
                La sauvegarde contient toutes les tables de la base <strong>projet5_syscebnl</strong>
            </p>
            <a href="?action=create" class="btn btn-backup" onclick="return confirm('Créer une sauvegarde maintenant ?')">
                <i class="fas fa-save"></i> Créer la sauvegarde
            </a>
        </div>
    </div>

    <!-- Liste des sauvegardes -->
    <div class="card backup-card">
        <div class="card-header">
            <i class="fas fa-list me-2"></i>
            Sauvegardes existantes 
            <span class="badge bg-secondary ms-2"><?= count($backups) ?></span>
        </div>
        <div class="card-body p-0">
            <?php if (empty($backups)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-info-circle"></i> Aucune sauvegarde trouvée
                </div>
            <?php else: ?>
                <?php foreach ($backups as $backup): ?>
                    <div class="backup-item">
                        <div>
                            <div class="file-name">
                                <i class="fas fa-file-archive text-success me-2"></i>
                                <?= htmlspecialchars($backup['name']) ?>
                            </div>
                            <div class="file-date">
                                <i class="far fa-calendar-alt me-1"></i>
                                <?= $backup['date'] ?>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="file-size">
                                <?= number_format($backup['size'] / 1024, 2) ?> KB
                            </span>
                            <a href="?download=<?= urlencode($backup['name']) ?>" class="btn btn-success btn-action">
                                <i class="fas fa-download"></i>
                            </a>
                            <a href="?delete=<?= urlencode($backup['name']) ?>" class="btn btn-danger btn-action" 
                               onclick="return confirm('Supprimer cette sauvegarde ?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Informations -->
    <div class="card backup-card mt-4">
        <div class="card-body">
            <div class="row text-center">
                <div class="col-md-4">
                    <h5><?= count($backups) ?></h5>
                    <p class="text-muted small">Nombre de sauvegardes</p>
                </div>
                <div class="col-md-4">
                    <?php
                    $totalSize = array_sum(array_column($backups, 'size'));
                    ?>
                    <h5><?= number_format($totalSize / 1024, 2) ?> KB</h5>
                    <p class="text-muted small">Espace total utilisé</p>
                </div>
                <div class="col-md-4">
                    <h5><?= date('d/m/Y H:i') ?></h5>
                    <p class="text-muted small">Dernière mise à jour</p>
                </div>
            </div>
        </div>
    </div>

    <div class="text-center text-muted small mt-4">
        <i class="fas fa-shield-alt"></i> 
        Les sauvegardes sont stockées localement dans le dossier <strong>backups/</strong>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>