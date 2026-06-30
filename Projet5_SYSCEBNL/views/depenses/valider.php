<?php
session_start();
require_once __DIR__ . '/../../database.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'comptable'])) {
    header('Location: ../login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { header('Location: index.php'); exit(); }

try {
    $stmt = $pdo->prepare("UPDATE depenses SET statut = 'valide', valide_par = ?, date_validation = NOW() WHERE id = ?");
    $stmt->execute([$_SESSION['user_id'], $id]);
    header('Location: index.php?success=1');
} catch (PDOException $e) {
    header('Location: index.php?error=1');
}
exit();
?>