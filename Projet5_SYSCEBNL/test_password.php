<?php
$pdo = new PDO('mysql:host=localhost;dbname=projet5_syscebnl;charset=utf8', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$email = 'admin@projet5.com';
$password = 'password123';

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

echo "<h1>Test de connexion</h1>";

if ($user) {
    echo "<p>✅ Utilisateur trouvé : " . $user['email'] . "</p>";
    echo "<p>Hash stocké : " . $user['password'] . "</p>";
    
    if (password_verify($password, $user['password'])) {
        echo "<p style='color:green; font-weight:bold;font-size:24px;'>✅ LE MOT DE PASSE EST CORRECT !</p>";
        echo "<p><a href='login.php' style='font-size:18px;'>Cliquez ici pour vous connecter</a></p>";
    } else {
        echo "<p style='color:red; font-weight:bold;'>❌ Le mot de passe est INCORRECT</p>";
    }
} else {
    echo "<p style='color:red;'>❌ Utilisateur non trouvé</p>";
}
?>