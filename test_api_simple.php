<?php
/**
 * Fichier de test simple pour l'API Types
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuration de base
define('DB_HOST', 'localhost');
define('DB_PORT', '5432');
define('DB_NAME', 'caisse_regie');
define('DB_USER', 'caisse_user');
define('DB_PASS', ''); // Vide pour le test
define('APP_DEBUG', true);

try {
    echo "<h1>🔍 Test API Types Simplifié</h1>";
    echo "<p>📋 Connexion PostgreSQL...</p>";
    
    $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
    $db = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    echo "<p style='color: green;'>✅ Connexion PostgreSQL réussie</p>";
    
    // Test 1: Vérifier la table
    $sql = "SELECT COUNT(*) as total FROM master_data";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch();
    echo "<p>📊 Total records in master_data: " . $result['total'] . "</p>";
    
    // Test 2: Types (idtype = 1)
    $sql = "SELECT COUNT(*) as total FROM master_data WHERE idtype = 1";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch();
    echo "<p>🏷️ Types (idtype = 1): " . $result['total'] . "</p>";
    
    // Test 3: Récupérer les types
    $sql = "SELECT id, code, nom, description, iconeii, couleur, solde FROM master_data WHERE idtype = 1 ORDER BY nom";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $types = $stmt->fetchAll();
    
    if ($types) {
        echo "<p>📝 Types trouvés :</p>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-bottom: 20px;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>ID</th><th>Code</th><th>Nom</th><th>Solde</th><th>Couleur</th>";
        echo "</tr>";
        foreach ($types as $type) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($type['id']) . "</td>";
            echo "<td>" . htmlspecialchars($type['code']) . "</td>";
            echo "<td>" . htmlspecialchars($type['nom']) . "</td>";
            echo "<td>" . number_format($type['solde'], 2, ',', ' ') . " €</td>";
            echo "<td style='background-color: " . htmlspecialchars($type['couleur']) . "; color: white;'>" . htmlspecialchars($type['couleur']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Test 4: Générer une réponse JSON
        echo "<h3>📤 Réponse JSON de l'API :</h3>";
        echo "<pre style='background: #f5f5f5; padding: 10px; border: 1px solid #ccc; max-height: 300px; overflow-y: auto;'>";
        
        $apiResponse = [
            'success' => true,
            'data' => array_map(function($type) {
                return [
                    'id' => $type['id'],
                    'idtype' => 1,
                    'code' => $type['code'],
                    'nom' => $type['nom'],
                    'description' => $type['description'] ?: '',
                    'iconeii' => $type['iconeii'] ?: 'fas fa-tag',
                    'couleur' => $type['couleur'] ?: '#3B82F6',
                    'solde' => (float)$type['solde'] ?: 0.00,
                    'actif' => true
                ];
            }, $types),
            'total' => count($types),
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        echo json_encode($apiResponse, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        echo "</pre>";
        
    } else {
        echo "<p style='color: orange;'>⚠️ Aucun type trouvé (idtype = 1)</p>";
        echo "<p>💡 Vérifiez que votre table master_data contient des enregistrements avec idtype = 1</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur : " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>🔍 Détails :</p>";
    echo "<pre style='background: #ffe6e6; padding: 10px; border: 1px solid #ff9999;'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    
    // Suggestions
    echo "<h3>💡 Suggestions de résolution :</h3>";
    echo "<ul>";
    echo "<li>Vérifiez que PostgreSQL est démarré</li>";
    echo "<li>Vérifiez les paramètres de connexion (host, port, dbname, user, password)</li>";
    echo "<li>Vérifiez que la table master_data existe</li>";
    echo "<li>Vérifiez qu'il y a des données avec idtype = 1</li>";
    echo "</ul>";
}

echo "<hr>";
echo "<h3>🔧 Actions suivantes :</h3>";
echo "<ul>";
echo "<li><a href='index_test.php'>🏠 Accéder à l'interface de test</a></li>";
echo "<li><a href='maquette_types_fonctionnelle.html'>🎨 Voir la maquette visuelle</a></li>";
echo "<li><a href='test_types_validation.html'>🧪 Outil de validation complet</a></li>";
echo "</ul>";
?>