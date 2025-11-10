/**
 * =====================================================
 * 🏷️ INTÉGRATION ONGLET TYPES - CODE COMPLET
 * =====================================================
 * 
 * Ce code peut être intégré directement dans votre application
 * de gestion de trésorerie pour ajouter l'onglet "Types"
 * 
 * INSTRUCTIONS D'INTÉGRATION :
 * 1. Copier les fonctions JavaScript dans votre main.js
 * 2. Ajouter l'HTML de l'onglet dans index.php
 * 3. Créer l'API endpoint master_data.php
 * 4. Adapter les styles CSS existants
 */

// =====================================================
// 1. HTML À AJOUTER dans index.php (section Achats)
// =====================================================

/*
<!-- Après l'onglet Catégories, ajouter : -->
<button class="section-tab achats-tab" onclick="showAchatsTab('types')">
    <i class="fas fa-layer-group mr-2"></i>Types
</button>

<!-- Après le contenu des catégories, ajouter : -->
<div id="achats-types-content" class="tab-content">
    <!-- Header -->
    <div class="flex justify-between items-center mb-6">
        <h3 class="text-xl font-semibold">Gestion des Types d'Achats</h3>
        <div class="flex space-x-3">
            <button onclick="loadAchatsTypes()" class="px-4 py-2 text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                <i class="fas fa-sync-alt mr-2"></i>Actualiser
            </button>
        </div>
    </div>

    <!-- Liste des types -->
    <div id="types-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <div class="col-span-full text-center py-8 text-gray-500">
            <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
            <p>Chargement des types...</p>
        </div>
    </div>

    <!-- Message si aucun type -->
    <div id="no-types-message" class="hidden text-center py-12 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
        <i class="fas fa-layer-group text-4xl text-gray-400 mb-4"></i>
        <h3 class="text-lg font-medium text-gray-900 mb-2">Aucun type</h3>
        <p class="text-gray-500">Aucun type d'achat n'a été configuré</p>
    </div>
</div>
*/

// =====================================================
// 2. JAVASCRIPT À AJOUTER dans vos fichiers JS
// =====================================================

/**
 * Charge les types d'achats depuis master_data (idtype = 1)
 */
async function loadAchatsTypes() {
    console.log('🏷️ Chargement des types d\'achats...');
    
    try {
        const typesList = document.getElementById('types-list');
        if (!typesList) {
            console.error('❌ Élément types-list non trouvé');
            return;
        }
        
        // Afficher le spinner
        typesList.innerHTML = `
            <div class="col-span-full text-center py-8 text-gray-500">
                <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                <p>Chargement des types...</p>
            </div>
        `;
        
        // Appel API (adapter selon votre configuration)
        const response = await fetch('/api/master_data.php', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
            }
        });
        
        if (!response.ok) {
            throw new Error(`Erreur HTTP: ${response.status}`);
        }
        
        const result = await response.json();
        
        if (!result.success) {
            throw new Error(result.error || 'Erreur API');
        }
        
        const types = result.data || [];
        
        if (types.length === 0) {
            // Afficher le message "aucun type"
            document.getElementById('no-types-message').classList.remove('hidden');
            typesList.innerHTML = '';
            return;
        }
        
        // Masquer le message "aucun type"
        document.getElementById('no-types-message').classList.add('hidden');
        
        // Générer le HTML pour chaque type
        const typesHtml = types.map(type => generateTypeCard(type)).join('');
        typesList.innerHTML = typesHtml;
        
        console.log('✅ Affichage des types mis à jour');
        
    } catch (error) {
        console.error('❌ Erreur lors du chargement des types:', error);
        
        const typesList = document.getElementById('types-list');
        if (typesList) {
            typesList.innerHTML = `
                <div class="col-span-full text-center py-8 text-red-500">
                    <i class="fas fa-exclamation-triangle text-2xl mb-2"></i>
                    <p>Erreur de connexion</p>
                    <p class="text-sm text-gray-500 mt-1">${error.message}</p>
                </div>
            `;
        }
    }
}

/**
 * Génère le HTML pour une carte de type
 */
