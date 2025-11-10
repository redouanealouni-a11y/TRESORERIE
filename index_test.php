<?php
/**
 * Index de test pour l'application de gestion de trésorerie
 * Utilise SQLite pour permettre les tests sans configuration PostgreSQL
 */

// Charger la configuration de test
require_once __DIR__ . '/config/config_test.php';

// Utiliser la classe Database adaptée
require_once __DIR__ . '/classes/Database_test.php';

// Fonction pour charger la configuration depuis la base de données
function loadConfig() {
    try {
        $db = Database::getInstance();
        
        // Vérifier si les tables existent
        if (!$db->tableExists('categories')) {
            return ['error' => 'Base de données non initialisée. Exécutez d\'abord init_db_test.php'];
        }
        
        // Charger les catégories
        $categories = $db->queryAll("SELECT * FROM categories WHERE actif = 1 ORDER BY ordre_affichage, nom");
        
        // Charger les comptes
        $comptes = $db->queryAll("SELECT * FROM comptes WHERE actif = 1 ORDER BY type, nom");
        
        // Charger les tiers (clients et fournisseurs)
        $clients = $db->queryAll("SELECT * FROM tiers WHERE type = 'client' ORDER BY raison_sociale");
        $fournisseurs = $db->queryAll("SELECT * FROM tiers WHERE type = 'fournisseur' ORDER BY raison_sociale");
        
        return [
            'categories' => $categories,
            'comptes' => $comptes,
            'clients' => $clients,
            'fournisseurs' => $fournisseurs,
            'debug' => true
        ];
    } catch (Exception $e) {
        return ['error' => 'Erreur de chargement: ' . $e->getMessage()];
    }
}

