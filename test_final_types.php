<?php
/**
 * TEST FINAL - ONGLET TYPES
 * Test complet de fonctionnement après corrections
 */

echo "<h2>🧪 TEST FINAL - ONGLET TYPES</h2>";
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

// 1. VÉRIFICATION PRÉ-REQUIS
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
    // Continuer les tests avec des données simulées
    $pdo = null;
}

// Test existence types
if ($pdo) {
    try {
        $types_count = $pdo->query("SELECT COUNT(*) FROM master_data WHERE idtype = 1")->fetchColumn();
        test_condition($types_count > 0, "Types disponibles dans la base", "$types_count types trouvés");
        $test_type = $pdo->query("SELECT id, nom FROM master_data WHERE idtype = 1 LIMIT 1")->fetch();
    } catch (Exception $e) {
        test_condition(false, "Types disponibles", $e->getMessage());
        $test_type = null;
    }
} else {
    $types_count = 0;
    $test_type = null;
    test_condition(false, "Types disponibles", "Pas de connexion base de données");
}

// 2. TEST DES APIs INDIVIDUELLEMENT
echo "<h3>2️⃣ TEST DES APIs INDIVIDUELLEMENT</h3>";

// Test API master_data.php (liste)
test_condition(
    function_exists('curl_init'),
    "Extension cURL disponible pour tests HTTP"
);

if (function_exists('curl_init')) {
    try {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'http://localhost:8080/TRESORERIE/api/master_data.php');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Test-Agent/1.0');
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
        test_condition(
            $http_code === 200 && !empty($response),
            "API master_data.php répond (HTTP $http_code)",
            $curl_error ?: "Réponse reçue: " . substr($response, 0, 100) . "..."
        );
        
        if ($http_code === 200) {
            $data = json_decode($response, true);
            test_condition(
                $data !== null && is_array($data),
                "API master_data.php renvoie JSON valide",
                "JSON parse error ou structure invalide"
            );
        }
    } catch (Exception $e) {
        test_condition(false, "API master_data.php", $e->getMessage());
    }
}

// 3. TEST CORRECTIONS AUTOMATIQUES
echo "<h3>3️⃣ TEST CORRECTIONS APPLIQUÉES</h3>";

// Vérifier URLs JavaScript corrigées
if (file_exists('index.php')) {
    $index_content = file_get_contents('index.php');
    $urls_correctes = preg_match_all("/fetch\(['\"']\\.\/api\/master_data[^'\"]*\)/", $index_content);
    $urls_incorrectes = preg_match_all("/fetch\(['\"](?!\\.\/)api\/master_data[^'\"]*\)/", $index_content);
    
    test_condition(
        $urls_incorrectes === 0 && $urls_correctes > 0,
        "URLs JavaScript corrigées dans index.php",
        "$urls_correctes URLs correctes, $urls_incorrectes URLs incorrectes trouvées"
    );
} else {
    test_condition(false, "URLs JavaScript corrigées", "Fichier index.php introuvable");
}

if (file_exists('js/purchases/purchases-data.js')) {
    $js_content = file_get_contents('js/purchases/purchases-data.js');
    $urls_correctes = preg_match_all("/fetch\(['\"']\\.\/api\/master_data[^'\"]*\)/", $js_content);
    $urls_incorrectes = preg_match_all("/fetch\(['\"](?!\\.\/)api\/master_data[^'\"]*\)/", $js_content);
    
    test_condition(
        $urls_incorrectes === 0 && $urls_correctes > 0,
        "URLs JavaScript corrigées dans purchases-data.js",
        "$urls_correctes URLs correctes, $urls_incorrectes URLs incorrectes trouvées"
    );
} else {
    test_condition(false, "URLs JavaScript corrigées", "Fichier purchases-data.js introuvable");
}

// Vérifier UUID handling
if (file_exists('api/master_data_update.php')) {
    $update_content = file_get_contents('api/master_data_update.php');
    $intval_absent = strpos($update_content, 'intval($input[\'id\']') === false;
    $regex_present = strpos($update_content, 'preg_match(\'/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i\'') !== false;
    
    test_condition(
        $intval_absent && $regex_present,
        "UUID handling corrigé dans master_data_update.php",
        "intval() absent: " . ($intval_absent ? 'OUI' : 'NON') . ", regex présent: " . ($regex_present ? 'OUI' : 'NON')
    );
} else {
    test_condition(false, "UUID handling corrigé", "API master_data_update.php introuvable");
}

if (file_exists('api/master_data_delete.php')) {
    $delete_content = file_get_contents('api/master_data_delete.php');
    $intval_absent = strpos($delete_content, 'intval($input[\'id\']') === false;
    $regex_present = strpos($delete_content, 'preg_match(\'/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i\'') !== false;
    
    test_condition(
        $intval_absent && $regex_present,
        "UUID handling corrigé dans master_data_delete.php",
        "intval() absent: " . ($intval_absent ? 'OUI' : 'NON') . ", regex présent: " . ($regex_present ? 'OUI' : 'NON')
    );
} else {
    test_condition(false, "UUID handling corrigé", "API master_data_delete.php introuvable");
}

