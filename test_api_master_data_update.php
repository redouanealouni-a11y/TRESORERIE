<?php
/**
 * Script de test pour diagnostiquer l'erreur 500 de master_data_update.php
 * Exécutez ce script via navigateur pour identifier le problème exact
 */

// Activer l'affichage des erreurs pour le diagnostic
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Inclure la configuration
require_once __DIR__ . '/config/database.php';

echo "<!DOCTYPE html>";
echo "<html><head><title>🧪 Diagnostic API master_data_update</title>";
echo "<style>body{font-family:Arial;margin:20px;} .error{color:red;background:#ffe6e6;padding:10px;border-radius:5px;margin:10px 0;} .success{color:green;background:#e6ffe6;padding:10px;border-radius:5px;margin:10px 0;} .info{color:blue;background:#e6f3ff;padding:10px;border-radius:5px;margin:10px 0;} pre{background:#f5f5f5;padding:15px;border-radius:5px;overflow:auto;}</style>";
echo "</head><body>";

echo "<h1>🔍 Diagnostic API master_data_update.php</h1>";
echo "<hr>";

// Test 1: Inclure et tester directement l'API
echo "<h2>1. Test d'inclusion directe de l'API</h2>";

try {
    // Simuler les données POST
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = [
        'id' => '550e8400-e29b-41d4-a716-446655440000',
        'nom' => 'Test Type',
        'description' => 'Description de test'
    ];
    
    // Capturer toute sortie
    ob_start();
    
    // Essayer d'inclure l'API (mais pas l'exécuter complètement)
    echo "<div class='info'>📝 Test avec données simulées :</div>";
    echo "<pre>";
    echo "ID: {$_POST['id']}\n";
    echo "Nom: {$_POST['nom']}\n";
    echo "Description: {$_POST['description']}\n";
    echo "</pre>";
    
    // Tester la connexion à la base d'abord
    $db = Database::getInstance();
    echo "<div class='success'>✅ Connexion base de données OK</div>";
    
    // Tester la requête de vérification
    $testType = $db->fetchOne(
        "SELECT COUNT(*) as count FROM master_data WHERE idtype = 1",
        []
    );
    echo "<div class='success'>✅ Types disponibles: " . $testType['count'] . "</div>";
    
    // Tester avec un UUID réel s'il y en a
    if ($testType['count'] > 0) {
        $firstType = $db->fetchOne(
            "SELECT id FROM master_data WHERE idtype = 1 LIMIT 1",
            []
        );
        
        echo "<div class='info'>🔧 Test avec vrai UUID: {$firstType['id']}</div>";
        
        $_POST['id'] = $firstType['id'];
        $_POST['nom'] = 'Test_Modification_' . time();
        $_POST['description'] = 'Test modification - ' . date('Y-m-d H:i:s');
        
        echo "<div class='info'>📝 Nouvelles données de test :</div>";
        echo "<pre>";
        echo "ID: {$_POST['id']}\n";
        echo "Nom: {$_POST['nom']}\n";
        echo "Description: {$_POST['description']}\n";
        echo "</pre>";
        
        // Test d'UPDATE manuel pour vérifier si ça marche
        $stmt = $db->query(
            "UPDATE master_data SET nom = ?, updated_at = NOW() WHERE id = ? AND idtype = 1",
            [$_POST['nom'], $_POST['id']]
        );
        
        $affected = $stmt->rowCount();
        if ($affected > 0) {
            echo "<div class='success'>✅ UPDATE manuel réussi ({$affected} ligne affectée)</div>";
        } else {
            echo "<div class='error'>❌ UPDATE manuel échoué (0 ligne affectée)</div>";
        }
        
        // Remettre l'ancien nom
        $db->query(
            "UPDATE master_data SET nom = 'Type Test' WHERE id = ? AND idtype = 1",
            [$_POST['id']]
        );
        
    } else {
        echo "<div class='error'>❌ Aucun type trouvé dans master_data avec idtype=1</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ <strong>Erreur lors des tests:</strong><br>";
    echo htmlspecialchars($e->getMessage()) . "</div>";
    echo "<div class='error'>Stack trace:<br><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre></div>";
}

echo "<hr>";

// Test 2: Analyser le code de l'API directement
echo "<h2>2. Analyse du code de l'API</h2>";

$apiFile = __DIR__ . '/api/master_data_update.php';
if (file_exists($apiFile)) {
    echo "<div class='success'>✅ Fichier API trouvé: {$apiFile}</div>";
    
    // Lire les premières lignes pour vérifier
    $lines = file($apiFile);
    echo "<div class='info'>📄 Premières lignes du fichier:</div>";
    echo "<pre>";
    for ($i = 0; $i < min(20, count($lines)); $i++) {
        echo sprintf("%2d: %s", $i + 1, $lines[$i]);
    }
    echo "</pre>";
    
} else {
    echo "<div class='error'>❌ Fichier API non trouvé: {$apiFile}</div>";
}

echo "<hr>";

// Test 3: Vérifier les fonctions helpers
echo "<h2>3. Test des fonctions helpers</h2>";

try {
    // Tester si les fonctions handleError et jsonResponse existent
    if (function_exists('handleError')) {
        echo "<div class='success'>✅ Fonction handleError existe</div>";
    } else {
        echo "<div class='error'>❌ Fonction handleError n'existe pas</div>";
    }
    
    if (function_exists('jsonResponse')) {
        echo "<div class='success'>✅ Fonction jsonResponse existe</div>";
    } else {
        echo "<div class='error'>❌ Fonction jsonResponse n'existe pas</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur lors du test des fonctions: " . $e->getMessage() . "</div>";
}

echo "<hr>";

// Test 4: Configuration de debug
echo "<h2>4. Configuration et debug</h2>";

echo "<div class='info'>📋 <strong>Configuration actuelle:</strong></div>";
echo "<ul>";
echo "<li><strong>APP_DEBUG:</strong> " . (defined('APP_DEBUG') ? (APP_DEBUG ? 'true' : 'false') : 'non définie') . "</li>";
echo "<li><strong>DB_HOST:</strong> " . (defined('DB_HOST') ? DB_HOST : 'non définie') . "</li>";
echo "<li><strong>DB_NAME:</strong> " . (defined('DB_NAME') ? DB_NAME : 'non définie') . "</li>";
echo "<li><strong>DB_USER:</strong> " . (defined('DB_USER') ? DB_USER : 'non définie') . "</li>";
echo "<li><strong>Affichage erreurs:</strong> " . ini_get('display_errors') . "</li>";
echo "</ul>";

echo "<hr>";

// Instructions finales
echo "<h2>🛠️ Actions recommandées</h2>";
echo "<div class='info'>";
echo "<ol>";
echo "<li><strong>Si PostgreSQL n'est pas démarré:</strong> Démarrez le service PostgreSQL</li>";
echo "<li><strong>Si base inexistante:</strong> Créez la base 'caisse_regie'</li>";
echo "<li><strong>Si table inexistante:</strong> Créez la table 'master_data'</li>";
echo "<li><strong>Pour déboguer l'API:</strong> Activez APP_DEBUG dans config/database.php</li>";
echo "<li><strong>Test direct:</strong> Appelez l'API avec un outil comme Postman ou curl</li>";
echo "</ol>";
echo "</div>";

echo "<h3>🔧 Test direct avec curl (dans un terminal):</h3>";
echo "<pre>curl -X POST http://localhost:8080/TRESORERIE/api/master_data_update.php \\";
echo "\n  -H 'Content-Type: application/json' \\";
echo "\n  -d '{\"id\":\"550e8400-e29b-41d4-a716-446655440000\",\"nom\":\"Test\",\"description\":\"Description\"}'</pre>";

echo "<div style='margin-top: 30px; padding: 15px; background: #f0f0f0; border-radius: 5px; text-align: center;'>";
echo "🧪 Script de diagnostic pour master_data_update.php<br>";
echo "Exécuté le: " . date('Y-m-d H:i:s');
echo "</div>";

echo "</body></html>";
?>