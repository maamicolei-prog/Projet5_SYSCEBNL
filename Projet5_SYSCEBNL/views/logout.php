<?php
// ============================================================
// FICHIER : views/logout.php
// PROJET 5 : SYSCEBNL - Gestion comptable pour associations et ONG
// ============================================================

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Détruire toutes les variables de session
$_SESSION = array();

// Détruire le cookie de session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Détruire la session
session_destroy();

// Rediriger vers la page d'accueil avec un message de succès
header('Location: ../index.php?deconnexion=1');
exit();
?>