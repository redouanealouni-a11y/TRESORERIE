// =============================================================================
// FICHIER JAVASCRIPT POUR L'ONGLET TYPES - VERSION FINALE
// Intégrer ce code dans js/purchases/purchases-data.js
// =============================================================================

/**
 * Charge et affiche les types d'achats depuis l'API master_data
 */
async function loadAchatsTypes() {
    const typesContainer = document.getElementById('types-list') || 
                          document.getElementById('types-container') || 
                          document.getElementById('achats-types-content');
    
    if (!typesContainer) {
        console.error('❌ Conteneur des types non trouvé');
        return;
    }

    console.log('🔄 Chargement des types...');

    // Afficher le spinner de chargement
    typesContainer.innerHTML = `
        <div class="flex justify-center items-center py-12">
            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
            <span class="ml-3 text-gray-600">Chargement des types...</span>
        </div>
    `;

    try {
        // Appel à l'API
        const response = await fetch('./api/master_data.php', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        });

        if (!response.ok) {
            throw new Error(`Erreur HTTP ${response.status}: ${response.statusText}`);
        }

        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.error || 'Erreur de l\'API');
        }

        const types = data.data || [];
        console.log(`✅ ${types.length} types chargés`);

        if (types.length === 0) {
            // Afficher le message "aucun type"
            typesContainer.innerHTML = `
                <div class="text-center py-12 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
                    <i class="fas fa-layer-group text-4xl text-gray-400 mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Aucun type configuré</h3>
                    <p class="text-gray-500">Ajoutez des types dans master_data avec idtype = 1</p>
                </div>
            `;
            return;
        }

        // Générer les cartes des types
        const typesHTML = types.map(type => generateTypeCard(type)).join('');
        typesContainer.innerHTML = `
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                ${typesHTML}
            </div>
        `;

    } catch (error) {
        console.error('❌ Erreur lors du chargement des types:', error);
        
        // Afficher l'erreur
        typesContainer.innerHTML = `
            <div class="text-center py-12 bg-red-50 rounded-lg border-2 border-dashed border-red-300">
                <i class="fas fa-exclamation-triangle text-4xl text-red-400 mb-4"></i>
                <h3 class="text-lg font-medium text-red-800 mb-2">Erreur de chargement</h3>
                <p class="text-red-600 mb-4">${error.message || 'Impossible de charger les types'}</p>
                <button 
                    onclick="loadAchatsTypes()" 
                    class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition-colors"
                >
                    <i class="fas fa-redo mr-2"></i>Réessayer
                </button>
            </div>
        `;
    }
}

/**
 * Génère le HTML pour une carte de type
 */
function generateTypeCard(type) {
    // Formatage du solde en euros
    const soldeFormatte = new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'EUR',
        minimumFractionDigits: 2
    }).format(type.solde || 0);

    // Icône par défaut si aucune n'est spécifiée
    const icone = type.iconeii || type.icone || 'fas fa-tag';
    
    // Couleur par défaut si aucune n'est spécifiée
    const couleur = type.couleur || '#3B82F6';

    return `
        <div class="type-card bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden hover:shadow-xl transition-all duration-300 hover:-translate-y-1 cursor-pointer" 
             onclick="viewTypeDetails('${type.id}')"
             style="border-left: 4px solid ${couleur}">
            
            <!-- En-tête avec icône et couleur -->
            <div class="p-6 pb-4" style="background: linear-gradient(135deg, ${couleur}15, ${couleur}05);">
                <div class="flex items-start justify-between">
                    <div class="flex items-center space-x-4">
                        <div class="p-3 rounded-xl shadow-md" style="background-color: ${couleur}; color: white;">
                            <i class="${icone} text-xl"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-lg font-bold text-gray-900">${escapeHtml(type.nom || '')}</h3>
                            <p class="text-sm text-gray-500 font-medium">${escapeHtml(type.code || '')}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-lg font-bold text-gray-900">${soldeFormatte}</div>
                        <div class="text-xs text-gray-500">Solde</div>
                    </div>
                </div>
            </div>
            
            <!-- Contenu -->
            <div class="p-6 pt-0">
                <p class="text-gray-600 text-sm mb-4 line-clamp-2 leading-relaxed">
                    ${escapeHtml(type.description || '')}
                </p>
                
                <!-- Footer avec statut -->
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold" 
                          style="background-color: ${couleur}20; color: ${couleur};">
                        <i class="fas fa-layer-group mr-1"></i>
                        Type ${type.idtype || 1}
                    </span>
                    <div class="flex space-x-2">
                        <span class="inline-flex items-center px-2 py-1 bg-green-100 text-green-800 text-xs font-medium rounded-full">
                            <i class="fas fa-check mr-1"></i>Actif
                        </span>
                    </div>
                </div>
            </div>
        </div>
    `;
}

/**
 * Affiche les détails d'un type (modal ou navigation)
 */
function viewTypeDetails(typeId) {
    console.log('👁️ Affichage des détails du type:', typeId);
    
    // TODO: Implémenter la navigation vers les détails
    // Pour l'instant, on affiche un modal simple ou une alert
    alert(`Détails du type ${typeId}\n\nFonctionnalité à implémenter:\n- Navigation vers la page de détails\n- Affichage des transactions associées\n- Édition des informations`);
}

/**
 * Échapper le HTML pour éviter les injections XSS
 */
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
}

// =============================================================================
// FIN DU FICHIER JAVASCRIPT
// =============================================================================