<?php

/**
 * Script d'initialisation de la base de données SQLite pour les tests
 * Charge la configuration de test et crée les tables de base
 */

// Charger la configuration de test
require_once __DIR__ . '/config/config_test.php';

// Fonction handleError simple pour le test
function handleError($message, $code = 500) {
    echo "❌ Erreur: $message\n";
    http_response_code($code);
    exit(1);
}

// Charger la classe Database adaptée
require_once __DIR__ . '/classes/Database_test.php';

echo "🔧 Initialisation de la base de données SQLite pour les tests...\n\n";

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    echo "✅ Connexion à la base de données établie\n\n";
    
    // Table des catégories
    echo "📋 Création de la table 'categories'...\n";
    $conn->exec("
        CREATE TABLE IF NOT EXISTS categories (
            id TEXT PRIMARY KEY,
            code TEXT UNIQUE NOT NULL,
            nom TEXT NOT NULL,
            description TEXT,
            icone TEXT DEFAULT 'fas fa-tag',
            couleur TEXT DEFAULT '#3B82F6',
            ordre_affichage INTEGER DEFAULT 0,
            actif BOOLEAN DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Table des tiers (clients/fournisseurs)
    echo "👥 Création de la table 'tiers'...\n";
    $conn->exec("
        CREATE TABLE IF NOT EXISTS tiers (
            id TEXT PRIMARY KEY,
            code TEXT UNIQUE,
            type TEXT NOT NULL DEFAULT 'client',
            famille TEXT,
            raison_sociale TEXT NOT NULL,
            adresse TEXT,
            telephone TEXT,
            email TEXT,
            statut TEXT DEFAULT 'actif',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Table des comptes
    echo "💰 Création de la table 'comptes'...\n";
    $conn->exec("
        CREATE TABLE IF NOT EXISTS comptes (
            id TEXT PRIMARY KEY,
            nom TEXT NOT NULL,
            type TEXT NOT NULL,
            solde DECIMAL(15,2) DEFAULT 0.00,
            description TEXT,
            actif BOOLEAN DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Table des transactions
    echo "💳 Création de la table 'transactions'...\n";
    $conn->exec("
        CREATE TABLE IF NOT EXISTS transactions (
            id TEXT PRIMARY KEY,
            type TEXT NOT NULL,
            montant DECIMAL(15,2) NOT NULL,
            description TEXT,
            date DATE NOT NULL,
            compte_id TEXT,
            categorie_id TEXT,
            tiers_id TEXT,
            reference TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (compte_id) REFERENCES comptes(id),
            FOREIGN KEY (categorie_id) REFERENCES categories(id),
            FOREIGN KEY (tiers_id) REFERENCES tiers(id)
        )
    ");
    
    // Table des pièces de trésorerie (achats)
    echo "🧾 Création de la table 'pieces_tresorerie'...\n";
    $conn->exec("
        CREATE TABLE IF NOT EXISTS pieces_tresorerie (
            id TEXT PRIMARY KEY,
            reference TEXT NOT NULL,
            description TEXT NOT NULL,
            montant_ttc DECIMAL(15,2) NOT NULL,
            montant_ht DECIMAL(15,2) DEFAULT 0,
            taux_tva DECIMAL(5,2) DEFAULT 20.00,
            fournisseur_id TEXT,
            categorie_pieces TEXT,
            date_facture DATE NOT NULL,
            date_echeance DATE,
            statut_paiement TEXT DEFAULT 'non_paye',
            mode_paiement TEXT,
            montant_paye DECIMAL(15,2) DEFAULT 0,
            date_paiement DATE,
            compte_id TEXT,
            ref_paiement TEXT,
            note_paiement TEXT,
            notes_internes TEXT,
            mots_cles TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (fournisseur_id) REFERENCES tiers(id),
            FOREIGN KEY (compte_id) REFERENCES comptes(id)
        )
    ");
    
    echo "\n✅ Toutes les tables ont été créées avec succès !\n\n";
    
    // Insertion de données de test
    echo "📊 Insertion de données de test...\n\n";
    
    // Catégories de test
    $categories = [
        ['id' => 'cat-1', 'code' => 'FOURNITURE', 'nom' => 'Fournitures', 'description' => 'Fournitures de bureau et consommables'],
        ['id' => 'cat-2', 'code' => 'EQUIPEMENT', 'nom' => 'Équipement', 'description' => 'Matériel et équipement'],
        ['id' => 'cat-3', 'code' => 'MAINTENANCE', 'nom' => 'Maintenance', 'description' => 'Maintenance et réparations'],
        ['id' => 'cat-4', 'code' => 'SERVICES', 'nom' => 'Services', 'description' => 'Services divers'],
    ];
    
    foreach ($categories as $cat) {
        $stmt = $conn->prepare("INSERT OR IGNORE INTO categories (id, code, nom, description) VALUES (?, ?, ?, ?)");
        $stmt->execute([$cat['id'], $cat['code'], $cat['nom'], $cat['description']]);
        echo "  ✅ Catégorie: {$cat['nom']}\n";
    }
    
    // Fournisseurs de test
    $fournisseurs = [
        ['id' => 'fourn-1', 'code' => 'FOURN001', 'raison_sociale' => 'Fournitures Plus', 'type' => 'fournisseur'],
        ['id' => 'fourn-2', 'code' => 'FOURN002', 'raison_sociale' => 'Tech Solutions', 'type' => 'fournisseur'],
        ['id' => 'fourn-3', 'code' => 'FOURN003', 'raison_sociale' => 'Services Pro', 'type' => 'fournisseur'],
    ];
    
    foreach ($fournisseurs as $fourn) {
        $stmt = $conn->prepare("INSERT OR IGNORE INTO tiers (id, code, raison_sociale, type) VALUES (?, ?, ?, ?)");
        $stmt->execute([$fourn['id'], $fourn['code'], $fourn['raison_sociale'], $fourn['type']]);
        echo "  ✅ Fournisseur: {$fourn['raison_sociale']}\n";
    }
    
    // Comptes de test
    $comptes = [
        ['id' => 'compte-1', 'nom' => 'Caisse Principale', 'type' => 'caisse', 'solde' => 1500.00],
        ['id' => 'compte-2', 'nom' => 'Banque BCP', 'type' => 'banque', 'solde' => 25000.00],
        ['id' => 'compte-3', 'nom' => 'Petite Caisse', 'type' => 'caisse', 'solde' => 300.00],
    ];
    
    foreach ($comptes as $compte) {
        $stmt = $conn->prepare("INSERT OR IGNORE INTO comptes (id, nom, type, solde) VALUES (?, ?, ?, ?)");
        $stmt->execute([$compte['id'], $compte['nom'], $compte['type'], $compte['solde']]);
        echo "  ✅ Compte: {$compte['nom']} (Solde: {$compte['solde']} €)\n";
    }
    
    echo "\n🎉 Base de données initialisée avec succès !\n";
    echo "📁 Fichier de base de données: " . DB_PATH . "\n\n";
    
} catch (Exception $e) {
    echo "❌ Erreur lors de l'initialisation: " . $e->getMessage() . "\n";
    exit(1);
}