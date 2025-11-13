<?php
/**
 * Script de test pour appeler directement l'API master_data_update.php
 * Cela permet de tester l'API sans passer par le JavaScript
 */

// Activer l'affichage des erreurs
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>🧪 Test direct de master_data_update.php</h1>";
echo "<style>body{font-family:Arial;margin:20px;} .error{color:red;background:#ffe6e6;padding:10px;border-radius:5px;margin:10px 0;} .success{color:green;background:#e6ffe6;padding:10px;border-radius:5px;margin:10px 0;} .info{color:blue;background:#e6f3ff;padding:10px;border-radius:5px;margin:10px 0;} pre{background:#f5f5f5;padding:15px;border-radius:5px;overflow:auto;}</style>";

// Simuler un appel POST avec des données valides
echo "<h2>1. Préparation des données de test</h2>";

require_once __DIR__ . '/config/database.php';

try {
    $db = Database::getInstance();
    echo "<div class='success'>✅ Connexion base de données OK</div>";
    
    // Trouver un type existant
    $firstType = $db->fetchOne("SELECT id, nom, description FROM master_data WHERE idtype = 1 LIMIT 1", []);
    
    if (!$firstType) {
        echo "<div class='error'>❌ Aucun type trouvé avec idtype = 1</div>";
        echo "<div class='info'>💡 <strong>Solution:</strong> Ajoutez d'abord un type dans la table master_data</div>";
        exit;
    }
    
    echo "<div class='success'>✅ Type trouvé: {$firstType['nom']}</div>";
    echo "<div class='info'>📋 ID: {$firstType['id']}</div>";
    
    // Préparer les données de test
    $testData = [
        'id' => $firstType['id'],
        'nom' => $firstType['nom'] . ' (TEST MODIFICATION)',
        'description' => 'Modification de test - ' . date('Y-m-d H:i:s')
    ];
    
    echo "<h2>2. Données de test préparées</h2>";
    echo "<pre>";
    echo json_encode($testData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    echo "</pre>";
    
    // Simuler la requête POST
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = $testData;
    
    echo "<h2>3. Exécution de l'API</h2>";
    echo "<div class='info'>⏳ Exécution de master_data_update.php...</div>";
    
    // Capturer la sortie
    ob_start();
    
    // Début du test avec gestion d'erreur
    try {
        // Inclure le fichier API
        include __DIR__ . '/api/master_data_update.php';
        
        // Si on arrive ici, l'API s'est exécutée sans exception
        $output = ob_get_clean();
        
        echo "<div class='success'>✅ API exécutée avec succès</div>";
        echo "<div class='info'>📤 <strong>Réponse de l'API:</strong></div>";
        echo "<pre>" . htmlspecialchars($output) . "</pre>";
        
        // Vérifier si c'est du JSON valide
        $jsonResponse = json_decode($output, true);
        if ($jsonResponse) {
            echo "<div class='success'>✅ Réponse JSON valide</div>";
            if (isset($jsonResponse['success']) && $jsonResponse['success']) {
                echo "<div class='success'>🎉 Modification réussie!</div>";
            } else {
                echo "<div class='error'>❌ Modification échouée: " . ($jsonResponse['message'] ?? 'Erreur inconnue') . "</div>";
            }
        } else {
            echo "<div class='error'>❌ Réponse non-JSON ou invalide</div>";
        }
        
    } catch (Exception $e) {
        $output = ob_get_clean();
        echo "<div class='error'>❌ <strong>Exception lors de l'exécution:</strong></div>";
        echo "<div class='error'>Message: " . htmlspecialchars($e->getMessage()) . "</div>";
        echo "<div class='error'>Fichier: " . htmlspecialchars($e->getFile()) . " ligne " . $e->getLine() . "</div>";
        echo "<div class='error'>Stack trace:<br><pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre></div>";
        
        if (!empty($output)) {
            echo "<div class='error'>📤 <strong>Sortie capturée:</strong></div>";
            echo "<pre>" . htmlspecialchars($output) . "</pre>";
        }
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ <strong>Erreur lors de la préparation:</strong></div>";
    echo "<div class='error'>Message: " . htmlspecialchars($e->getMessage()) . "</div>";
}

echo "<hr>";
echo "<h2>🛠️ Actions recommandées basées sur le résultat</h2>";
echo "<div class='info'>";
echo "<ul>";
echo "<li><strong>Si l'API fonctionne:</strong> Le problème vient du JavaScript côté client</li>";
echo "<li><strong>Si erreur de connexion:</strong> PostgreSQL n'est pas démarré</li>";
echo "<li><strong>Si erreur SQL:</strong> Vérifiez la structure de la table master_data</li>";
echo "<li><strong>Si erreur de fonction:</strong> Les helpers ne sont pas définis correctement</li>";
echo "</ul>";
echo "</div>";

echo "<h3>🔍 Pour déboguer côté client (navigateur):</h3>";
echo "<ol>";
echo "<li>Ouvrez les outils développeur (F12)</li>";
echo "<li>Allez dans l'onglet Console</li>";
echo "<li>Cliquez sur 'Modifier' sur un type</li>";
echo "<li>Regardez les erreurs affichées en rouge</li>";
echo "<li>Allez dans l'onglet Network/Réseau</li>";
echo "<li>Cliquez sur la requête POST vers master_data_update.php</li>";
echo "<li>Regardez la réponse dans l'onglet Response</li>";
echo "</ol>";

echo "<div style='margin-top: 30px; padding: 15px; background: #f0f0f0; border-radius: 5px; text-align: center;'>";
echo "🧪 Test direct de l'API master_data_update.php<br>";
echo "Exécuté le: " . date('Y-m-d H:i:s');
echo "</div>";
?>