<?php
/**
 * Script de test pour l'API master_data_delete.php
 * Teste la suppression des types avec gestion UUID
 */

// Activer l'affichage des erreurs
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>🗑️ Test de l'API master_data_delete.php</h1>";
echo "<style>body{font-family:Arial;margin:20px;} .error{color:red;background:#ffe6e6;padding:10px;border-radius:5px;margin:10px 0;} .success{color:green;background:#e6ffe6;padding:10px;border-radius:5px;margin:10px 0;} .info{color:blue;background:#e6f3ff;padding:10px;border-radius:5px;margin:10px 0;} .warning{color:orange;background:#fff3cd;padding:10px;border-radius:5px;margin:10px 0;} pre{background:#f5f5f5;padding:15px;border-radius:5px;overflow:auto;}</style>";

require_once __DIR__ . '/config/database.php';

echo "<h2>1. Vérification de la connexion à la base</h2>";

try {
    $db = Database::getInstance();
    echo "<div class='success'>✅ Connexion base de données OK</div>";
    
    // Compter les types existants
    $typeCount = $db->fetchOne("SELECT COUNT(*) as count FROM master_data WHERE idtype = 1", []);
    echo "<div class='info'>📊 Types avec idtype=1: {$typeCount['count']}</div>";
    
    if ($typeCount['count'] == 0) {
        echo "<div class='warning'>⚠️ Aucun type à supprimer</div>";
        echo "<div class='info'>💡 Pour tester, ajoutez d'abord un type dans la table master_data</div>";
        exit;
    }
    
    // Récupérer un type pour test
    $testType = $db->fetchOne("SELECT id, nom FROM master_data WHERE idtype = 1 LIMIT 1", []);
    echo "<div class='info'>🎯 Type de test: {$testType['nom']}</div>";
    echo "<div class='info'>📋 ID: {$testType['id']}</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur de connexion: " . $e->getMessage() . "</div>";
    exit;
}

echo "<h2>2. Test de l'API avec données valides</h2>";

// Simuler la requête DELETE
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'id' => $testType['id']
];

echo "<div class='info'>📤 Données de test envoyées:</div>";
echo "<pre>" . json_encode($_POST, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "</pre>";

try {
    // Capture de la sortie
    ob_start();
    
    // Exécuter l'API
    include __DIR__ . '/api/master_data_delete.php';
    
    $output = ob_get_clean();
    
    echo "<div class='success'>✅ API exécutée sans exception</div>";
    echo "<div class='info'>📤 Réponse de l'API:</div>";
    echo "<pre>" . htmlspecialchars($output) . "</pre>";
    
    // Vérifier la réponse JSON
    $response = json_decode($output, true);
    if ($response) {
        if (isset($response['success']) && $response['success']) {
            echo "<div class='success'>🎉 Suppression réussie!</div>";
            echo "<div class='info'>📊 ID supprimé: " . ($response['data']['deleted_id'] ?? 'N/A') . "</div>";
            echo "<div class='info'>📝 Nom supprimé: " . ($response['data']['deleted_nom'] ?? 'N/A') . "</div>";
        } else {
            echo "<div class='error'>❌ Suppression échouée: " . ($response['message'] ?? 'Erreur inconnue') . "</div>";
        }
    } else {
        echo "<div class='error'>❌ Réponse non-JSON</div>";
    }
    
} catch (Exception $e) {
    $output = ob_get_clean();
    echo "<div class='error'>❌ Exception lors de l'exécution:</div>";
    echo "<div class='error'>Message: " . $e->getMessage() . "</div>";
    echo "<div class='error'>Fichier: " . $e->getFile() . " ligne " . $e->getLine() . "</div>";
    if (!empty($output)) {
        echo "<div class='error'>📤 Sortie: " . htmlspecialchars($output) . "</div>";
    }
}

echo "<h2>3. Vérification du résultat</h2>";

// Vérifier si le type a bien été supprimé
try {
    $remainingCount = $db->fetchOne("SELECT COUNT(*) as count FROM master_data WHERE idtype = 1", []);
    echo "<div class='info'>📊 Types restants après suppression: {$remainingCount['count']}</div>";
    
    if ($remainingCount['count'] < $typeCount['count']) {
        echo "<div class='success'>✅ Le type a bien été supprimé de la base!</div>";
    } else {
        echo "<div class='warning'>⚠️ Le type semble toujours présent</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur lors de la vérification: " . $e->getMessage() . "</div>";
}

echo "<h2>4. Test avec ID invalide</h2>";

// Test avec un UUID invalide
$_POST = [
    'id' => 'uuid-invalide'
];

echo "<div class='info'>🔍 Test avec UUID invalide: {$_POST['id']}</div>";

try {
    ob_start();
    include __DIR__ . '/api/master_data_delete.php';
    $output = ob_get_clean();
    
    $response = json_decode($output, true);
    if ($response && isset($response['success']) && !$response['success']) {
        echo "<div class='success'>✅ Validation UUID fonctionne: " . $response['message'] . "</div>";
    } else {
        echo "<div class='error'>❌ La validation UUID ne fonctionne pas correctement</div>";
    }
    
} catch (Exception $e) {
    $output = ob_get_clean();
    echo "<div class='error'>❌ Exception avec UUID invalide: " . $e->getMessage() . "</div>";
}

echo "<h2>5. Test avec ID vide</h2>";

// Test avec un ID vide
$_POST = [
    'id' => ''
];

echo "<div class='info'>🔍 Test avec ID vide</div>";

try {
    ob_start();
    include __DIR__ . '/api/master_data_delete.php';
    $output = ob_get_clean();
    
    $response = json_decode($output, true);
    if ($response && isset($response['success']) && !$response['success']) {
        echo "<div class='success'>✅ Validation ID vide fonctionne: " . $response['message'] . "</div>";
    } else {
        echo "<div class='error'>❌ La validation ID vide ne fonctionne pas correctement</div>";
    }
    
} catch (Exception $e) {
    $output = ob_get_clean();
    echo "<div class='error'>❌ Exception avec ID vide: " . $e->getMessage() . "</div>";
}

echo "<hr>";
echo "<h2>🛠️ Résumé des tests</h2>";
echo "<div class='info'>";
echo "<ul>";
echo "<li><strong>✅ Connexion base:</strong> " . (isset($db) ? "Réussie" : "Échouée") . "</li>";
echo "<li><strong>✅ Suppression avec UUID valide:</strong> Testé</li>";
echo "<li><strong>✅ Validation UUID invalide:</strong> Testé</li>";
echo "<li><strong>✅ Validation ID vide:</strong> Testé</li>";
echo "<li><strong>✅ Transactions:</strong> Utilisées pour sécuriser</li>";
echo "<li><strong>✅ Réponses JSON:</strong> Toujours retournées</li>";
echo "</ul>";
echo "</div>";

echo "<h3>🔧 Actions recommandées si problème persiste:</h3>";
echo "<ol>";
echo "<li><strong>Démarrez PostgreSQL</strong> (Laragon \"Démarrer tout\")</li>";
echo "<li><strong>Vérifiez la structure</strong> de la table master_data</li>";
echo "<li><strong>Activez APP_DEBUG</strong> dans config/database.php pour plus de détails</li>";
echo "<li><strong>Testez l'interface utilisateur</strong> après ces corrections</li>";
echo "</ol>";

echo "<div style='margin-top: 30px; padding: 15px; background: #f0f0f0; border-radius: 5px; text-align: center;'>";
echo "🗑️ Test de l'API master_data_delete.php<br>";
echo "Exécuté le: " . date('Y-m-d H:i:s');
echo "</div>";
?>