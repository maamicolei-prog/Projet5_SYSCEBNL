-- ============================================================
-- BASE DE DONNÉES : projet5_syscebnl
-- PROJET 5 : Gestion comptable pour associations et ONG (SYSCEBNL)
-- ============================================================

-- ============================================================
-- 1. TABLE DES UTILISATEURS
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'comptable', 'responsable_ong') DEFAULT 'responsable_ong',
    telephone VARCHAR(20),
    derniere_connexion DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
);

-- ============================================================
-- 2. TABLE DES ENTITÉS
-- ============================================================
CREATE TABLE IF NOT EXISTS entites (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(200) NOT NULL,
    sigle VARCHAR(50),
    type ENUM('association', 'ong', 'fondation', 'autre') DEFAULT 'association',
    regime_comptable ENUM('SMT', 'SN') DEFAULT 'SMT',
    ninea VARCHAR(20) UNIQUE,
    rccm VARCHAR(50),
    siege_social TEXT,
    telephone VARCHAR(20),
    email VARCHAR(150),
    site_web VARCHAR(100),
    annee_creation YEAR,
    date_agrement DATE,
    responsable_nom VARCHAR(100),
    responsable_titre VARCHAR(100),
    logo VARCHAR(255),
    actif BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_type (type),
    INDEX idx_regime (regime_comptable),
    INDEX idx_actif (actif)
);

-- ============================================================
-- 3. TABLE DES DONATEURS
-- ============================================================
CREATE TABLE IF NOT EXISTS donateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_entite INT NOT NULL,
    nom VARCHAR(200) NOT NULL,
    type ENUM('personne_physique', 'personne_morale', 'anonyme') DEFAULT 'personne_physique',
    adresse TEXT,
    telephone VARCHAR(20),
    email VARCHAR(150),
    pays VARCHAR(50),
    ville VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_entite) REFERENCES entites(id) ON DELETE CASCADE,
    INDEX idx_entite (id_entite),
    INDEX idx_type (type)
);

-- ============================================================
-- 4. TABLE DES BAILLEURS
-- ============================================================
CREATE TABLE IF NOT EXISTS bailleurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_entite INT NOT NULL,
    nom VARCHAR(200) NOT NULL,
    sigle VARCHAR(50),
    type ENUM('public', 'prive', 'international', 'local') DEFAULT 'international',
    adresse TEXT,
    telephone VARCHAR(20),
    email VARCHAR(150),
    contact_nom VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_entite) REFERENCES entites(id) ON DELETE CASCADE,
    INDEX idx_entite (id_entite),
    INDEX idx_type (type)
);

-- ============================================================
-- 5. TABLE DES PROJETS
-- ============================================================
CREATE TABLE IF NOT EXISTS projets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_entite INT NOT NULL,
    id_bailleur INT NULL,
    nom VARCHAR(200) NOT NULL,
    code VARCHAR(50) UNIQUE,
    description TEXT,
    objectif TEXT,
    budget_total DECIMAL(15,2) NOT NULL CHECK (budget_total >= 0),
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    statut ENUM('preparation', 'en_cours', 'termine', 'suspendu') DEFAULT 'preparation',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_entite) REFERENCES entites(id) ON DELETE CASCADE,
    FOREIGN KEY (id_bailleur) REFERENCES bailleurs(id) ON DELETE SET NULL,
    INDEX idx_entite (id_entite),
    INDEX idx_bailleur (id_bailleur),
    INDEX idx_statut (statut),
    INDEX idx_dates (date_debut, date_fin)
);

-- ============================================================
-- 6. TABLE DES DONS
-- ============================================================
CREATE TABLE IF NOT EXISTS dons (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_entite INT NOT NULL,
    id_donateur INT NOT NULL,
    id_projet INT NULL,
    numero_don VARCHAR(20) UNIQUE NOT NULL,
    date_don DATE NOT NULL,
    montant DECIMAL(15,2) NOT NULL CHECK (montant > 0),
    nature ENUM('especes', 'cheque', 'virement', 'mobile_money', 'nature', 'autre') DEFAULT 'especes',
    devise ENUM('FCFA', 'EUR', 'USD', 'autre') DEFAULT 'FCFA',
    taux_change DECIMAL(10,4) DEFAULT 1,
    montant_fcfa DECIMAL(15,2) NOT NULL,
    affectation VARCHAR(50),
    description TEXT,
    justificatif VARCHAR(255),
    recu_emis BOOLEAN DEFAULT FALSE,
    date_recu DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_entite) REFERENCES entites(id) ON DELETE CASCADE,
    FOREIGN KEY (id_donateur) REFERENCES donateurs(id),
    FOREIGN KEY (id_projet) REFERENCES projets(id) ON DELETE SET NULL,
    INDEX idx_entite (id_entite),
    INDEX idx_donateur (id_donateur),
    INDEX idx_projet (id_projet),
    INDEX idx_date (date_don),
    INDEX idx_numero (numero_don)
);

