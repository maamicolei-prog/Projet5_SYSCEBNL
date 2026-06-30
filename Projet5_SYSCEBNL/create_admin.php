<?php
$pdo = new PDO('mysql:host=localhost;dbname=projet5_syscebnl;charset=utf8', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Supprimer l'ancien admin
$pdo->exec("DELETE FROM users WHERE email = 'admin@projet5.com'");

// Générer un nouveau hash
$password = 'password123';
$hash = password_hash($password, PASSWORD_DEFAULT);

// Insérer l'utilisateur avec le nouveau hash
$stmt = $pdo->prepare("INSERT INTO users (nom, prenom, email, password, role) VALUES (?, ?, ?, ?, ?)");
$result = $stmt->execute(['Admin', 'System', 'admin@projet5.com', $hash, 'admin']);

echo "<h1>✅ Nouvel administrateur créé !</h1>";
echo "<p><strong>Email :</strong> admin@projet5.com</p>";
echo "<p><strong>Mot de passe :</strong> password123</p>";
echo "<p><strong>Hash généré :</strong></p>";
echo "<code style='background:#f0f0f0; padding:15px; display:block; font-size:16px;'>" . $hash . "</code>";
echo "<hr>";
echo "<p><a href='login.php'>Aller à la page de connexion</a></p>";
?>