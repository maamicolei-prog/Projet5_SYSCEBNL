// ============================================================
// FICHIER : assets/js/script.js
// PROJET 5 : SYSCEBNL - Gestion comptable pour associations et ONG
// DESCRIPTION : Fonctions JavaScript personnalisées
// ============================================================

/**
 * Attendre que le DOM soit complètement chargé
 */
document.addEventListener('DOMContentLoaded', function() {
    
    // ============================================================
    // 1. GESTION DES ALERTES (auto-fermeture)
    // ============================================================
    const alerts = document.querySelectorAll('.alert:not(.alert-persistent)');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            // Ajouter la classe fade pour l'effet de disparition
            alert.classList.add('fade');
            // Supprimer l'alerte après 1 seconde
            setTimeout(function() {
                alert.remove();
            }, 1000);
        }, 5000); // 5 secondes avant disparition
    });
    
    // ============================================================
    // 2. CONFIRMATION DE SUPPRESSION
    // ============================================================
    const deleteButtons = document.querySelectorAll('.delete-confirm, .btn-delete');
    deleteButtons.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!confirm('⚠️ Êtes-vous sûr de vouloir supprimer cet élément ? Cette action est irréversible.')) {
                e.preventDefault();
                return false;
            }
            return true;
        });
    });
    
    // ============================================================
    // 3. VALIDATION DES FORMULAIRES
    // ============================================================
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
    
    // ============================================================
    // 4. CALCUL AUTOMATIQUE DU MONTANT EN FCFA (pour les dons)
    // ============================================================
    const montantInput = document.getElementById('montant');
    const deviseSelect = document.getElementById('devise');
    const montantFcfaInput = document.getElementById('montant_fcfa');
    
    if (montantInput && deviseSelect && montantFcfaInput) {
        const tauxChange = {
            'FCFA': 1,
            'EUR': 655.96,
            'USD': 600, // Taux approximatif
            'autre': 1
        };
        
        function calculerMontantFCFA() {
            const montant = parseFloat(montantInput.value) || 0;
            const devise = deviseSelect.value;
            const taux = tauxChange[devise] || 1;
            const montantFcfa = montant * taux;
            montantFcfaInput.value = montantFcfa.toFixed(0);
        }
        
        montantInput.addEventListener('input', calculerMontantFCFA);
        deviseSelect.addEventListener('change', calculerMontantFCFA);
    }
    
    // ============================================================
    // 5. FORMATAGE DES NOMBRES (pour l'affichage)
    // ============================================================
    function formatNumber(num) {
        return new Intl.NumberFormat('fr-FR').format(num);
    }
    
    function formatCurrency(num) {
        return formatNumber(num) + ' FCFA';
    }
    
    // Exposer les fonctions globalement
    window.formatNumber = formatNumber;
    window.formatCurrency = formatCurrency;
    
    // ============================================================
    // 6. TOOLTIP (Bootstrap)
    // ============================================================
    const tooltipTriggers = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    if (tooltipTriggers.length > 0 && typeof bootstrap !== 'undefined') {
        tooltipTriggers.forEach(function(el) {
            new bootstrap.Tooltip(el);
        });
    }
    
    // ============================================================
    // 7. RECHERCHE EN TEMPS RÉEL (optionnel)
    // ============================================================
    const searchInput = document.getElementById('searchInput');
    const searchTable = document.getElementById('searchTable');
    
    if (searchInput && searchTable) {
        searchInput.addEventListener('keyup', function() {
            const searchValue = this.value.toLowerCase();
            const rows = searchTable.querySelectorAll('tbody tr');
            
            rows.forEach(function(row) {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchValue) ? '' : 'none';
            });
        });
    }
    
    // ============================================================
    // 8. IMPRESSION DU REGISTRE DES DONATEURS
    // ============================================================
    const printBtn = document.getElementById('printRegistre');
    if (printBtn) {
        printBtn.addEventListener('click', function() {
            window.print();
        });
    }
    
    // ============================================================
    // 9. GESTION DU THÈME (clair/sombre) - optionnel
    // ============================================================
    // ... à ajouter si nécessaire
    
    console.log('✅ Script JS chargé avec succès !');
});