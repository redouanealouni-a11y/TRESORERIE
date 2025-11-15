/**
 * FICHIER JAVASCRIPT POUR L'ONGLET CATÉGORIES - VERSION FINALE
 * Gestion complète des catégories (idtype = 3) dans l'onglet "Achat"
 * Fonctions identiques à l'onglet Types mais filtrées par idtype = 3
 */

// =============================================================================
// FONCTION DE CHARGEMENT DES CATÉGORIES
// =============================================================================

// 🔧 FONCTION POUR DÉSACTIVER LES BOUTONS DE MODIFICATION (TEMPORAIREMENT)
function disableCategoryButtons() {
    console.log('📛 Désactivation temporaire des boutons catégories');
    
    // Désactiver tous les boutons d'édition
    const editButtons = document.querySelectorAll('.edit-category-btn, [onclick*="editCategory"]');
    editButtons.forEach(btn => {
        btn.disabled = true;
        btn.title = 'Fonctionnalité en cours de développement';
        btn.classList.add('opacity-50', 'cursor-not-allowed');
    });
    
    // Désactiver le bouton d'ajout
    const addBtn = document.getElementById('addCategoryBtn');
    if (addBtn) {
        addBtn.disabled = true;
        addBtn.title = 'Fonctionnalité en cours de développement';
        addBtn.classList.add('opacity-50', 'cursor-not-allowed');
    }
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
                <div class="text-center py-12">
                    <i class="fas fa-tags text-4xl text-gray-400 mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">Aucune catégorie configurée</h3>
                    <p class="text-gray-500 mb-4">Ajoutez votre première catégorie d'achat</p>
                    <button onclick="openNouveauCategoryModal()" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                        <i class="fas fa-plus mr-2"></i>Créer votre première catégorie
                    </button>
                </div>
            `;
            
            // 🔧 DÉSACTIVER LES BOUTONS TEMPORAIREMENT
            disableCategoryButtons();
            return;
        }
        
        // Générer le HTML des cartes catégories
        let categoriesHtml = `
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
                            <div class="flex space-x-2">
                                <button onclick="openEditCategoryModal('${category.id}', '${category.nom}', '${category.description || ''}')" class="text-blue-600 hover:text-blue-800 p-1 rounded" title="Modifier">
                                    <i class="fas fa-edit text-sm"></i>
                                </button>
                                <button onclick="deleteCategory('${category.id}', '${category.nom}')" class="text-red-600 hover:text-red-800 p-1 rounded" title="Supprimer">
                                    <i class="fas fa-trash text-sm"></i>
                                </button>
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
    // 🚧 FONCTION TEMPORAIREMENT DÉSACTIVÉE
    showNouveauCategoryMessage('Fonctionnalité de création en cours de développement. Revenez bientôt !', 'info');
    return;
    
    // Créer le modal s'il n'existe pas
    let modal = document.getElementById('nouveauCategoryModal');
    if (!modal) {
        modal = createNouveauCategoryModal();
        document.body.appendChild(modal);
    }
    
    // Réinitialiser le formulaire
    const form = document.getElementById('nouveauCategoryForm');
    form.reset();
    
    // Afficher le modal
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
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
                description: description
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

function openEditCategoryModal(id, nom, description) {
    // 🚧 FONCTION TEMPORAIREMENT DÉSACTIVÉE
    showEditCategoryMessage('Fonctionnalité de modification en cours de développement. Revenez bientôt !', 'info');
    return;
    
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
    
    // Afficher le modal
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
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
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: id,
                nom: nom,
                description: description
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
// FONCTION SUPPRESSION CATÉGORIE
// =============================================================================

async function deleteCategory(id, nom) {
    // 🚧 FONCTION TEMPORAIREMENT DÉSACTIVÉE
    alert('Fonctionnalité de suppression en cours de développement. Revenez bientôt !');
    return;
    
    if (!confirm(`Êtes-vous sûr de vouloir supprimer la catégorie "${nom}" ?\n\nCette action est irréversible.`)) {
        return;
    }
    
    try {
        const response = await fetch('api/master_data_categories_simple_v2.php', {
            method: 'POST',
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
// FONCTIONS DE CRÉATION DES MODALS
// =============================================================================

function createNouveauCategoryModal() {
    const modal = document.createElement('div');
    modal.id = 'nouveauCategoryModal';
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden';
    
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Créer une nouvelle catégorie</h3>
                <button onclick="closeNouveauCategoryModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div id="nouveauCategoryMessage" class="hidden mb-4"></div>
            
            <form id="nouveauCategoryForm" onsubmit="createNewCategory(event)">
                <div class="mb-4">
                    <label for="nomCategory" class="block text-sm font-medium text-gray-700 mb-1">Nom de la catégorie *</label>
                    <input type="text" id="nomCategory" name="nom" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500" required maxlength="255" placeholder="Ex: Fournitures de bureau">
                </div>
                
                <div class="mb-4">
                    <label for="descriptionCategory" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea id="descriptionCategory" name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500" maxlength="1000" placeholder="Description optionnelle de la catégorie"></textarea>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeNouveauCategoryModal()" class="px-4 py-2 text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">Annuler</button>
                    <button type="submit" id="submitCategoryBtn" class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">Créer la catégorie</button>
                </div>
            </form>
        </div>
    `;
    
    return modal;
}

function createEditCategoryModal() {
    const modal = document.createElement('div');
    modal.id = 'editCategoryModal';
    modal.className = 'fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden';
    
    modal.innerHTML = `
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">Modifier la catégorie</h3>
                <button onclick="closeEditCategoryModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div id="editCategoryMessage" class="hidden mb-4"></div>
            
            <form id="editCategoryForm" onsubmit="updateCategory(event)">
                <input type="hidden" id="editCategoryId" name="id">
                
                <div class="mb-4">
                    <label for="editNomCategory" class="block text-sm font-medium text-gray-700 mb-1">Nom de la catégorie *</label>
                    <input type="text" id="editNomCategory" name="nom" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500" required maxlength="255">
                </div>
                
                <div class="mb-4">
                    <label for="editDescriptionCategory" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea id="editDescriptionCategory" name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500" maxlength="1000"></textarea>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeEditCategoryModal()" class="px-4 py-2 text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">Annuler</button>
                    <button type="submit" id="submitEditCategoryBtn" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">Enregistrer</button>
                </div>
            </form>
        </div>
    `;
    
    return modal;
}

// =============================================================================
// INITIALISATION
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

console.log('✅ Script catégories chargé - idtype = 3');