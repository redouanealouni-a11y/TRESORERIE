/**
 * FICHIER JAVASCRIPT POUR L'ONGLET CATÉGORIES - VERSION FINALE
 * Gestion complète des catégories (idtype = 3) dans l'onglet "Achat"
 * Fonctions identiques à l'onglet Types mais filtrées par idtype = 3
 */

// =============================================================================
// FONCTION DE CHARGEMENT DES CATÉGORIES
// =============================================================================

// ✅ FONCTION SIMPLIFIÉE - Les boutons sont déjà supprimés du HTML
function disableCategoryButtons() {
    console.log('✅ Boutons catégories supprimés temporairement du HTML pendant le développement');
    // Cette fonction est conservée pour la compatibilité mais ne fait plus rien
    // car les boutons ont été remplacés par des messages informatifs
}

async function loadAchatsCategories() {
    const categoriesContainer = document.getElementById('achats-categories-content');
    
    if (!categoriesContainer) {
        console.error('Container catégories introuvable');
        return;
    }
    
    // Afficher le loading
    categoriesContainer.innerHTML = `
        <div class="flex justify-center items-center py-12">
            <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-green-600"></div>
            <span class="ml-3 text-gray-600">Chargement des catégories...</span>
        </div>
    `;
    
    try {
        // 🔧 CORRECTION : Utiliser l'API simplifiée pour les catégories (idtype = 3)
        const response = await fetch('api/master_data_categories_simple_v2.php');
        console.log('📋 Réponse API catégories:', response);
        
        if (!response.ok) {
            throw new Error(`Erreur HTTP: ${response.status}`);
        }
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.message || 'Erreur lors du chargement des catégories');
        }
        
        const categories = data.data || [];
        
        if (categories.length === 0) {
            // Affichage vide
            categoriesContainer.innerHTML = `
                <div class="bg-amber-50 border border-amber-200 rounded-lg p-6 mb-6">
                    <div class="flex items-center justify-center">
                        <i class="fas fa-tags text-4xl text-amber-400 mb-4"></i>
                    </div>
                    <h3 class="text-lg font-medium text-amber-800 mb-2 text-center">Aucune catégorie configurée</h3>
                    <p class="text-amber-700 text-center mb-4">
                        🔧 Les fonctionnalités d'ajout seront bientôt disponibles.
                        <br>Les catégories (idtype = 3) sont en cours de développement.
                    </p>
                </div>
            `;
            
            // 🔧 DÉSACTIVER LES BOUTONS TEMPORAIREMENT
            disableCategoryButtons();
            return;
        }
        
        // 🔧 Message d'information pour l'utilisateur
        let infoMessage = `
            <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-600 mr-3"></i>
                    <div>
                        <h3 class="text-sm font-medium text-green-800">✅ Catégories fonctionnelles !</h3>
                        <p class="text-sm text-green-700 mt-1">
                            ✅ <strong>${categories.length} catégories</strong> chargées avec succès !<br>
                            🔧 Vous pouvez maintenant <strong>créer</strong>, <strong>modifier</strong> et <strong>supprimer</strong> des catégories.
                        </p>
                    </div>
                </div>
            </div>
        `;
        
        // Générer le HTML des cartes catégories
        let categoriesHtml = infoMessage + `
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        `;
        
        categories.forEach(category => {
            const couleur = category.couleur || '#10B981';
            const solde = parseFloat(category.solde || 0);
            const soldeFormatted = solde.toLocaleString('fr-FR', { 
                style: 'currency', 
                currency: 'EUR' 
            });
            
            categoriesHtml += `
                <div class="bg-white rounded-lg shadow-md border border-gray-200 hover:shadow-lg transition-shadow duration-200">
                    <div class="p-6">
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex items-center">
                                <div class="w-3 h-3 rounded-full mr-3" style="background-color: ${couleur}"></div>
                                <h4 class="text-lg font-semibold text-gray-900 truncate">${category.nom}</h4>
                            </div>
                            <div class="text-right">
                                <div class="text-xs text-gray-400 mb-2">
                                    <span class="inline-block px-2 py-1 bg-gray-100 rounded text-xs">
                                        ID: ${category.code}
                                    </span>
                                </div>
                                <!-- 🔥 NOUVEAUX BOUTONS -->
                                <div class="flex space-x-2">
                                    <button onclick="openEditCategoryModal('${category.id}', '${category.nom.replace(/'/g, "\\'")}', '${(category.description || '').replace(/'/g, "\\'")}', '${(category.code || '').replace(/'/g, "\\'")}')" 
                                            class="px-3 py-1 text-xs bg-blue-600 text-white rounded hover:bg-blue-700 transition-colors">
                                        <i class="fas fa-edit mr-1"></i>Modifier
                                    </button>
                                    <button onclick="deleteCategory('${category.id}', '${category.nom.replace(/'/g, "\\'")}')" 
                                            class="px-3 py-1 text-xs bg-red-600 text-white rounded hover:bg-red-700 transition-colors">
                                        <i class="fas fa-trash mr-1"></i>Supprimer
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        ${category.description ? `
                            <p class="text-gray-600 text-sm mb-4 line-clamp-2">${category.description}</p>
                        ` : ''}
                        
                        <div class="flex justify-between items-center pt-4 border-t border-gray-100">
                            <div class="text-sm text-gray-500">
                                <span class="font-medium">${category.code || 'N/A'}</span>
                            </div>
                            <div class="text-right">
                                <div class="text-sm text-gray-500">Solde</div>
                                <div class="text-lg font-bold text-green-600">${soldeFormatted}</div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        
        categoriesHtml += `</div>`;
        
        categoriesContainer.innerHTML = categoriesHtml;
        
        console.log(`✅ ${categories.length} catégories chargées avec succès`);
        
        // 🔧 DÉSACTIVER LES BOUTONS TEMPORAIREMENT (API EN DÉVELOPPEMENT)
        disableCategoryButtons();
        
    } catch (error) {
        console.error('Erreur lors du chargement des catégories:', error);
        categoriesContainer.innerHTML = `
            <div class="text-center py-12">
                <i class="fas fa-exclamation-triangle text-4xl text-red-400 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">Erreur de chargement</h3>
                <p class="text-gray-500 mb-4">${error.message}</p>
                <button onclick="loadAchatsCategories()" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                    <i class="fas fa-sync-alt mr-2"></i>Réessayer
                </button>
            </div>
        `;
    }
}

// =============================================================================
// FONCTIONS MODAL NOUVELLE CATÉGORIE
// =============================================================================

function openNouveauCategoryModal() {
    console.log('🚀 Ouverture du modal de création de catégorie');
    
    // Créer le modal s'il n'existe pas
    let modal = document.getElementById('nouveauCategoryModal');
    if (!modal) {
        modal = createNouveauCategoryModal();
        document.body.appendChild(modal);
    }
    
    // Réinitialiser le formulaire
    const form = document.getElementById('nouveauCategoryForm');
    if (form) form.reset();
    
    // Afficher le modal
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
    
    // Focus sur le premier champ
    setTimeout(() => {
        const nomInput = document.getElementById('nomCategory');
        if (nomInput) nomInput.focus();
    }, 100);
}

function closeNouveauCategoryModal() {
    const modal = document.getElementById('nouveauCategoryModal');
    if (modal) {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }
}

async function createNewCategory(event) {
    event.preventDefault();
    
    const nom = document.getElementById('nomCategory').value.trim();
    const description = document.getElementById('descriptionCategory').value.trim();
    const code = document.getElementById('codeCategory').value.trim();
    
    if (!nom) {
        showNouveauCategoryMessage('Le nom de la catégorie est requis', 'error');
        return;
    }
    
    const submitBtn = document.getElementById('submitCategoryBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Création...';
    submitBtn.disabled = true;
    
    try {
        const response = await fetch('api/master_data_categories_simple_v2.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                nom: nom,
                description: description,
                code: code
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showNouveauCategoryMessage(`✅ Catégorie "${nom}" créée avec succès !`, 'success');
            closeNouveauCategoryModal();
            
            // Actualise la liste des catégories
            if (typeof loadAchatsCategories === 'function') {
                setTimeout(() => {
                    loadAchatsCategories();
                }, 500);
            } else {
                // Fallback : recharge la page
                setTimeout(() => location.reload(), 1000);
            }
        } else {
            showNouveauCategoryMessage(`❌ Erreur: ${data.message}`, 'error');
        }
    } catch (error) {
        console.error('Erreur lors de la création de la catégorie:', error);
        showNouveauCategoryMessage(`❌ Erreur de connexion: ${error.message}`, 'error');
    } finally {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }
}

function showNouveauCategoryMessage(message, type) {
    const messageEl = document.getElementById('nouveauCategoryMessage');
    if (messageEl) {
        messageEl.className = `p-3 rounded-lg mb-4 ${type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`;
        messageEl.textContent = message;
        messageEl.style.display = 'block';
        
        if (type === 'success') {
            setTimeout(() => {
                messageEl.style.display = 'none';
            }, 5000);
        }
    }
}

// =============================================================================
// FONCTIONS MODAL ÉDITION CATÉGORIE
// =============================================================================

function openEditCategoryModal(id, nom, description, code = '') {
    console.log('✏️ Ouverture du modal de modification de catégorie:', nom);
    
    // Créer le modal s'il n'existe pas
    let modal = document.getElementById('editCategoryModal');
    if (!modal) {
        modal = createEditCategoryModal();
        document.body.appendChild(modal);
    }
    
    // Remplir les champs
    document.getElementById('editCategoryId').value = id;
    document.getElementById('editNomCategory').value = nom;
    document.getElementById('editDescriptionCategory').value = description || '';
    document.getElementById('editCodeCategory').value = code || ''; // ✅ Utiliser le code existant ou vide
    console.log('✏️ Modal de modification ouvert pour:', nom, '(ID:', id, ')');
    
    // Afficher le modal
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
    
    // Focus sur le premier champ
    setTimeout(() => {
        document.getElementById('editNomCategory').focus();
    }, 100);
}

function closeEditCategoryModal() {
    const modal = document.getElementById('editCategoryModal');
    if (modal) {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }
}

async function updateCategory(event) {
    event.preventDefault();
    
    const id = document.getElementById('editCategoryId').value;
    const nom = document.getElementById('editNomCategory').value.trim();
    const description = document.getElementById('editDescriptionCategory').value.trim();
    const code = document.getElementById('editCodeCategory').value.trim(); // ✅ Récupérer le code
    
    if (!id || !nom) {
        showEditCategoryMessage('ID et nom de la catégorie sont requis', 'error');
        return;
    }
    
    const submitBtn = document.getElementById('submitEditCategoryBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Modification...';
    submitBtn.disabled = true;
    
    try {
        const response = await fetch('api/master_data_categories_simple_v2.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: id,
                nom: nom,
                description: description,
                code: code // ✅ Inclure le code dans la requête
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showEditCategoryMessage(`✅ Catégorie modifiée avec succès !`, 'success');
            closeEditCategoryModal();
            
            // Actualise la liste des catégories
            if (typeof loadAchatsCategories === 'function') {
                setTimeout(() => {
                    loadAchatsCategories();
                }, 500);
            } else {
                setTimeout(() => location.reload(), 1000);
            }
        } else {
            showEditCategoryMessage(`❌ Erreur: ${data.message}`, 'error');
        }
    } catch (error) {
        console.error('Erreur lors de la modification de la catégorie:', error);
        showEditCategoryMessage(`❌ Erreur de connexion: ${error.message}`, 'error');
    } finally {
        submitBtn.innerHTML = originalText;
        submitBtn.disabled = false;
    }
}

function showEditCategoryMessage(message, type) {
    const messageEl = document.getElementById('editCategoryMessage');
    if (messageEl) {
        messageEl.className = `p-3 rounded-lg mb-4 ${type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`;
        messageEl.textContent = message;
        messageEl.style.display = 'block';
        
        if (type === 'success') {
            setTimeout(() => {
                messageEl.style.display = 'none';
            }, 5000);
        }
    }
}

// =============================================================================
// FONCTIONS DE CRÉATION DU MODAL
// =============================================================================

function createNouveauCategoryModal() {
    console.log('🎨 Création du modal d\'ajout de catégorie');
    
    // Créer l'élément modal
    const modal = document.createElement('div');
    modal.id = 'nouveauCategoryModal';
    modal.className = 'fixed inset-0 z-50 hidden';
    modal.style.background = 'rgba(0, 0, 0, 0.75)';
    modal.style.backdropFilter = 'blur(4px)';
    
    // Contenu du modal
    modal.innerHTML = `
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-auto transform transition-all" style="animation: modalSlideIn 0.3s cubic-bezier(0.4, 0, 0.2, 1);">
                
                <!-- Header -->
                <div class="flex justify-between items-center p-6 border-b border-gray-200">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center mr-3">
                            <i class="fas fa-plus text-green-600"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900">Nouvelle Catégorie</h3>
                    </div>
                    <button onclick="closeNouveauCategoryModal()" class="text-gray-400 hover:text-gray-600 text-xl">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <!-- Formulaire -->
                <form id="nouveauCategoryForm" onsubmit="createNewCategory(event)" class="p-6">
                    
                    <!-- Message de feedback -->
                    <div id="nouveauCategoryMessage" class="hidden mb-4"></div>
                    
                    <!-- Champ Nom -->
                    <div class="mb-4">
                        <label for="nomCategory" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-tag mr-2"></i>Nom de la catégorie *
                        </label>
                        <input type="text" id="nomCategory" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all"
                               placeholder="Ex: Fournitures de bureau">
                    </div>
                    
                    <!-- Champ Description -->
                    <div class="mb-4">
                        <label for="descriptionCategory" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-align-left mr-2"></i>Description
                        </label>
                        <textarea id="descriptionCategory" rows="3"
                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all resize-none"
                                  placeholder="Description optionnelle de la catégorie..."></textarea>
                    </div>
                    
                    <!-- Champ Code -->
                    <div class="mb-6">
                        <label for="codeCategory" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-code mr-2"></i>Code (optionnel)
                        </label>
                        <input type="text" id="codeCategory"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all"
                               placeholder="Ex: FOURN_BUREAU">
                    </div>
                    
                    <!-- Boutons -->
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="closeNouveauCategoryModal()" 
                                class="px-4 py-2 text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                            Annuler
                        </button>
                        <button type="submit" id="submitCategoryBtn"
                                class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors font-medium">
                            <i class="fas fa-plus mr-2"></i>Créer la Catégorie
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- CSS pour l'animation -->
        <style>
            @keyframes modalSlideIn {
                from { opacity: 0; transform: translateY(-20px) scale(0.95); }
                to { opacity: 1; transform: translateY(0) scale(1); }
            }
        </style>
    `;
    
    // Fermer en cliquant à l'extérieur
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeNouveauCategoryModal();
        }
    });
    
    return modal;
}

function createEditCategoryModal() {
    console.log('✏️ Création du modal de modification de catégorie');
    
    // Créer l'élément modal
    const modal = document.createElement('div');
    modal.id = 'editCategoryModal';
    modal.className = 'fixed inset-0 z-50 hidden';
    modal.style.background = 'rgba(0, 0, 0, 0.75)';
    modal.style.backdropFilter = 'blur(4px)';
    
    // Contenu du modal
    modal.innerHTML = `
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full mx-auto transform transition-all" style="animation: modalSlideIn 0.3s cubic-bezier(0.4, 0, 0.2, 1);">
                
                <!-- Header -->
                <div class="flex justify-between items-center p-6 border-b border-gray-200">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center mr-3">
                            <i class="fas fa-edit text-blue-600"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-900">Modifier la Catégorie</h3>
                    </div>
                    <button onclick="closeEditCategoryModal()" class="text-gray-400 hover:text-gray-600 text-xl">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <!-- Formulaire -->
                <form id="editCategoryForm" onsubmit="updateCategory(event)" class="p-6">
                    
                    <!-- Message de feedback -->
                    <div id="editCategoryMessage" class="hidden mb-4"></div>
                    
                    <!-- ID caché -->
                    <input type="hidden" id="editCategoryId">
                    
                    <!-- Champ Nom -->
                    <div class="mb-4">
                        <label for="editNomCategory" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-tag mr-2"></i>Nom de la catégorie *
                        </label>
                        <input type="text" id="editNomCategory" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all"
                               placeholder="Ex: Fournitures de bureau">
                    </div>
                    
                    <!-- Champ Description -->
                    <div class="mb-4">
                        <label for="editDescriptionCategory" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-align-left mr-2"></i>Description
                        </label>
                        <textarea id="editDescriptionCategory" rows="3"
                                  class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all resize-none"
                                  placeholder="Description de la catégorie..."></textarea>
                    </div>
                    
                    <!-- Champ Code -->
                    <div class="mb-6">
                        <label for="editCodeCategory" class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-code mr-2"></i>Code
                        </label>
                        <input type="text" id="editCodeCategory"
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all"
                               placeholder="Ex: FOURN_BUREAU">
                    </div>
                    
                    <!-- Boutons -->
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="closeEditCategoryModal()" 
                                class="px-4 py-2 text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                            Annuler
                        </button>
                        <button type="submit" id="submitEditCategoryBtn"
                                class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors font-medium">
                            <i class="fas fa-save mr-2"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- CSS pour l'animation -->
        <style>
            @keyframes modalSlideIn {
                from { opacity: 0; transform: translateY(-20px) scale(0.95); }
                to { opacity: 1; transform: translateY(0) scale(1); }
            }
        </style>
    `;
    
    // Fermer en cliquant à l'extérieur
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeEditCategoryModal();
        }
    });
    
    return modal;
}

// =============================================================================
// FONCTION SUPPRESSION CATÉGORIE
// =============================================================================

async function deleteCategory(id, nom) {
    console.log('🗑️ Suppression de la catégorie:', nom);
    
    if (!confirm(`Êtes-vous sûr de vouloir supprimer la catégorie "${nom}" ?\n\nCette action est irréversible.`)) {
        return;
    }
    
    try {
        const response = await fetch('api/master_data_categories_simple_v2.php', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: id
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showCategoryMessage(`✅ Catégorie "${nom}" supprimée avec succès !`, 'success');
            
            // Actualise la liste des catégories
            if (typeof loadAchatsCategories === 'function') {
                setTimeout(() => {
                    loadAchatsCategories();
                }, 500);
            }
        } else {
            showCategoryMessage(`❌ Erreur: ${data.message}`, 'error');
        }
    } catch (error) {
        console.error('Erreur lors de la suppression de la catégorie:', error);
        showCategoryMessage(`❌ Erreur de connexion: ${error.message}`, 'error');
    }
}

function showCategoryMessage(message, type) {
    // Afficher le message dans une notification globale
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 ${type === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Supprimer après 5 secondes
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 5000);
}

// =============================================================================
// INITIALISATION SIMPLIFIÉE
// =============================================================================

// Charger les catégories quand la page est prête
document.addEventListener('DOMContentLoaded', function() {
    // Auto-load si on est sur l'onglet catégories
    const categoriesTab = document.getElementById('achats-categories-tab');
    const categoriesContent = document.getElementById('achats-categories-content');
    
    if (categoriesTab && categoriesContent) {
        // Écouter les changements d'onglet
        categoriesTab.addEventListener('click', function() {
            setTimeout(() => {
                if (categoriesTab.classList.contains('active')) {
                    loadAchatsCategories();
                }
            }, 100);
        });
    }
});

console.log('✅ Script catégories chargé - idtype = 3 (Version simplifiée: GET seulement)');