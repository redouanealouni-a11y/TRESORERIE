<?php
/**
 * Fichier de test pour vérifier la connexion à PostgreSQL
 */

require_once 'config/config.php';
require_once 'includes/helpers.php';
require_once 'classes/Database.php';

echo "<h1>🔍 Test de Connexion à la Base de Données</h1>";

try {
    echo "<p>📋 Configuration :</p>";
    echo "<ul>";
    echo "<li>Host: " . DB_HOST . "</li>";
    echo "<li>Port: " . DB_PORT . "</li>";
    echo "<li>Database: " . DB_NAME . "</li>";
    echo "<li>User: " . DB_USER . "</li>";
    echo "<li>Password: " . (empty(DB_PASS) ? "[Vide]" : "***") . "</li>";
    echo "<li>Debug: " . (APP_DEBUG ? "Activé" : "Désactivé") . "</li>";
    echo "</ul>";

    echo "<p>🔌 Test de connexion...</p>";
    
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db) {
        echo "<p style='color: green;'>✅ Connexion réussie !</p>";
        
        // Test de la requête
        echo "<p>📊 Test de la requête master_data...</p>";
        
        $sql = "SELECT COUNT(*) as total FROM master_data";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        
        echo "<p>📈 Total records in master_data: " . $result['total'] . "</p>";
        
        // Test de la requête pour les types
        $sql_types = "SELECT COUNT(*) as total FROM master_data WHERE idtype = 1";
        $stmt_types = $db->prepare($sql_types);
        $stmt_types->execute();
        $result_types = $stmt_types->fetch();
        
        echo "<p>🏷️ Types (idtype = 1): " . $result_types['total'] . "</p>";
        
        // Récupérer quelques exemples
        $sql_examples = "SELECT id, code, nom, solde FROM master_data WHERE idtype = 1 LIMIT 3";
        $stmt_examples = $db->prepare($sql_examples);
        $stmt_examples->execute();
        $examples = $stmt_examples->fetchAll();
        
        if ($examples) {
            echo "<p>📝 Exemples de types :</p>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Code</th><th>Nom</th><th>Solde</th></tr>";
            foreach ($examples as $example) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($example['id']) . "</td>";
                echo "<td>" . htmlspecialchars($example['code']) . "</td>";
                echo "<td>" . htmlspecialchars($example['nom']) . "</td>";
                echo "<td>" . $example['solde'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: orange;'>⚠️ Aucun type trouvé (idtype = 1)</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Échec de la connexion</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>🔍 Stack trace :</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "<hr>";
echo "<p><a href='api/master_data.php'>🧪 Tester l'API master_data.php</a></p>";
echo "<p><a href='test_types_validation.html'>🔍 Test complet de l'API Types</a></p>";
?>