// Charger les données
$config = loadConfig();
$hasError = isset($config['error']);
?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion de Caisse Régie - Mode Test (SQLite)</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <style>
        /* Mode Test - Indicateur visuel */
        .test-mode-indicator {
            position: fixed;
            top: 0;
            right: 0;
            background: #f59e0b;
            color: white;
            padding: 8px 16px;
            font-weight: bold;
            font-size: 12px;
            z-index: 9999;
            border-bottom-left-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        .test-mode-indicator i {
            margin-right: 8px;
        }
        
        /* Variables CSS modernes */
        :root {
            --color-primary: #2563eb;
            --color-primary-dark: #1d4ed8;
            --color-primary-light: #dbeafe;
            --color-secondary: #10b981;
            --color-secondary-dark: #059669;
            --color-secondary-light: #d1fae5;
            --color-accent: #f59e0b;
            --color-accent-light: #fef3c7;
            --color-danger: #ef4444;
            --color-danger-light: #fecaca;
            --color-success: #22c55e;
            --color-warning: #f59e0b;
            --color-info: #3b82f6;
            
            /* Nuances de gris modernes */
            --color-gray-50: #f9fafb;
            --color-gray-100: #f3f4f6;
            --color-gray-200: #e5e7eb;
            --color-gray-300: #d1d5db;
            --color-gray-400: #9ca3af;
            --color-gray-500: #6b7280;
            --color-gray-600: #4b5563;
            --color-gray-700: #374151;
            --color-gray-800: #1f2937;
            --color-gray-900: #111827;
        }
        
        /* CSS moderne pour l'interface */
        .sidebar-active { 
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
            color: white;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            transform: translateX(2px);
            border-right: 3px solid var(--color-accent);
        }
        
        .sidebar-item {
            position: relative;
            transition: all 0.3s ease;
            border-radius: 0.5rem;
            margin: 0.25rem 0.5rem;
        }
        
        .sidebar-item:hover {
            background: linear-gradient(135deg, var(--color-gray-700) 0%, var(--color-gray-600) 100%);
            transform: translateX(4px);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: #dc2626;
            color: white;
        }
        
        .btn-primary:hover {
            background: #b91c1c;
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 2% auto;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            max-width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .table-modern {
            border-collapse: separate;
            border-spacing: 0;
            background: white;
            border-radius: 0.75rem;
            overflow: hidden;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }
        
        .table-modern thead tr {
            background: linear-gradient(135deg, var(--color-gray-50) 0%, var(--color-gray-100) 100%);
        }
        
        .table-modern tbody tr:hover {
            background: linear-gradient(135deg, var(--color-gray-50) 0%, #f8fafc 100%);
            transform: scale(1.001);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body class="bg-gray-100 font-sans">
    <!-- Indicateur de mode test -->
    <div class="test-mode-indicator">
        <i class="fas fa-flask"></i>MODE TEST - SQLite
    </div>
    
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-gray-800 text-white flex-shrink-0 no-print">
            <div class="p-6 border-b border-gray-700">
                <h1 class="text-xl font-bold">
                    <i class="fas fa-cash-register mr-2"></i>Test Caisse Régie
                </h1>
                <p class="text-xs text-gray-400 mt-1">Version Test SQLite</p>
                <?php if ($hasError): ?>
                    <div class="mt-2 p-2 bg-red-600 rounded text-xs">
                        <i class="fas fa-exclamation-triangle"></i> 
                        <?= htmlspecialchars($config['error']) ?>
                    </div>
                <?php endif; ?>
            </div>
            <nav class="mt-6">
                <a href="#" onclick="showSection('dashboard')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item sidebar-active">
                    <i class="fas fa-tachometer-alt mr-3"></i>Tableau de bord
                </a>
                <a href="#" onclick="showSection('transactions')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item">
                    <i class="fas fa-exchange-alt mr-3"></i>Transactions
                </a>
                <a href="#" onclick="showSection('clients')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item">
                    <i class="fas fa-user-friends mr-3"></i>Clients
                </a>
                <a href="#" onclick="showSection('fournisseurs')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item">
                    <i class="fas fa-truck mr-3"></i>Fournisseurs
                </a>
                <a href="#" onclick="showSection('banque')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item">
                    <i class="fas fa-university mr-3"></i>Banque
                </a>
                <a href="#" onclick="showSection('caisse')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item">
                    <i class="fas fa-cash-register mr-3"></i>Caisse
                </a>
                <a href="#" onclick="showSection('achats')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item">
                    <i class="fas fa-shopping-cart mr-3"></i>Achats (Dépenses)
                </a>
                <a href="#" onclick="showSection('rapports')" class="flex items-center px-6 py-3 text-gray-300 hover:bg-gray-700 hover:text-white sidebar-item">
                    <i class="fas fa-chart-bar mr-3"></i>Rapports
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <!-- Header -->
            <header class="bg-white shadow-sm border-b border-gray-200 no-print">
                <div class="flex items-center justify-between px-6 py-4">
                    <div class="flex items-center">
                        <h2 id="page-title" class="text-2xl font-semibold text-gray-800">
                            <i class="fas fa-tachometer-alt mr-2 text-blue-600"></i>Tableau de bord
                        </h2>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="text-sm text-gray-600">
                            <i class="fas fa-calendar mr-1"></i>
                            <span id="current-date"></span>
                        </div>
                        <div class="text-sm text-gray-600">
                            <i class="fas fa-clock mr-1"></i>
                            <span id="current-time"></span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Content Area -->
            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100 p-6">
                
                <?php if ($hasError): ?>
                    <!-- Message d'erreur -->
                    <div class="bg-red-50 border border-red-200 rounded-lg p-6 mb-6">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-red-500 text-2xl mr-4"></i>
                            <div>
                                <h3 class="text-lg font-semibold text-red-800">Erreur de configuration</h3>
                                <p class="text-red-600 mt-1"><?= htmlspecialchars($config['error']) ?></p>
                                <p class="text-red-500 text-sm mt-2">
                                    <strong>Solution :</strong> Exécutez le script d'initialisation :
                                    <code class="bg-red-100 px-2 py-1 rounded">php init_db_test.php</code>
                                </p>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Tableau de bord -->
                    <div id="dashboard-section" class="section-content">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
                            <!-- Carte Total Caisse -->
                            <div class="bg-white rounded-lg shadow-sm p-6">
                                <div class="flex items-center">
                                    <div class="p-3 rounded-full bg-orange-100">
                                        <i class="fas fa-cash-register text-orange-600 text-2xl"></i>
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm font-medium text-gray-600">Total Caisse</p>
                                        <p id="total-caisse" class="text-2xl font-semibold text-gray-900">0,00 €</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Carte Total Banque -->
                            <div class="bg-white rounded-lg shadow-sm p-6">
                                <div class="flex items-center">
                                    <div class="p-3 rounded-full bg-blue-100">
                                        <i class="fas fa-university text-blue-600 text-2xl"></i>
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm font-medium text-gray-600">Total Banque</p>
                                        <p id="total-banque" class="text-2xl font-semibold text-gray-900">0,00 €</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Carte Total Clients -->
                            <div class="bg-white rounded-lg shadow-sm p-6">
                                <div class="flex items-center">
                                    <div class="p-3 rounded-full bg-green-100">
                                        <i class="fas fa-users text-green-600 text-2xl"></i>
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm font-medium text-gray-600">Clients</p>
                                        <p id="total-clients" class="text-2xl font-semibold text-gray-900"><?= count($config['clients']) ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Carte Total Fournisseurs -->
                            <div class="bg-white rounded-lg shadow-sm p-6">
                                <div class="flex items-center">
                                    <div class="p-3 rounded-full bg-purple-100">
                                        <i class="fas fa-truck text-purple-600 text-2xl"></i>
                                    </div>
                                    <div class="ml-4">
                                        <p class="text-sm font-medium text-gray-600">Fournisseurs</p>
                                        <p id="total-fournisseurs" class="text-2xl font-semibold text-gray-900"><?= count($config['fournisseurs']) ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Section des catégories -->
                        <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-semibold text-gray-800">
                                    <i class="fas fa-tags mr-2 text-blue-600"></i>Catégories
                                </h3>
                                <button onclick="showCategoryModal()" class="btn btn-primary">
                                    <i class="fas fa-plus mr-2"></i>Nouvelle catégorie
                                </button>
                            </div>
                            <div id="categories-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                <?php foreach ($config['categories'] as $category): ?>
                                    <div class="category-card-modern p-4 rounded-lg border border-gray-200 hover:shadow-md transition-shadow">
                                        <div class="flex items-center">
                                            <div class="category-icon-container p-3 rounded-lg mr-3" 
                                                 style="background-color: <?= htmlspecialchars($category['couleur']) ?>20; color: <?= htmlspecialchars($category['couleur']) ?>">
                                                <i class="<?= htmlspecialchars($category['icone']) ?> text-xl"></i>
                                            </div>
                                            <div class="flex-1">
                                                <h4 class="font-semibold text-gray-900"><?= htmlspecialchars($category['nom']) ?></h4>
                                                <p class="text-sm text-gray-600"><?= htmlspecialchars($category['description'] ?? '') ?></p>
                                            </div>
                                        </div>
                                        <div class="mt-3 flex justify-between items-center">
                                            <span class="text-xs text-gray-500"><?= htmlspecialchars($category['code']) ?></span>
                                            <div class="flex space-x-2">
                                                <button onclick="editCategory('<?= $category['id'] ?>')" 
                                                        class="action-btn px-3 py-1 text-xs bg-blue-100 text-blue-600 rounded hover:bg-blue-200">
                                                    <i class="fas fa-edit mr-1"></i>Modifier
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section Achats (Pièces de trésorerie) -->
                    <div id="achats-section" class="section-content hidden">
                        <div class="bg-white rounded-lg shadow-sm p-6">
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-lg font-semibold text-gray-800">
                                    <i class="fas fa-shopping-cart mr-2 text-purple-600"></i>Pièces d'Achat
                                </h3>
                                <button onclick="showAchatModal()" class="btn btn-primary">
                                    <i class="fas fa-plus mr-2"></i>Nouvel achat
                                </button>
                            </div>
                            
                            <div class="mb-4">
                                <input type="text" id="search-achats" placeholder="Rechercher dans les achats..." 
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            
                            <div class="overflow-x-auto">
                                <table class="table-modern w-full">
                                    <thead>
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Référence</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fournisseur</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Montant TTC</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="achats-table-body">
                                        <tr>
                                            <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                                                <i class="fas fa-info-circle mr-2"></i>
                                                Aucun achat enregistré. Cliquez sur "Nouvel achat" pour commencer.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Autres sections cachées par défaut -->
                <div id="transactions-section" class="section-content hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            <i class="fas fa-exchange-alt mr-2 text-blue-600"></i>Transactions
                        </h3>
                        <p class="text-gray-600">Section en développement...</p>
                    </div>
                </div>
                
                <div id="clients-section" class="section-content hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            <i class="fas fa-user-friends mr-2 text-green-600"></i>Clients
                        </h3>
                        <p class="text-gray-600">Section en développement...</p>
                    </div>
                </div>
                
                <div id="fournisseurs-section" class="section-content hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            <i class="fas fa-truck mr-2 text-purple-600"></i>Fournisseurs
                        </h3>
                        <p class="text-gray-600">Section en développement...</p>
                    </div>
                </div>
                
                <div id="banque-section" class="section-content hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            <i class="fas fa-university mr-2 text-blue-600"></i>Comptes Bancaires
                        </h3>
                        <p class="text-gray-600">Section en développement...</p>
                    </div>
                </div>
                
                <div id="caisse-section" class="section-content hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            <i class="fas fa-cash-register mr-2 text-orange-600"></i>Caisses
                        </h3>
                        <p class="text-gray-600">Section en développement...</p>
                    </div>
                </div>
                
                <div id="rapports-section" class="section-content hidden">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            <i class="fas fa-chart-bar mr-2 text-red-600"></i>Rapports
                        </h3>
                        <p class="text-gray-600">Section en développement...</p>
                    </div>
                </div>
                
            </main>
        </div>
    </div>

    <!-- Modal简单的 pour les catégories -->
    <div id="categorieModal" class="modal">
        <div class="modal-content" style="max-width: 600px; margin: 5% auto;">
            <div class="modal-header bg-blue-600 text-white p-4 rounded-t-lg">
                <h3 class="text-lg font-semibold">Nouvelle Catégorie</h3>
                <button onclick="closeCategoryModal()" class="text-white hover:text-gray-200">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="p-6">
                <form id="categoryForm">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Code *</label>
                        <input type="text" id="categoryCode" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                               placeholder="Ex: FOURNITURE" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nom *</label>
                        <input type="text" id="categoryName" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                               placeholder="Ex: Fournitures" required>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea id="categoryDescription" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                                  rows="3" placeholder="Description de la catégorie"></textarea>
                    </div>
                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" onclick="closeCategoryModal()" class="btn btn-secondary">
                            Annuler
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save mr-2"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script>
        // Configuration pour le mode test
        const TEST_MODE = true;
        const API_BASE = 'api/';
        
        // Données de test depuis PHP
        const APP_DATA = <?php echo json_encode($config); ?>;
        
        console.log('🚀 Application en mode test chargée', APP_DATA);
        
        // Variables globales
        let currentSection = 'dashboard';
        
        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            updateDateTime();
            setInterval(updateDateTime, 1000);
            
            // Calculer les totaux
            if (!APP_DATA.error) {
                calculateTotals();
            }
        });
        
        function updateDateTime() {
            const now = new Date();
            document.getElementById('current-date').textContent = now.toLocaleDateString('fr-FR');
            document.getElementById('current-time').textContent = now.toLocaleTimeString('fr-FR');
        }
        
        function calculateTotals() {
            let totalCaisse = 0;
            let totalBanque = 0;
            
            APP_DATA.comptes.forEach(compte => {
                if (compte.type === 'caisse') {
                    totalCaisse += parseFloat(compte.solde);
                } else if (compte.type === 'banque') {
                    totalBanque += parseFloat(compte.solde);
                }
            });
            
            document.getElementById('total-caisse').textContent = totalCaisse.toFixed(2) + ' €';
            document.getElementById('total-banque').textContent = totalBanque.toFixed(2) + ' €';
        }
        
        function showSection(sectionName) {
            // Cacher toutes les sections
            document.querySelectorAll('.section-content').forEach(section => {
                section.classList.add('hidden');
            });
            
            // Afficher la section demandée
            const targetSection = document.getElementById(sectionName + '-section');
            if (targetSection) {
                targetSection.classList.remove('hidden');
            }
            
            // Mettre à jour la navigation
            document.querySelectorAll('.sidebar-item').forEach(item => {
                item.classList.remove('sidebar-active');
            });
            event.target.classList.add('sidebar-active');
            
            // Mettre à jour le titre
            const titles = {
                'dashboard': 'Tableau de bord',
                'transactions': 'Transactions',
                'clients': 'Clients',
                'fournisseurs': 'Fournisseurs',
                'banque': 'Comptes Bancaires',
                'caisse': 'Caisses',
                'achats': 'Pièces d\'Achat',
                'rapports': 'Rapports'
            };
            
            document.getElementById('page-title').innerHTML = 
                `<i class="fas ${getIconForSection(sectionName)} mr-2 text-blue-600"></i>${titles[sectionName] || sectionName}`;
        }
        
        function getIconForSection(section) {
            const icons = {
                'dashboard': 'fa-tachometer-alt',
                'transactions': 'fa-exchange-alt',
                'clients': 'fa-user-friends',
                'fournisseurs': 'fa-truck',
                'banque': 'fa-university',
                'caisse': 'fa-cash-register',
                'achats': 'fa-shopping-cart',
                'rapports': 'fa-chart-bar'
            };
            return icons[section] || 'fa-circle';
        }
        
        function showCategoryModal() {
            document.getElementById('categorieModal').style.display = 'block';
        }
        
        function closeCategoryModal() {
            document.getElementById('categorieModal').style.display = 'none';
            document.getElementById('categoryForm').reset();
        }
        
        function showAchatModal() {
            alert('Fonctionnalité en mode test - Modal d\'achat à implémenter');
        }
        
        function editCategory(id) {
            const category = APP_DATA.categories.find(cat => cat.id === id);
            if (category) {
                alert('Modification de la catégorie: ' + category.nom + '\n\nFonctionnalité en mode test');
            }
        }
        
        // Gestion du formulaire de catégorie
        document.getElementById('categoryForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const code = document.getElementById('categoryCode').value;
            const nom = document.getElementById('categoryName').value;
            const description = document.getElementById('categoryDescription').value;
            
            // Simulation d'ajout en mode test
            alert('Catégorie ajoutée (mode test):\nCode: ' + code + '\nNom: ' + nom + '\nDescription: ' + description);
            
            closeCategoryModal();
        });
        
        // Fermer les modals en cliquant à l'extérieur
        window.onclick = function(event) {
            const modal = document.getElementById('categorieModal');
            if (event.target === modal) {
                closeCategoryModal();
            }
        }
    </script>
</body>
</html>