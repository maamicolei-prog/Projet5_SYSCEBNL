<?php
// ============================================================
// FICHIER : database.php (À LA RACINE)
// PROJET 5 : SYSCEBNL - Gestion comptable pour associations et ONG
// ============================================================

// ============================================================
// 1. CONFIGURATION DE LA BASE DE DONNÉES
// ============================================================

$host = 'localhost';
$dbname = 'projet5_syscebnl';
$username = 'root';
$password = '';

// ============================================================
// 2. CONNEXION PDO
// ============================================================

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch(PDOException $e) {
    die("❌ Erreur de connexion à la base de données : " . $e->getMessage());
}

// ============================================================
// 3. FONCTIONS UTILITAIRES
// ============================================================

/**
 * Protège contre les attaques XSS (Cross-Site Scripting)
 * Utilisez cette fonction pour afficher toutes les données venant de la base
 * 
 * @param string $string La chaîne à sécuriser
 * @return string La chaîne sécurisée
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Récupère l'adresse IP du client
 * Utile pour le journal d'audit
 * 
 * @return string L'adresse IP du client
 */
function getClientIP() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Vérifie si l'utilisateur est connecté
 * 
 * @return bool True si connecté, false sinon
 */
function estConnecte() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Vérifie si l'utilisateur a un rôle spécifique
 * 
 * @param string|array $roles Rôle ou liste de rôles autorisés
 * @return bool True si l'utilisateur a le rôle, false sinon
 */
function aLeRole($roles) {
    if (!estConnecte()) {
        return false;
    }
    if (is_array($roles)) {
        return in_array($_SESSION['role'], $roles);
    }
    return $_SESSION['role'] === $roles;
}

/**
 * Redirige vers la page de connexion si l'utilisateur n'est pas connecté
 */
function exigerConnexion() {
    if (!estConnecte()) {
        header('Location: login.php');
        exit();
    }
}

/**
 * Redirige si l'utilisateur n'a pas le rôle requis
 * 
 * @param string|array $roles Rôle ou liste de rôles autorisés
 */
function exigerRole($roles) {
    exigerConnexion();
    if (!aLeRole($roles)) {
        header('Location: dashboard.php?error=acces_refuse');
        exit();
    }
}

// ============================================================
// 4. FONCTION D'AUDIT (JOURNAL DES ACTIONS)
// ============================================================

/**
 * Enregistre une action dans le journal d'audit
 * 
 * @param PDO $pdo La connexion à la base
 * @param int $userId ID de l'utilisateur qui fait l'action
 * @param string $action Type d'action (LOGIN, CREATE, UPDATE, DELETE, VALIDATE, etc.)
 * @param string $table Nom de la table concernée
 * @param int $recordId ID de l'enregistrement concerné
 * @param array|null $oldValues Anciennes valeurs (pour UPDATE)
 * @param array|null $newValues Nouvelles valeurs (pour UPDATE)
 */
function logAction($pdo, $userId, $action, $table, $recordId, $oldValues = null, $newValues = null) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (
                id_user, 
                action, 
                table_name, 
                record_id, 
                anciennes_valeurs, 
                nouvelles_valeurs, 
                ip_address, 
                user_agent
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $userId,
            $action,
            $table,
            $recordId,
            $oldValues ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
            $newValues ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
            getClientIP(),
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    } catch (PDOException $e) {
        // On ne bloque pas l'application si l'audit échoue
        // On logue l'erreur dans le fichier d'erreurs PHP
        error_log("Erreur d'audit : " . $e->getMessage());
    }
}

// ============================================================
// 5. FONCTION DE GÉNÉRATION DE NUMÉRO DE DON
// ============================================================

/**
 * Génère automatiquement un numéro de don unique
 * Format : DON-2025-001, DON-2025-002, ...
 * 
 * @param PDO $pdo La connexion à la base
 * @param int $id_entite ID de l'entité concernée
 * @return string Le numéro de don généré
 */
function genererNumeroDon($pdo, $id_entite) {
    $annee = date('Y');
    
    // Compter le nombre de dons pour cette entité cette année
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM dons 
        WHERE id_entite = ? AND YEAR(created_at) = ?
    ");
    $stmt->execute([$id_entite, $annee]);
    $count = $stmt->fetch()['total'] + 1;
    
    // Générer le numéro : DON-2025-001
    return 'DON-' . $annee . '-' . str_pad($count, 3, '0', STR_PAD_LEFT);
}

// ============================================================
// 6. FIN DU FICHIER
// ============================================================
?>