// 4. SIMULATION REQUÊTES API
echo "<h3>4️⃣ SIMULATION REQUÊTES API</h3>";

// Test simulation modification (sans exécuter)
if ($test_type && file_exists('api/master_data_update.php')) {
    $update_content = file_get_contents('api/master_data_update.php');
    $syntax_ok = (exec("php -l api/master_data_update.php 2>&1", $output, $return_code) === "No syntax errors detected");
    
    test_condition(
        $syntax_ok,
        "API master_data_update.php syntaxe valide",
        implode("\n", $output)
    );
}

// Test simulation suppression (sans exécuter)
if ($test_type && file_exists('api/master_data_delete.php')) {
    $delete_content = file_get_contents('api/master_data_delete.php');
    $syntax_ok = (exec("php -l api/master_data_delete.php 2>&1", $output, $return_code) === "No syntax errors detected");
    
    test_condition(
        $syntax_ok,
        "API master_data_delete.php syntaxe valide",
        implode("\n", $output)
    );
}

// 5. VÉRIFICATION CONFIGURATION
echo "<h3>5️⃣ VÉRIFICATION CONFIGURATION</h3>";

// Test configuration debug
if (file_exists('config/database.php')) {
    $config_content = file_get_contents('config/database.php');
    $debug_active = strpos($config_content, "define('APP_DEBUG', true)") !== false || 
                   strpos($config_content, 'define("APP_DEBUG", true)') !== false;
    
    test_condition(
        !$debug_active,
        "Mode debug désactivé (recommandé production)",
        "Debug activé -可以考虑 désactiver pour production"
    );
}

// Test permissions fichiers
$files_to_check = [
    'index.php' => 'Fichier principal',
    'api/master_data_update.php' => 'API modification',
    'api/master_data_delete.php' => 'API suppression',
    'config/database.php' => 'Configuration base'
];

foreach ($files_to_check as $file => $description) {
    test_condition(
        file_exists($file) && is_readable($file),
        "Fichier $description accessible",
        "Fichier: $file"
    );
}

// 6. RÉSUMÉ FINAL
echo "<h3>6️⃣ RÉSUMÉ FINAL</h3>";

$pourcentage_succes = $tests_total > 0 ? round(($tests_passes / $tests_total) * 100, 1) : 0;

echo "<div class='info'>📊 Résultats des tests: $tests_passes/$tests_total réussis ($pourcentage_succes%)</div>";

if ($pourcentage_succes >= 90) {
    echo "<div class='success'>🎉 EXCELLENT ! Votre système est prêt pour l'onglet Type.</div>";
} elseif ($pourcentage_succes >= 75) {
    echo "<div class='warning'>⚠️ BIEN ! Quelques points d'attention mais l'onglet Type devrait fonctionner.</div>";
} else {
    echo "<div class='error'>❌ PROBLÈMES DÉTECTÉS ! L'onglet Type ne fonctionnera probablement pas.</div>";
}

if (!empty($erreurs_test)) {
    echo "<div class='error'>❌ Problèmes à corriger:</div>";
    foreach ($erreurs_test as $erreur) {
        echo "<div class='error'>   - $erreur</div>";
    }
}

// 7. INSTRUCTIONS DE TEST UTILISATEUR
echo "<h3>7️⃣ INSTRUCTIONS DE TEST UTILISATEUR</h3>";

echo "<div class='info'>🔍 Pour tester manuellement l'onglet Type:</div>";
echo "<div class='info'>1. Démarrez PostgreSQL dans Laragon</div>";
echo "<div class='info'>2. Ouvrez votre navigateur</div>";
echo "<div class='info'>3. Allez à l'onglet \"Types\" (Achat > Types)</div>";
echo "<div class='info'>4. Cliquez \"Modifier\" sur un type</div>";
echo "<div class='info'>5. Modifiez le nom et la description</div>";
echo "<div class='info'>6. Cliquez \"Enregistrer\"</div>";
echo "<div class='info'>7. Vérifiez que la modification s'enregistre</div>";
echo "<div class='info'>8. Testez aussi \"Supprimer\" sur un type</div>";

echo "<hr>";
echo "<div class='info'>📊 Test généré le: " . date('Y-m-d H:i:s') . "</div>";

// Sauvegarder résultats
file_put_contents('test_resultats.txt', 
    "TEST FINAL ONGLET TYPE - " . date('Y-m-d H:i:s') . "\n" .
    str_repeat("=", 50) . "\n" .
    "RÉSULTATS: $tests_passes/$tests_total ($pourcentage_succes%)\n" .
    "ERREURS: " . count($erreurs_test) . "\n" .
    implode("\n", $erreurs_test) . "\n"
);
?>