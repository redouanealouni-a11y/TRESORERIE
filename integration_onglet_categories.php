<?php
/**
 * SCRIPT D'INTÉGRATION - ONGLET CATÉGORIES
 * Intègre automatiquement l'onglet Catégories dans l'application
 */

echo "<h2>🚀 SCRIPT D'INTÉGRATION - ONGLET CATÉGORIES</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 40px; }
    .success { color: #27ae60; background: #d5f4e6; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .error { color: #e74c3c; background: #fadbd8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .warning { color: #f39c12; background: #fef9e7; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .info { color: #3498db; background: #ebf3fd; padding: 10px; border-radius: 5px; margin: 10px 0; }
</style>";

$integration_reussie = true;
$etapes_completées = 0;
$etapes_total = 5;

echo "<h3>📋 ÉTAPES D'INTÉGRATION</h3>";

// ÉTAPE 1 : Vérifier les fichiers créés
echo "<div class='info'>🔍 ÉTAPE 1/5 : Vérification des fichiers</div>";

$ fichiers_requis = [
    'api/master_data_categories.php' => 'API principale catégories',
    'api/master_data_categories_add.php' => 'API ajout catégories',
    'api/master_data_categories_update.php' => 'API modification catégories',
    'api/master_data_categories_delete.php' => 'API suppression catégories',
    'js/purchases/purchases-categories.js' => 'Script JavaScript catégories'
];

$ fichiers_presents = 0;
foreach ($ fichiers_requis as $fichier => $description) {
    if (file_exists($fichier)) {
        echo "<div class='success'>✅ $fichier ($description)</div>";
        $ fichiers_presents++;
    } else {
        echo "<div class='error'>❌ $fichier ($description) - MANQUANT</div>";
        $ integration_reussie = false;
    }
}

if ($ fichiers_presents == count($ fichiers_requis)) {
    $etapes_completées++;
    echo "<div class='success'>✅ Tous les fichiers sont présents</div>";
} else {
    echo "<div class='error'>❌ Fichiers manquants : " . (count($ fichiers_requis) - $ fichiers_presents) . "</div>";
}

// ÉTAPE 2 : Vérifier la base de données
echo "<div class='info'>🔍 ÉTAPE 2/5 : Vérification base de données</div>";

try {
    $pdo = new PDO(
        "pgsql:host=localhost;port=5432;dbname=caisse_regie", 
        "postgres", 
        "admin",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Vérifier la table master_data
    $table_exists = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_name = 'master_data'")->fetch();
    
    if ($table_exists) {
        echo "<div class='success'>✅ Table master_data existe</div>";
        
        // Vérifier les colonnes
        $columns = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'master_data' ORDER BY ordinal_position")->fetchAll();
        $colonnes_requises = ['id', 'nom', 'description', 'idtype', 'code', 'couleur', 'actif', 'solde'];
        $colonnes_presents = array_column($columns, 'column_name');
        
        $colonnes_manquantes = array_diff($colonnes_requises, $colonnes_presents);
        
        if (empty($colonnes_manquantes)) {
            echo "<div class='success'>✅ Toutes les colonnes requises sont présentes</div>";
            $etapes_completées++;
        } else {
            echo "<div class='warning'>⚠️ Colonnes manquantes: " . implode(', ', $colonnes_manquantes) . "</div>";
        }
        
    } else {
        echo "<div class='error'>❌ Table master_data n'existe pas</div>";
        $ integration_reussie = false;
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur base de données: " . $e->getMessage() . "</div>";
    $ integration_reussie = false;
}

// ÉTAPE 3 : Intégrer le script JavaScript
echo "<div class='info'>🔍 ÉTAPE 3/5 : Intégration JavaScript</div>";

if (file_exists('index.php')) {
    $index_content = file_get_contents('index.php');
    $has_categories_script = strpos($index_content, 'purchases-categories.js') !== false;
    
    if (!$has_categories_script) {
        echo "<div class='warning'>⚠️ Script catégories non intégré dans index.php</div>";
        
        // Proposer l'intégration
        echo "<div class='info'>💡 Pour intégrer, ajoutez cette ligne dans le <head> de index.php :</div>";
        echo "<div style='background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "&lt;script src=\"js/purchases/purchases-categories.js\"&gt;&lt;/script&gt;";
        echo "</div>";
    } else {
        echo "<div class='success'>✅ Script catégories déjà intégré</div>";
        $etapes_completées++;
    }
} else {
    echo "<div class='error'>❌ Fichier index.php introuvable</div>";
    $ integration_reussie = false;
}

// ÉTAPE 4 : Vérifier la fonction openCategoryModal
echo "<div class='info'>🔍 ÉTAPE 4/5 : Fonction openCategoryModal</div>";

if (file_exists('index.php')) {
    $index_content = file_get_contents('index.php');
    
    // Chercher la fonction openCategoryModal
    if (preg_match('/function\s+openCategoryModal\s*\(/', $index_content)) {
        echo "<div class='warning'>⚠️ Fonction openCategoryModal trouvée</div>";
        echo "<div class='info'>💡 Remplacez la fonction par :</div>";
        echo "<div style='background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "function openCategoryModal() {<br>";
        echo "&nbsp;&nbsp;openNouveauCategoryModal();<br>";
        echo "}";
        echo "</div>";
    } else {
        echo "<div class='success'>✅ Fonction openCategoryModal à créer</div>";
        echo "<div class='info'>💡 Ajoutez cette fonction dans index.php :</div>";
        echo "<div style='background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
        echo "function openCategoryModal() {<br>";
        echo "&nbsp;&nbsp;openNouveauCategoryModal();<br>";
        echo "}";
        echo "</div>";
        $etapes_completées++;
    }
} else {
    echo "<div class='error'>❌ Fichier index.php introuvable</div>";
}

// ÉTAPE 5 : Créer des données de test
echo "<div class='info'>🔍 ÉTAPE 5/5 : Données de test</div>";

if ($pdo) {
    try {
        $categories_existantes = $pdo->query("SELECT COUNT(*) FROM master_data WHERE idtype = 3")->fetchColumn();
        
        if ($categories_existantes > 0) {
            echo "<div class='success'>✅ $categories_existantes catégories existantes</div>";
            $etapes_completées++;
        } else {
            echo "<div class='warning'>⚠️ Aucune catégorie trouvée</div>";
            echo "<div class='info'>💡 Exécutez inserer_donnees_categories.php pour créer des exemples</div>";
        }
        
    } catch (Exception $e) {
        echo "<div class='error'>❌ Erreur vérification catégories: " . $e->getMessage() . "</div>";
    }
} else {
    echo "<div class='error'>❌ Pas de connexion base de données</div>";
}

echo "<h3>📊 RÉSUMÉ DE L'INTÉGRATION</h3>";

$ pourcentage_completion = round(($etapes_completées / $etapes_total) * 100, 1);
echo "<div class='info'>📊 Progression: $etapes_completées/$etapes_total étapes ($pourcentage_completion%)</div>";

if ($ integration_reussie && $etapes_completées >= 4) {
    echo "<div class='success'>🎉 INTÉGRATION RÉUSSIE ! L'onglet Catégories est prêt.</div>";
} elseif ($etapes_completées >= 2) {
    echo "<div class='warning'>⚠️ INTÉGRATION PARTIELLE - Quelques étapes manuelles restantes</div>";
} else {
    echo "<div class='error'>❌ INTÉGRATION INCOMPLÈTE - Plusieurs problèmes détectés</div>";
}

echo "<h3>🔧 ACTIONS MANUELLES REQUISES</h3>";

if (file_exists('index.php')) {
    $index_content = file_get_contents('index.php');
    $needs_script = strpos($index_content, 'purchases-categories.js') === false;
    $has_function = preg_match('/function\s+openCategoryModal\s*\(/', $index_content);
    
    if ($needs_script || $has_function) {
        echo "<div class='warning'>⚠️ Actions manuelles requises dans index.php :</div>";
        
        if ($needs_script) {
            echo "<div class='info'>1. Ajoutez le script JavaScript dans le &lt;head&gt; :</div>";
            echo "<div style='background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0; font-family: monospace;'>";
            echo "&lt;script src=\"js/purchases/purchases-categories.js\"&gt;&lt;/script&gt;";
            echo "</div>";
        }
        
        if ($has_function) {
            echo "<div class='info'>2. Remplacez la fonction openCategoryModal() existante par :</div>";
            echo "<div style='background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0; font-family: monospace;'>";
            echo "function openCategoryModal() {<br>";
            echo "&nbsp;&nbsp;openNouveauCategoryModal();<br>";
            echo "}";
            echo "</div>";
        }
    } else {
        echo "<div class='success'>✅ Aucune action manuelle requise dans index.php</div>";
    }
}

echo "<h3>🎯 PROCHAINES ÉTAPES</h3>";

if ($ integration_reussie) {
    echo "<div class='info'>1. Redémarrez PostgreSQL (Laragon)</div>";
    echo "<div class='info'>2. Rechargez votre application (Ctrl+F5)</div>";
    echo "<div class='info'>3. Allez dans l'onglet \"Achat\" → \"Catégories\"</div>";
    echo "<div class='info'>4. Si aucune catégorie, exécutez :</div>";
    echo "<div style='background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
    echo "http://localhost:8080/TRESORERIE/inserer_donnees_categories.php";
    echo "</div>";
    echo "<div class='info'>5. Testez toutes les fonctionnalités</div>";
    
    echo "<h3>🧪 TESTS DE VALIDATION</h3>";
    echo "<div class='info'>Pour valider l'intégration :</div>";
    echo "<div style='background: #f8f9fa; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
    echo "http://localhost:8080/TRESORERIE/test_complet_categories.php";
    echo "</div>";
} else {
    echo "<div class='error'>1. Corrigez les problèmes identifiés ci-dessus</div>";
    echo "<div class='error'>2. Relancez ce script d'intégration</div>";
    echo "<div class='error'>3. Vérifiez que PostgreSQL fonctionne</div>";
}

echo "<h3>📁 FICHIERS CRÉÉS</h3>";
echo "<div class='info'>Les fichiers suivants sont disponibles :</div>";
$ fichiers_disponibles = [
    'api/master_data_categories.php' => 'API principale catégories',
    'api/master_data_categories_add.php' => 'Ajout catégories',
    'api/master_data_categories_update.php' => 'Modification catégories',
    'api/master_data_categories_delete.php' => 'Suppression catégories',
    'js/purchases/purchases-categories.js' => 'Script JavaScript',
    'test_complet_categories.php' => 'Test complet',
    'inserer_donnees_categories.php' => 'Données exemples',
    'GUIDE_INTEGRATION_ONGLET_CATEGORIES.md' => 'Guide d\'intégration'
];

echo "<ul>";
foreach ($ fichiers_disponibles as $fichier => $description) {
    if (file_exists($fichier)) {
        echo "<li><span class='success'>✅</span> $fichier ($description)</li>";
    } else {
        echo "<li><span class='error'>❌</span> $fichier ($description)</li>";
    }
}
echo "</ul>";

echo "<hr>";
echo "<div class='info'>📊 Script d'intégration exécuté le: " . date('Y-m-d H:i:s') . "</div>";

// Sauvegarder le rapport
file_put_contents('integration_categories_rapport.txt', 
    "RAPPORT INTÉGRATION CATÉGORIES - " . date('Y-m-d H:i:s') . "\n" .
    str_repeat("=", 50) . "\n" .
    "PROGRESSION: $etapes_completées/$etapes_total ($pourcentage_completion%)\n" .
    "INTÉGRATION: " . ($integration_reussie ? 'RÉUSSIE' : 'ÉCHEC') . "\n" .
    "FICHIERS PRÉSENTS: $fichiers_presents/" . count($fichiers_requis) . "\n"
);
?>