-- ============================================================
-- 7. TABLE DES DÉPENSES
-- ============================================================
CREATE TABLE IF NOT EXISTS depenses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_entite INT NOT NULL,
    id_projet INT NOT NULL,
    id_don INT NULL,
    numero_piece VARCHAR(50) NOT NULL,
    date_depense DATE NOT NULL,
    description TEXT NOT NULL,
    montant DECIMAL(15,2) NOT NULL CHECK (montant > 0),
    compte_comptable VARCHAR(20) NOT NULL,
    imputation VARCHAR(50),
    justificatif VARCHAR(255),
    statut ENUM('brouillon', 'soumis', 'valide', 'rejete') DEFAULT 'brouillon',
    valide_par INT NULL,
    date_validation DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_entite) REFERENCES entites(id) ON DELETE CASCADE,
    FOREIGN KEY (id_projet) REFERENCES projets(id) ON DELETE CASCADE,
    FOREIGN KEY (id_don) REFERENCES dons(id) ON DELETE SET NULL,
    FOREIGN KEY (valide_par) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_entite (id_entite),
    INDEX idx_projet (id_projet),
    INDEX idx_don (id_don),
    INDEX idx_date (date_depense),
    INDEX idx_compte (compte_comptable),
    INDEX idx_statut (statut)
);

-- ============================================================
-- 8. TABLE DES FONDS AFFECTÉS
-- ============================================================
CREATE TABLE IF NOT EXISTS fonds_affectes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_projet INT NOT NULL,
    id_bailleur INT NOT NULL,
    montant_engage DECIMAL(15,2) NOT NULL DEFAULT 0,
    montant_utilise DECIMAL(15,2) NOT NULL DEFAULT 0,
    montant_restant DECIMAL(15,2) NOT NULL DEFAULT 0,
    date_engagement DATE,
    date_echeance DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_projet) REFERENCES projets(id) ON DELETE CASCADE,
    FOREIGN KEY (id_bailleur) REFERENCES bailleurs(id) ON DELETE CASCADE,
    INDEX idx_projet (id_projet),
    INDEX idx_bailleur (id_bailleur),
    UNIQUE KEY unique_affectation (id_projet, id_bailleur)
);

-- ============================================================
-- 9. TABLE DU JOURNAL D'AUDIT
-- ============================================================
CREATE TABLE IF NOT EXISTS audit_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_user INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50) NOT NULL,
    record_id INT NULL,
    anciennes_valeurs JSON NULL,
    nouvelles_valeurs JSON NULL,
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (id_user),
    INDEX idx_action (action),
    INDEX idx_table (table_name),
    INDEX idx_created (created_at)
);

-- ============================================================
-- DONNÉES DE DÉMONSTRATION
-- ============================================================

