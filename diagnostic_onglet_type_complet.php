<?php
/**
 * DIAGNOSTIC COMPLET - ONGLET TYPES
 * Diagnostic des problèmes persistants avec l'onglet Type
 */

echo "<h2>🔍 DIAGNOSTIC COMPLET - ONGLET TYPE</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 40px; }
    .success { color: #27ae60; background: #d5f4e6; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .error { color: #e74c3c; background: #fadbd8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .warning { color: #f39c12; background: #fef9e7; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .info { color: #3498db; background: #ebf3fd; padding: 10px; border-radius: 5px; margin: 10px 0; }
    pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
</style>";

$problemes = [];
$corrections = [];

// 1. TEST CONNEXION BASE DE DONNÉES
echo "<h3>1️⃣ TEST CONNEXION BASE DE DONNÉES</h3>";
try {
    $pdo = new PDO(
        "pgsql:host=localhost;port=5432;dbname=caisse_regie", 
        "postgres", 
        "admin",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "<div class='success'>✅ Connexion PostgreSQL RÉUSSIE</div>";
} catch (Exception $e) {
    echo "<div class='error'>❌ ERREUR connexion PostgreSQL: " . $e->getMessage() . "</div>";
    $problemes[] = "PostgreSQL non accessible";
}

// 2. VÉRIFICATION TABLES ET STRUCTURE
echo "<h3>2️⃣ VÉRIFICATION TABLES ET STRUCTURE</h3>";
try {
    $tables = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public'")->fetchAll();
    $tables_existantes = array_column($tables, 'table_name');
    
    echo "<div class='info'>Tables disponibles: " . implode(', ', $tables_existantes) . "</div>";
    
    if (in_array('master_data', $tables_existantes)) {
        echo "<div class='success'>✅ Table master_data existe</div>";
        
        // Vérifier structure
        $columns = $pdo->query("SELECT column_name, data_type FROM information_schema.columns WHERE table_name = 'master_data' ORDER BY ordinal_position")->fetchAll();
        $colonnes = array_column($columns, 'column_name');
        
        $colonnes_requises = ['id', 'nom', 'description', 'idtype'];
        $colonnes_manquantes = array_diff($colonnes_requises, $colonnes);
        
        if (empty($colonnes_manquantes)) {
            echo "<div class='success'>✅ Colonnes requises présentes: " . implode(', ', $colonnes_requises) . "</div>";
        } else {
            echo "<div class='error'>❌ Colonnes manquantes: " . implode(', ', $colonnes_manquantes) . "</div>";
            $problemes[] = "Structure de table incomplète";
        }
        
        // Vérifier types
        $types_types = $pdo->query("SELECT DISTINCT idtype FROM master_data WHERE idtype = 1 LIMIT 5")->fetchAll();
        if (!empty($types_types)) {
            echo "<div class='success'>✅ Types avec idtype=1 trouvés: " . count($types_types) . " enregistrements</div>";
        } else {
            echo "<div class='warning'>⚠️ Aucun type avec idtype=1 trouvé</div>";
        }
        
    } else {
        echo "<div class='error'>❌ Table master_data n'existe pas</div>";
        $problemes[] = "Table master_data manquante";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ ERREUR vérification structure: " . $e->getMessage() . "</div>";
    $problemes[] = "Erreur structure database";
}

// 3. VÉRIFICATION FICHIERS API
echo "<h3>3️⃣ VÉRIFICATION FICHIERS API</h3>";
$api_files = [
    'api/master_data_update.php' => 'Modification types',
    'api/master_data_delete.php' => 'Suppression types', 
    'api/master_data.php' => 'Liste types',
    'api/master_data_add.php' => 'Ajout types'
];

foreach ($api_files as $file => $description) {
    if (file_exists($file)) {
        echo "<div class='success'>✅ $file ($description) - Existe</div>";
        
        // Vérifier permissions lecture
        if (is_readable($file)) {
            echo "<div class='success'>   └─ Permissions lecture: OK</div>";
        } else {
            echo "<div class='error'>   └─ Permissions lecture: ERREUR</div>";
            $problemes[] = "Permissions fichier API";
        }
        
        // Vérifier syntaxe PHP basique
        $content = file_get_contents($file);
        if (strpos($content, '<?php') === false) {
            echo "<div class='error'>   └─ Tag PHP manquant</div>";
            $problemes[] = "Syntaxe PHP API";
        }
        
    } else {
        echo "<div class='error'>❌ $file ($description) - MANQUANT</div>";
        $problemes[] = "Fichier API manquant: $file";
    }
}

// 4. VÉRIFICATION URLs JAVASCRIPT
echo "<h3>4️⃣ VÉRIFICATION URLs JAVASCRIPT</h3>";

$index_content = file_get_contents('index.php');
$js_content = file_get_contents('js/purchases/purchases-data.js');

$urls_problematiques = [];
$urls_correctes = [];

// Chercher les URLs malformées
if (preg_match_all("/fetch\(['\"](?!\\.\/)api\/master_data[^'\"]*\)/", $index_content, $matches)) {
    $urls_problematiques = array_merge($urls_problematiques, $matches[0]);
}

if (preg_match_all("/fetch\(['\"](?!\\.\/)api\/master_data[^'\"]*\)/", $js_content, $matches)) {
    $urls_problematiques = array_merge($urls_problematiques, $matches[0]);
}

// Chercher les URLs correctes  
if (preg_match_all("/fetch\(['\"']\\.\/api\/master_data[^'\"]*\)/", $index_content . $js_content, $matches)) {
    $urls_correctes = array_merge($urls_correctes, $matches[0]);
}

if (!empty($urls_problematiques)) {
    echo "<div class='error'>❌ URLs malformées trouvées:</div>";
    foreach ($urls_problematiques as $url) {
        echo "<div class='error'>   - $url</div>";
        $problemes[] = "URL JavaScript malformée: $url";
    }
} else {
    echo "<div class='success'>✅ Aucune URL malformée détectée</div>";
}

if (!empty($urls_correctes)) {
    echo "<div class='success'>✅ URLs correctes trouvées:</div>";
    foreach ($urls_correctes as $url) {
        echo "<div class='success'>   - $url</div>";
    }
}

// 5. VÉRIFICATION UUID HANDLING
echo "<h3>5️⃣ VÉRIFICATION UUID HANDLING</h3>";

$update_content = file_get_contents('api/master_data_update.php');
$delete_content = file_get_contents('api/master_data_delete.php');

$uuid_problemes = [];

// Vérifier absence d'intval() 
if (strpos($update_content, 'intval($input[\'id\']') !== false) {
    $uuid_problemes[] = "master_data_update.php utilise encore intval()";
}

if (strpos($delete_content, 'intval($input[\'id\']') !== false) {
    $uuid_problemes[] = "master_data_delete.php utilise encore intval()";
}

// Vérifier présence regex UUID
if (strpos($update_content, 'preg_match(\'/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i\'') === false) {
    $uuid_problemes[] = "master_data_update.php n'a pas validation UUID regex";
}

if (strpos($delete_content, 'preg_match(\'/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i\'') === false) {
    $uuid_problemes[] = "master_data_delete.php n'a pas validation UUID regex";
}

if (empty($uuid_problemes)) {
    echo "<div class='success'>✅ UUID handling correct dans les APIs</div>";
} else {
    echo "<div class='error'>❌ Problèmes UUID détectés:</div>";
    foreach ($uuid_problemes as $probleme) {
        echo "<div class='error'>   - $probleme</div>";
        $problemes[] = $probleme;
    }
}

// 6. TEST DES APIs DIRECTEMENT
echo "<h3>6️⃣ TEST DES APIs DIRECTEMENT</h3>";

// Test API liste types
echo "<h4>Test API master_data.php (liste)</h4>";
try {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'http://localhost:8080/TRESORERIE/api/master_data.php');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code === 200) {
        $data = json_decode($response, true);
        if ($data !== null && isset($data['success'])) {
            echo "<div class='success'>✅ API master_data.php fonctionne (HTTP $http_code)</div>";
        } else {
            echo "<div class='warning'>⚠️ API master_data.php répond mais JSON invalide (HTTP $http_code)</div>";
            $problemes[] = "API master_data.php JSON invalide";
        }
    } else {
        echo "<div class='error'>❌ API master_data.php échoue (HTTP $http_code)</div>";
        $problemes[] = "API master_data.php HTTP $http_code";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur test API master_data.php: " . $e->getMessage() . "</div>";
    $problemes[] = "Erreur connexion API";
}

// 7. SYNTHÈSE DES PROBLÈMES
echo "<h3>7️⃣ SYNTHÈSE DES PROBLÈMES</h3>";
if (empty($problemes)) {
    echo "<div class='success'>🎉 AUCUN PROBLÈME DÉTECTÉ ! L'onglet Type devrait fonctionner.</div>";
    echo "<div class='info'>Si vous avez encore des erreurs, please vérifiez:</div>";
    echo "<div class='info'>- Cache navigateur (Ctrl+F5)</div>";
    echo "<div class='info'>- Console développeur (F12)</div>";
    echo "<div class='info'>- Logs serveur PHP/PostgreSQL</div>";
} else {
    echo "<div class='error'>❌ PROBLÈMES DÉTECTÉS (" . count($problemes) . "):</div>";
    foreach ($problemes as $i => $probleme) {
        echo "<div class='error'>" . ($i + 1) . ". $probleme</div>";
    }
}

// 8. ACTIONS CORRECTIVES
echo "<h3>8️⃣ ACTIONS CORRECTIVES</h3>";
if (!empty($problemes)) {
    echo "<div class='info'>Pour corriger les problèmes détectés:</div>";
    
    echo "<h4>Corrections automatiques disponibles:</h4>";
    
    // Proposer corrections URLs
    if (!empty($urls_problematiques)) {
        echo "<div class='warning'>URLs malformées détectées</div>";
        echo "<div class='info'>Les URLs doivent commencer par './' au lieu de juste 'api/'</div>";
        $corrections[] = "Corriger URLs JavaScript";
    }
    
    // Proposer corrections UUID
    if (!empty($uuid_problemes)) {
        echo "<div class='warning'>UUID handling incorrect</div>";
        echo "<div class='info'>Remplacer intval() par validation regex UUID</div>";
        $corrections[] = "Corriger UUID handling APIs";
    }
    
    // Proposer corrections base
    if (in_array("PostgreSQL non accessible", $problemes)) {
        echo "<div class='warning'>PostgreSQL non accessible</div>";
        echo "<div class='info'>Démarrer PostgreSQL dans Laragon ou Windows Services</div>";
        $corrections[] = "Démarrer PostgreSQL";
    }
}

echo "<hr>";
echo "<div class='info'>📊 Ce diagnostic généré le: " . date('Y-m-d H:i:s') . "</div>";

// Sauvegarder diagnostic
file_put_contents('diagnostic_resultat.txt', 
    "DIAGNOSTIC ONGLET TYPE - " . date('Y-m-d H:i:s') . "\n" .
    str_repeat("=", 50) . "\n" .
    "PROBLÈMES: " . count($problemes) . "\n" .
    implode("\n", $problemes) . "\n" .
    str_repeat("=", 50) . "\n" .
    "URLs MALFORMÉES: " . count($urls_problematiques) . "\n" .
    implode("\n", $urls_problematiques) . "\n"
);
?>