<?php
/**
 * SCRIPT DE TEST POUR L'ONGLET CATÉGORIES
 * Teste les APIs et l'insertion de données
 */

echo "<h1>🧪 Test de l'onglet Catégories</h1>";

// Configuration base de données
$config = [
    'host' => 'localhost',
    'port' => '5432', 
    'dbname' => 'caisse_regie',
    'user' => 'postgres',
    'password' => 'admin'
];

try {
    $pdo = new PDO(
        "pgsql:host={$config['host']};port={$config['port']};dbname={$config['dbname']}", 
        $config['user'], 
        $config['password']
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h3>📊 Test 1 : Vérification des données</h3>";
    
    // Compter les catégories
    $stmt = $pdo->query("SELECT COUNT(*) FROM master_data WHERE idtype = 3");
    $count = $stmt->fetchColumn();
    echo "<p>✅ Catégories trouvées : <strong>$count</strong></p>";
    
    if ($count > 0) {
        // Afficher les 5 premières catégories
        $stmt = $pdo->query("SELECT id, nom, code, couleur, actif FROM master_data WHERE idtype = 3 ORDER BY ordre_affichage, nom LIMIT 5");
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>📋 Premières catégories :</h4>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Nom</th><th>Code</th><th>Couleur</th><th>Actif</th></tr>";
        foreach ($categories as $cat) {
            echo "<tr>";
            echo "<td>{$cat['nom']}</td>";
            echo "<td>{$cat['code']}</td>";
            echo "<td><span style='background: {$cat['couleur']}; color: white; padding: 2px 6px;'>{$cat['couleur']}</span></td>";
            echo "<td>" . ($cat['actif'] ? '✅' : '❌') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<h3>🔌 Test 2 : Test des APIs</h3>";
    
    // Fonction pour tester une API
    function test_api($url, $description) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        echo "<p><strong>$description :</strong> ";
        if ($httpCode == 200) {
            $data = json_decode($response, true);
            if ($data && isset($data['success'])) {
                echo "✅ <span style='color: green'>OK</span> (Succès: " . ($data['success'] ? 'true' : 'false') . ")";
                if (isset($data['data'])) {
                    $count = is_array($data['data']) ? count($data['data']) : 1;
                    echo " - $count éléments";
                }
            } else {
                echo "⚠️ <span style='color: orange'>Réponse invalide</span>";
            }
        } else {
            echo "❌ <span style='color: red'>Erreur HTTP $httpCode</span>";
        }
        echo "</p>";
    }
    
    test_api('http://localhost:8080/TRESORERIE/api/master_data_categories.php', 'API Liste catégories');
    test_api('http://localhost:8080/TRESORERIE/api/master_data_categories_add.php', 'API Ajout catégorie');
    test_api('http://localhost:8080/TRESORERIE/api/master_data_categories_update.php', 'API Modification catégorie');
    test_api('http://localhost:8080/TRESORERIE/api/master_data_categories_delete.php', 'API Suppression catégorie');
    
    echo "<h3>📁 Test 3 : Vérification des fichiers</h3>";
    
    $files_to_check = [
        'index.php' => 'Fichier principal',
        'js/purchases/purchases-categories.js' => 'JavaScript catégories',
        'api/master_data_categories.php' => 'API liste',
        'api/master_data_categories_add.php' => 'API ajout',
        'api/master_data_categories_update.php' => 'API modification',
        'api/master_data_categories_delete.php' => 'API suppression'
    ];
    
    foreach ($files_to_check as $file => $desc) {
        if (file_exists($file)) {
            echo "<p>✅ $desc : <code>$file</code></p>";
        } else {
            echo "<p>❌ $desc : <code>$file</code> <strong>MANQUANT</strong></p>";
        }
    }
    
    echo "<h2>🎯 Résumé des tests</h2>";
    echo "<ul>";
    echo "<li>Base de données : ✅ Connectée</li>";
    echo "<li>Données catégories : ✅ $count catégories</li>";
    echo "<li>APIs : 🔄 À tester via navigateur</li>";
    echo "<li>Fichiers : 🔄 Vérifiés</li>";
    echo "</ul>";
    
    echo "<h3>🚀 Prochaines étapes :</h3>";
    echo "<ol>";
    echo "<li>Exécuter installer_categories.php dans votre navigateur</li>";
    echo "<li>Modifier index.php pour intégrer le nouveau système</li>";
    echo "<li>Tester l'onglet Catégories</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p>❌ <strong>Erreur :</strong> " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
code { background: #f0f0f0; padding: 2px 4px; border-radius: 3px; }
table { margin: 10px 0; }
th, td { padding: 8px; text-align: left; }
h1, h2, h3 { color: #333; }
</style>