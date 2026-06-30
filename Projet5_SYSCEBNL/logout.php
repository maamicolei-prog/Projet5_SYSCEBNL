<?php
session_start();
require_once 'database.php';

// ============================================================
// AUDIT : Déconnexion
// ============================================================
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO audit_logs (id_user, action, table_name, record_id, ip_address) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], 'LOGOUT', 'users', $_SESSION['user_id'], $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0']);
    } catch (PDOException $e) {
        // Ignorer les erreurs
    }
}

session_destroy();
header('Location: index.php');
exit();
?>