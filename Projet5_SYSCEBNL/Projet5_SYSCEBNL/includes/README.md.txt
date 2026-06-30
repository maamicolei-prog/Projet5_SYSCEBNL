# Projet 5 - SYSCEBNL Gestion ONG/Associations

## 📌 Description
Plateforme web de gestion comptable pour associations, ONG et fondations.

## 🛠️ Technologies utilisées
- XAMPP (Apache + MySQL + PHP 8+)
- PHP 8+ avec PDO
- HTML5, CSS3, JavaScript, Bootstrap 5
- MySQL, Chart.js, TCPDF

## ⚙️ Installation
1. Copier le projet dans : `C:\xampp\htdocs\Projet5_SYSCEBNL\`
2. Démarrer XAMPP (Apache + MySQL)
3. Créer la base `projet5_syscebnl` dans phpMyAdmin
4. Importer le fichier `sql/projet5.sql`
5. Ouvrir : `http://localhost/Projet5_SYSCEBNL/`

## 🔐 Comptes de démonstration
| Rôle | Email | Mot de passe |
|------|-------|--------------|
| Administrateur | admin@projet5.com | password123 |
| Comptable | comptable@projet5.com | password123 |
| Responsable ONG | aminata.diallo@ong.org | password123 |

## 📋 Fonctionnalités
- Gestion des entités, donateurs, bailleurs, projets, dons, dépenses
- Registre des donateurs (PDF)
- Bilan, Compte de résultat, Tableau des flux
- Dashboard avec graphiques
- Journal d'audit
- Sauvegarde de la base de données

## 👥 Rôles
- Administrateur : accès total
- Comptable : gestion comptable
- Responsable ONG : consultation

## 🔒 Sécurité
- Mots de passe hachés
- Requêtes préparées (PDO)
- Protection XSS

## 🎓 Auteur
Projet DESCAF 1 - Année 2025-2026