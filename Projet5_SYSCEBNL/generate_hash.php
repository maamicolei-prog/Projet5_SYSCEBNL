<?php
// Mot de passe que vous voulez utiliser
$password = 'password123';

// Générer le hash
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h1>🔐 Génération de mot de passe</h1>";
echo "<p><strong>Mot de passe :</strong> " . $password . "</p>";
echo "<p><strong>Hash à copier :</strong></p>";
echo "<code style='background:#f0f0f0; padding:15px; display:block; font-size:16px; border:2px dashed #1b5e20;'>" . $hash . "</code>";
echo "<hr>";
echo "<p>📋 Copiez ce hash et collez-le dans phpMyAdmin</p>";
?>V