-- 1. Utilisateurs (mot de passe : 'password123' haché)
INSERT INTO users (nom, prenom, email, password, role) VALUES 
('Admin', 'System', 'admin@projet5.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Comptable', 'Ousmane', 'comptable@projet5.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'comptable'),
('Diallo', 'Aminata', 'aminata.diallo@ong.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'responsable_ong');

-- 2. Entités
INSERT INTO entites (nom, sigle, type, regime_comptable, ninea, rccm, siege_social, telephone, email, responsable_nom, annee_creation) VALUES 
('Action pour le Développement Durable', 'ADD', 'ong', 'SN', '123456789A', 'SN-DKR-2025-001', 'Dakar, Sénégal', '+221 77 123 45 67', 'contact@add.sn', 'M. Cheikh Diop', 2015),
('Association des Femmes Entrepreneur', 'AFE', 'association', 'SMT', '987654321B', 'SN-DKR-2025-002', 'Thiès, Sénégal', '+221 78 987 65 43', 'afe@femmes.sn', 'Mme Fatou Sarr', 2018);

-- 3. Donateurs
INSERT INTO donateurs (id_entite, nom, type, adresse, telephone, email, pays) VALUES 
(1, 'Dupont Marie', 'personne_physique', 'Paris, France', '+33 6 12 34 56 78', 'marie.dupont@email.fr', 'France'),
(1, 'Fondation Bill Gates', 'personne_morale', 'Seattle, USA', '+1 206 555 0100', 'info@gatesfoundation.org', 'USA'),
(2, 'Oumar Ndiaye', 'personne_physique', 'Dakar, Sénégal', '+221 77 111 22 33', 'oumar.ndiaye@email.sn', 'Sénégal');

-- 4. Bailleurs
INSERT INTO bailleurs (id_entite, nom, sigle, type, adresse, email, contact_nom) VALUES 
(1, 'Union Européenne', 'UE', 'international', 'Bruxelles, Belgique', 'delegation@eu.int', 'M. Jean Dupont'),
(1, 'Ambassade de France', 'AFD', 'public', 'Dakar, Sénégal', 'contact@afd.sn', 'Mme Sophie Martin'),
(2, 'USAID', 'USAID', 'international', 'Washington, USA', 'info@usaid.gov', 'M. John Smith');

-- 5. Projets
INSERT INTO projets (id_entite, id_bailleur, nom, code, description, budget_total, date_debut, date_fin, statut) VALUES 
(1, 1, 'Autonomisation des femmes rurales', 'PROJ-ADD-001', 'Projet visant à autonomiser les femmes rurales à travers des formations et des microcrédits', 15000000, '2025-01-01', '2025-12-31', 'en_cours'),
(1, 2, 'Appui à l\'agriculture durable', 'PROJ-ADD-002', 'Promotion des techniques agricoles durables', 25000000, '2025-03-01', '2026-02-28', 'en_cours'),
(2, NULL, 'Empowerment des femmes entrepreneures', 'PROJ-AFE-001', 'Appui à la création d\'entreprises par les femmes', 5000000, '2025-04-01', '2025-12-31', 'en_cours');

-- 6. Dons
INSERT INTO dons (id_entite, id_donateur, id_projet, numero_don, date_don, montant, nature, devise, montant_fcfa, affectation, recu_emis) VALUES 
(1, 1, 1, 'DON-2025-001', '2025-01-15', 500000, 'virement', 'EUR', 328000, 'affecte', TRUE),
(1, 2, 1, 'DON-2025-002', '2025-01-20', 5000000, 'virement', 'USD', 3000000, 'affecte', TRUE),
(1, 2, 2, 'DON-2025-003', '2025-02-10', 3000000, 'virement', 'USD', 1800000, 'affecte', TRUE),
(2, 3, 3, 'DON-2025-004', '2025-02-15', 250000, 'especes', 'FCFA', 250000, 'affecte', TRUE),
(1, 1, NULL, 'DON-2025-005', '2025-02-20', 100000, 'cheque', 'FCFA', 100000, 'libre', FALSE);

-- 7. Dépenses
INSERT INTO depenses (id_entite, id_projet, numero_piece, date_depense, description, montant, compte_comptable, imputation, statut) VALUES 
(1, 1, 'FAC-2025-001', '2025-01-25', 'Formation des femmes - Atelier Dakar', 200000, '612', 'projet', 'valide'),
(1, 1, 'FAC-2025-002', '2025-02-01', 'Achat de matériel agricole', 350000, '606', 'projet', 'valide'),
(1, 2, 'FAC-2025-003', '2025-02-15', 'Campagne de sensibilisation agriculture durable', 450000, '613', 'projet', 'valide'),
(2, 3, 'FAC-2025-004', '2025-03-01', 'Formation en entrepreneuriat', 150000, '612', 'projet', 'valide');

-- 8. Fonds affectés
INSERT INTO fonds_affectes (id_projet, id_bailleur, montant_engage, montant_utilise, montant_restant, date_engagement, date_echeance) VALUES 
(1, 1, 10000000, 550000, 9450000, '2025-01-01', '2025-12-31'),
(1, 2, 5000000, 0, 5000000, '2025-02-01', '2025-12-31'),
(2, 2, 1800000, 450000, 1350000, '2025-02-10', '2026-02-28');

-- 9. Logs d'audit
INSERT INTO audit_logs (id_user, action, table_name, record_id, ip_address) VALUES 
(1, 'LOGIN', 'users', 1, '127.0.0.1'),
(1, 'CREATE', 'entites', 1, '127.0.0.1'),
(1, 'CREATE', 'donateurs', 1, '127.0.0.1'),
(2, 'VALIDATE', 'depenses', 1, '127.0.0.1');