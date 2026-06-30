<?php
// ============================================================
// FICHIER : test_template.php (à la racine du projet)
// TEST : Vérifier que le template fonctionne
// À SUPPRIMER APRÈS LE TEST
// ============================================================

$pageTitle = "Test Template";

// Inclure le header
include 'includes/header.php';
?>

<div class="container py-4">
    <h1 class="mb-4">🧪 Test du template</h1>
    
    <!-- Message de succès -->
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle"></i>
        <strong>Succès !</strong> Le template fonctionne parfaitement.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    
    <!-- Cartes de test -->
    <div class="row mt-4">
        <div class="col-md-3">
            <div class="stat-card stat-primary">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="stat-label">Entités</div>
                        <div class="stat-number">2</div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-building"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card stat-success">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="stat-label">Projets actifs</div>
                        <div class="stat-number">3</div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-project-diagram"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card stat-info">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="stat-label">Total dons</div>
                        <div class="stat-number">5 478 000</div>
                        <div class="stat-unit">FCFA</div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-gift"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card stat-warning">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="stat-label">Total dépenses</div>
                        <div class="stat-number">1 150 000</div>
                        <div class="stat-unit">FCFA</div>
                    </div>
                    <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Tableau de test -->
    <div class="card mt-4">
        <div class="card-header">
            <i class="fas fa-users"></i> Liste des utilisateurs (test)
        </div>
        <div class="card-body table-container">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Email</th>
                            <th>Rôle</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>1</td>
                            <td>Admin</td>
                            <td>System</td>
                            <td>admin@projet5.com</td>
                            <td><span class="badge bg-danger">admin</span></td>
                            <td><span class="badge bg-success">Actif</span></td>
                        </tr>
                        <tr>
                            <td>2</td>
                            <td>Comptable</td>
                            <td>Ousmane</td>
                            <td>comptable@projet5.com</td>
                            <td><span class="badge bg-warning">comptable</span></td>
                            <td><span class="badge bg-success">Actif</span></td>
                        </tr>
                        <tr>
                            <td>3</td>
                            <td>Diallo</td>
                            <td>Aminata</td>
                            <td>aminata.diallo@ong.org</td>
                            <td><span class="badge bg-info">responsable_ong</span></td>
                            <td><span class="badge bg-success">Actif</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Boutons de test -->
    <div class="mt-4">
        <button class="btn btn-primary"><i class="fas fa-save"></i> Enregistrer</button>
        <button class="btn btn-success"><i class="fas fa-check"></i> Valider</button>
        <button class="btn btn-warning"><i class="fas fa-edit"></i> Modifier</button>
        <button class="btn btn-danger delete-confirm"><i class="fas fa-trash"></i> Supprimer</button>
        <button class="btn btn-secondary"><i class="fas fa-times"></i> Annuler</button>
    </div>
    
    <p class="text-muted mt-4">
        <i class="fas fa-info-circle"></i>
        Si vous voyez cette page avec le menu, les couleurs et les cartes, le template fonctionne !
    </p>
</div>

<?php
// Inclure le footer
include 'includes/footer.php';
?>