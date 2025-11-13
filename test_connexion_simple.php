<?php
/**
 * Script de test simple pour vérifier la connexion PostgreSQL
 * Placez ce fichier dans votre projet TRESORERIE et accédez-y via navigateur
 */

echo "<h2>🔗 Test de Connexion PostgreSQL</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 40px; }
    .success { color: #27ae60; background: #d5f4e6; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .error { color: #e74c3c; background: #fadbd8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .info { color: #3498db; background: #ebf3fd; padding: 10px; border-radius: 5px; margin: 10px 0; }
</style>";

try {
    // Configuration de connexion
    $host = 'localhost';
    $port = '5432';
    $dbname = 'caisse_regie';
    $username = 'postgres';
    $password = 'admin';
    
    echo "<div class='info'>";
    echo "<strong>Configuration de connexion :</strong><br>";
    echo "Host: {$host}:{$port}<br>";
    echo "Database: {$dbname}<br>";
    echo "User: {$username}<br>";
    echo "</div>";
    
    // Test de connexion PDO
    echo "<h3>🔌 Test 1: Connexion PDO</h3>";
    $pdo = new PDO(
        "pgsql:host={$host};port={$port};dbname={$dbname}", 
        $username, 
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    echo "<div class='success'>✅ Connexion PostgreSQL RÉUSSIE !</div>";
    
    // Test de la version PostgreSQL
    echo "<h3>📊 Test 2: Version PostgreSQL</h3>";
    $version = $pdo->query("SELECT version()")->fetch();
    echo "<div class='success'>✅ Version: " . $version['version'] . "</div>";
    
    // Test de la base de données
    echo "<h3>🗄️ Test 3: Accès à la base de données</h3>";
    $dbname_check = $pdo->query("SELECT current_database()")->fetchColumn();
    echo "<div class='success'>✅ Base de données actuelle: {$dbname_check}</div>";
    
    // Test de la table master_data
    echo "<h3>📋 Test 4: Table master_data</h3>";
    
    // Vérifier si la table existe
    $tables = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public'")->fetchAll();
    $table_exists = false;
    foreach ($tables as $table) {
        if ($table['table_name'] === 'master_data') {
            $table_exists = true;
            break;
        }
    }
    
    if (!$table_exists) {
        echo "<div class='error'>❌ Table 'master_data' n'existe pas!</div>";
        echo "<div class='info'>💡 <strong>Solution:</strong> Créez la table avec cette requête SQL :</div>";
        echo "<pre style='background: #f4f4f4; padding: 15px; border-radius: 5px;'>
CREATE TABLE master_data (
    id SERIAL PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    description TEXT,
    idtype INTEGER NOT NULL,
    code VARCHAR(50),
    couleur VARCHAR(7),
    actif BOOLEAN DEFAULT true,
    solde DECIMAL(15,2) DEFAULT 0,
    ordre_affichage INTEGER DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
        </pre>";
    } else {
        echo "<div class='success'>✅ Table 'master_data' trouvée!</div>";
        
        // Compter les types avec idtype = 1
        $stmt = $pdo->query("SELECT COUNT(*) FROM master_data WHERE idtype = 1");
        $count = $stmt->fetchColumn();
        echo "<div class='success'>✅ Types avec idtype=1: {$count}</div>";
        
        if ($count == 0) {
            echo "<div class='info'>💡 Aucun type trouvé. Vous pouvez en ajouter un pour tester.</div>";
        }
        
        // Afficher quelques types
        $types = $pdo->query("SELECT id, nom, description FROM master_data WHERE idtype = 1 LIMIT 5")->fetchAll();
        if (!empty($types)) {
            echo "<div class='info'>📝 <strong>Types existants :</strong></div>";
            echo "<table border='1' cellpadding='8' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr><th>ID</th><th>Nom</th><th>Description</th></tr>";
            foreach ($types as $type) {
                echo "<tr>";
                echo "<td>{$type['id']}</td>";
                echo "<td>" . htmlspecialchars($type['nom']) . "</td>";
                echo "<td>" . htmlspecialchars(substr($type['description'] ?? '', 0, 50)) . "...</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    }
    
    // Test final
    echo "<h3>🎯 Résumé</h3>";
    echo "<div class='success'>✅ <strong>Toutes les connexions sont opérationnelles!</strong></div>";
    echo "<div class='info'>💡 <strong>Prochaine étape :</strong> Testez la modification d'un type dans votre application.</div>";
    echo "<div class='info'>🔧 <strong>Si ça ne marche toujours pas :</strong>";
    echo "<ul>";
    echo "<li>Videz le cache du navigateur (Ctrl+F5)</li>";
    echo "<li>Vérifiez les outils développeur (F12) → Console</li>";
    echo "<li>Vérifiez l'onglet Réseau pour voir la requête POST</li>";
    echo "</ul></div>";
    
} catch (PDOException $e) {
    echo "<div class='error'>❌ <strong>Erreur de connexion PostgreSQL :</strong><br>";
    echo htmlspecialchars($e->getMessage()) . "</div>";
    
    echo "<div class='info'>🔧 <strong>Solutions possibles :</strong>";
    echo "<ul>";
    echo "<li><strong>Démarrez PostgreSQL</strong> (service ou Laragon)</li>";
    echo "<li><strong>Créez la base</strong> 'caisse_regie' : <code>CREATE DATABASE caisse_regie;</code></li>";
    echo "<li><strong>Vérifiez les paramètres</strong> de connexion dans config/database.php</li>";
    echo "<li><strong>Créez l'utilisateur</strong> postgres : <code>CREATE USER postgres WITH ENCRYPTED PASSWORD 'admin';</code></li>";
    echo "</ul></div>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ <strong>Erreur générale :</strong><br>";
    echo htmlspecialchars($e->getMessage()) . "</div>";
}

echo "<hr>";
echo "<div style='text-align: center; color: #7f8c8d; margin-top: 30px;'>";
echo "🧪 Script de diagnostic PostgreSQL - TRESORERIE<br>";
echo "Exécuté le: " . date('Y-m-d H:i:s');
echo "</div>";
?>