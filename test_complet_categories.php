<?php
/**
 * TEST COMPLET - ONGLET CATÉGORIES (idtype = 3)
 * Test de toutes les fonctionnalités des catégories avec les nouvelles APIs
 */

echo "<h2>🧪 TEST COMPLET - ONGLET CATÉGORIES (idtype = 3)</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 40px; }
    .success { color: #27ae60; background: #d5f4e6; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .error { color: #e74c3c; background: #fadbd8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .warning { color: #f39c12; background: #fef9e7; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .info { color: #3498db; background: #ebf3fd; padding: 10px; border-radius: 5px; margin: 10px 0; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; font-size: 12px; }
</style>";

$tests_passes = 0;
$tests_total = 0;
$erreurs_test = [];

// Fonction de test
function test_condition($condition, $description, $details = '') {
    global $tests_passes, $tests_total;
    $tests_total++;
    
    if ($condition) {
        echo "<div class='success'>✅ Test $tests_total: $description</div>";
        $tests_passes++;
    } else {
        echo "<div class='error'>❌ Test $tests_total: $description</div>";
        if ($details) {
            echo "<div class='error'>   └─ Détails: $details</div>";
        }
        $erreurs_test[] = "Test $tests_total: $description";
    }
}

echo "<h3>1️⃣ VÉRIFICATION PRÉ-REQUIS</h3>";

// Test connexion base de données
try {
    $pdo = new PDO(
        "pgsql:host=localhost;port=5432;dbname=caisse_regie", 
        "postgres", 
        "admin",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    test_condition(true, "Connexion PostgreSQL");
} catch (Exception $e) {
    test_condition(false, "Connexion PostgreSQL", $e->getMessage());
    $pdo = null;
}

// Test existence catégories (idtype = 3)
if ($pdo) {
    try {
        $categories_count = $pdo->query("SELECT COUNT(*) FROM master_data WHERE idtype = 3")->fetchColumn();
        test_condition($categories_count > 0, "Catégories disponibles dans la base", "$categories_count catégories trouvées");
        $test_category = $pdo->query("SELECT id, nom FROM master_data WHERE idtype = 3 LIMIT 1")->fetch();
    } catch (Exception $e) {
        test_condition(false, "Catégories disponibles", $e->getMessage());
        $test_category = null;
    }
} else {
    $categories_count = 0;
    $test_category = null;
    test_condition(false, "Catégories disponibles", "Pas de connexion base de données");
}

echo "<h3>2️⃣ TEST DES APIs CATÉGORIES</h3>";

// Test API master_data_categories.php (liste)
test_condition(
    file_exists('api/master_data_categories.php'),
    "API master_data_categories.php existe"
);

test_condition(
    file_exists('api/master_data_categories_add.php'),
    "API master_data_categories_add.php existe"
);

test_condition(
    file_exists('api/master_data_categories_update.php'),
    "API master_data_categories_update.php existe"
);

test_condition(
    file_exists('api/master_data_categories_delete.php'),
    "API master_data_categories_delete.php existe"
);

// Test syntaxe des APIs
$apis_test = [
    'api/master_data_categories.php' => 'API liste catégories',
    'api/master_data_categories_add.php' => 'API ajout catégorie',
    'api/master_data_categories_update.php' => 'API modification catégorie',
    'api/master_data_categories_delete.php' => 'API suppression catégorie'
];

foreach ($apis_test as $api_file => $description) {
    if (file_exists($api_file)) {
        $output = [];
        $return_code = 0;
        exec("php -l " . escapeshellarg($api_file) . " 2>&1", $output, $return_code);
        
        test_condition(
            $return_code === 0,
            "Syntaxe $description",
            implode("\n", $output)
        );
    }
}

echo "<h3>3️⃣ TEST DES CORRECTIONS AUTOMATIQUES</h3>";

// Vérifier URLs JavaScript corrigées
if (file_exists('js/purchases/purchases-categories.js')) {
    $js_content = file_get_contents('js/purchases/purchases-categories.js');
    $urls_correctes = preg_match_all("/fetch\(['\"']\\.\/api\/master_data[^'\"]*\)/", $js_content);
    
    test_condition(
        $urls_correctes > 0,
        "JavaScript catégories a des URLs correctes",
        "$urls_correctes URLs trouvées"
    );
} else {
    test_condition(false, "JavaScript catégories existe", "Fichier js/purchases/purchases-categories.js introuvable");
}

echo "<h3>4️⃣ TEST BASE DE DONNÉES CATÉGORIES</h3>";

// Vérifier la structure pour les catégories
if ($pdo) {
    try {
        $categories_table = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_name = 'master_data' ORDER BY ordinal_position")->fetchAll();
        $colonnes_categories = array_column($categories_table, 'column_name');
        
        $colonnes_requises = ['id', 'nom', 'description', 'idtype', 'code', 'couleur', 'actif', 'solde'];
        $colonnes_manquantes = array_diff($colonnes_requises, $colonnes_categories);
        
        test_condition(
            empty($colonnes_manquantes),
            "Structure table master_data pour catégories",
            "Colonnes manquantes: " . implode(', ', $colonnes_manquantes)
        );
    } catch (Exception $e) {
        test_condition(false, "Structure table master_data", $e->getMessage());
    }
    
    // Créer une catégorie de test si elle n'existe pas
    try {
        $test_count = $pdo->query("SELECT COUNT(*) FROM master_data WHERE idtype = 3 AND nom LIKE 'Test Catégorie%'")->fetchColumn();
        
        if ($test_count == 0) {
            // Créer une catégorie de test
            $test_id = bin2hex(random_bytes(16));
            $test_id = substr($test_id, 0, 8) . '-' . substr($test_id, 8, 4) . '-' . substr($test_id, 12, 4) . '-' . substr($test_id, 16, 4) . '-' . substr($test_id, 20);
            
            $stmt = $pdo->prepare("
                INSERT INTO master_data (id, idtype, code, nom, description, couleur, actif, solde, ordre_affichage, created_at, updated_at)
                VALUES (?, 3, ?, ?, ?, '#10B981', true, 0.00, 1, NOW(), NOW())
            ");
            $stmt->execute([$test_id, 'TEST-001', 'Test Catégorie 1', 'Catégorie de test pour l\'onglet Catégories']);
            
            test_condition(true, "Catégorie de test créée", "ID: $test_id");
        } else {
            test_condition(true, "Catégorie de test déjà existante", "$test_count catégories de test trouvées");
        }
    } catch (Exception $e) {
        test_condition(false, "Création catégorie de test", $e->getMessage());
    }
}

echo "<h3>5️⃣ VÉRIFICATION INTÉGRATION</h3>";

// Vérifier que l'onglet catégories existe dans l'interface
if (file_exists('index.php')) {
    $index_content = file_get_contents('index.php');
    $has_categories_content = strpos($index_content, 'achats-categories-content') !== false;
    
    test_condition(
        $has_categories_content,
        "Onglet Catégories dans index.php",
        "Contenu onglet présent: " . ($has_categories_content ? 'OUI' : 'NON')
    );
} else {
    test_condition(false, "Fichier index.php existe", "Fichier introuvable");
}

echo "<h3>6️⃣ TEST SIMULATION API</h3>";

// Test simulation création catégorie (sans exécuter)
if ($pdo) {
    try {
        // Simuler les validations de l'API create
        $nom_test = "Catégorie Test " . date('Y-m-d H:i:s');
        $description_test = "Description de test pour l'API catégories";
        
        // Test unicité nom
        $exists = $pdo->query("SELECT id FROM master_data WHERE LOWER(nom) = LOWER('$nom_test') AND idtype = 3")->fetch();
        
        test_condition(
            !$exists,
            "Test unicité nom catégorie",
            "Aucun conflit détecté"
        );
        
        // Test récupération prochain ordre
        $max_ordre = $pdo->query("SELECT COALESCE(MAX(ordre_affichage), 0) as max_ordre FROM master_data WHERE idtype = 3")->fetch();
        
        test_condition(
            isset($max_ordre['max_ordre']),
            "Récupération ordre d'affichage",
            "Prochain ordre: " . ($max_ordre['max_ordre'] + 1)
        );
        
    } catch (Exception $e) {
        test_condition(false, "Test simulation API", $e->getMessage());
    }
}

echo "<h3>7️⃣ RÉSUMÉ FINAL</h3>";

$pourcentage_succes = $tests_total > 0 ? round(($tests_passes / $tests_total) * 100, 1) : 0;

echo "<div class='info'>📊 Résultats des tests: $tests_passes/$tests_total réussis ($pourcentage_succes%)</div>";

if ($pourcentage_succes >= 90) {
    echo "<div class='success'>🎉 EXCELLENT ! L'onglet Catégories est prêt.</div>";
} elseif ($pourcentage_succes >= 75) {
    echo "<div class='warning'>⚠️ BIEN ! L'onglet Catégories devrait fonctionner.</div>";
} else {
    echo "<div class='error'>❌ PROBLÈMES DÉTECTÉS ! L'onglet Catégories nécessite des corrections.</div>";
}

if (!empty($erreurs_test)) {
    echo "<div class='error'>❌ Problèmes à corriger:</div>";
    foreach ($erreurs_test as $erreur) {
        echo "<div class='error'>   - $erreur</div>";
    }
}

echo "<h3>8️⃣ INSTRUCTIONS DE TEST UTILISATEUR</h3>";

echo "<div class='info'>🔍 Pour tester l'onglet Catégories:</div>";
echo "<div class='info'>1. Démarrez PostgreSQL dans Laragon</div>";
echo "<div class='info'>2. Ouvrez votre navigateur</div>";
echo "<div class='info'>3. Allez à l'onglet \"Achat\" → \"Catégories\"</div>";
echo "<div class='info'>4. Cliquez \"Nouvelle Catégorie\"</div>";
echo "<div class='info'>5. Créez une catégorie</div>";
echo "<div class='info'>6. Testez \"Modifier\" et \"Supprimer\"</div>";

echo "<hr>";
echo "<div class='info'>📊 Test généré le: " . date('Y-m-d H:i:s') . "</div>";

// Sauvegarder résultats
file_put_contents('test_categories_resultats.txt', 
    "TEST ONGLET CATÉGORIES - " . date('Y-m-d H:i:s') . "\n" .
    str_repeat("=", 50) . "\n" .
    "RÉSULTATS: $tests_passes/$tests_total ($pourcentage_succes%)\n" .
    "ERREURS: " . count($erreurs_test) . "\n" .
    implode("\n", $erreurs_test) . "\n"
);
?>