function generateTypeCard(type) {
    const solde = parseFloat(type.solde || 0);
    const soldeFormatted = solde.toLocaleString('fr-FR', {
        style: 'currency',
        currency: 'EUR',
        minimumFractionDigits: 2
    });
    
    const icone = type.iconeii || type.icone || 'fas fa-layer-group';
    const couleur = type.couleur || '#3B82F6';
    const description = type.description || 'Aucune description';
    const code = type.code || '';
    
    return `
        <div class="bg-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 border border-gray-100 overflow-hidden group">
            <!-- En-tête avec icône et code -->
            <div class="p-6 pb-4" style="background: linear-gradient(135deg, ${couleur}20, ${couleur}10);">
                <div class="flex items-start justify-between">
                    <div class="flex items-center space-x-4">
                        <div class="p-3 rounded-xl" style="background-color: ${couleur}; color: white;">
                            <i class="${icone} text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 group-hover:text-gray-700">
                                ${sanitizeHTML(type.nom)}
                            </h3>
                            ${code ? `<p class="text-sm text-gray-500">Code: ${sanitizeHTML(code)}</p>` : ''}
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="text-2xl font-bold" style="color: ${couleur};">
                            ${soldeFormatted}
                        </div>
                        <div class="text-xs text-gray-500">Solde</div>
                    </div>
                </div>
            </div>
            
            <!-- Contenu de la carte -->
            <div class="p-6 pt-4">
                <p class="text-gray-600 text-sm mb-4 line-clamp-2">
                    ${sanitizeHTML(description)}
                </p>
                
                <!-- Actions -->
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium" 
                              style="background-color: ${couleur}20; color: ${couleur};">
                            Type ${type.idtype}
                        </span>
                    </div>
                    <div class="flex space-x-2">
                        <button onclick="viewTypeDetails('${type.id}')" 
                                class="text-gray-400 hover:text-gray-600 transition-colors"
                                title="Voir les détails">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button onclick="editType('${type.id}')" 
                                class="text-blue-400 hover:text-blue-600 transition-colors"
                                title="Modifier">
                            <i class="fas fa-edit"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
}

/**
 * Fonctions d'actions sur les types
 */
function viewTypeDetails(typeId) {
    console.log('👁️ Détails type:', typeId);
    // TODO: Implémenter selon vos besoins
    showNotification('Fonctionnalité de détails en cours de développement', 'info');
}

function editType(typeId) {
    console.log('✏️ Modification type:', typeId);
    // TODO: Implémenter selon vos besoins
    showNotification('Fonctionnalité de modification en cours de développement', 'info');
}

// =====================================================
// 3. CSS OPTIONNEL pour améliorer l'affichage
// =====================================================

/*
// Ajouter ces styles à votre CSS existant
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.type-card {
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.type-card:hover {
    transform: translateY(-2px);
}

.type-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--card-color), transparent);
}
*/

// =====================================================
// 4. API ENDPOINT À CRÉER (master_data.php)
// =====================================================

/*
<?php
// Fichier: /api/master_data.php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

try {
    // Connexion à PostgreSQL (adapter selon votre config)
    $pdo = new PDO("pgsql:host=localhost;dbname=votre_db", "user", "password");
    
    // Récupérer les types (idtype = 1)
    $stmt = $pdo->prepare("
        SELECT id, idtype, code, nom, description, iconeii, couleur, solde
        FROM master_data 
        WHERE idtype = 1 AND (actif IS NULL OR actif = true)
        ORDER BY ordre_affichage ASC, nom ASC
    ");
    
    $stmt->execute();
    $types = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $types,
        'total' => count($types)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
*/

// =====================================================
// 5. ÉTAPES D'INTÉGRATION
// =====================================================

/*
1. BASE DE DONNÉES:
   - Vérifier que la table master_data existe
   - Créer des données de test avec idtype = 1
   - Adapter la requête SQL selon votre schéma

2. API:
   - Créer le fichier /api/master_data.php
   - Configurer la connexion à la base de données
   - Tester l'endpoint

3. FRONTEND:
   - Ajouter l'HTML de l'onglet dans index.php
   - Intégrer les fonctions JavaScript
   - Tester l'affichage

4. STYLES:
   - Adapter les styles à votre thème existant
   - Vérifier la responsivité

5. FONCTIONNALITÉS:
   - Implémenter viewTypeDetails() et editType()
   - Ajouter des filtres si nécessaire
   - Optimiser selon vos besoins
*/

console.log('✅ Code d\'intégration Types chargé et prêt à utiliser');