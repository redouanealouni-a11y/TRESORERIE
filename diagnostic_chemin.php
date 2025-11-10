<?php
/**
 * DIAGNOSTIC COMPLET - Probleme de chemin et configuration
 * Placez ce fichier à la racine de votre application TRESORERIE
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 Diagnostic Complet - Problème de Chemin</h1>";

echo "<h2>📍 Informations de Base</h2>";
echo "<ul>";
echo "<li><strong>Répertoire courant:</strong> " . __DIR__ . "</li>";
echo "<li><strong>Script name:</strong> " . ($_SERVER['SCRIPT_NAME'] ?? 'non défini') . "</li>";
echo "<li><strong>Document root:</strong> " . ($_SERVER['DOCUMENT_ROOT'] ?? 'non défini') . "</li>";
echo "<li><strong>Request URI:</strong> " . ($_SERVER['REQUEST_URI'] ?? 'non défini') . "</li>";
echo "</ul>";

echo "<h2>🔍 Recherche de la Configuration</h2>";

// Test de différents chemins pour config.php
$config_attempts = [
    'config/config.php',
    '../config/config.php',
    './config/config.php',
    dirname(__DIR__) . '/config/config.php',
];

$config_found = false;
foreach ($config_attempts as $path) {
    $full_path = __DIR__ . '/' . $path;
    echo "<li><strong>Test: $path</strong> → ";
    if (file_exists($full_path)) {
        echo "✅ <span style='color: green;'>TROUVÉ</span> ($full_path)</li>";
        $config_found = true;
        $config_content = file_get_contents($full_path);
        
        // Extraire les constantes de base
        preg_match_all('/define\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]/', $config_content, $matches);
        echo "<ul>";
        echo "<h4>📋 Constantes de configuration trouvées:</h4>";
        for ($i = 0; $i < count($matches[1]); $i++) {
            $name = $matches[1][$i];
            $value = $matches[2][$i];
            if (in_array($name, ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER'])) {
                echo "<li><strong>$name</strong> = $value</li>";
            }
        }
        echo "</ul>";
        break;
    } else {
        echo "❌ <span style='color: red;'>NON TROUVÉ</span></li>";
    }
}

if (!$config_found) {
    echo "<p style='color: red;'><strong>❌ ERREUR:</strong> Aucun fichier config.php trouvé !</p>";
    echo "<h3>💡 Solutions:</h3>";
    echo "<ul>";
    echo "<li>Créez un fichier config/config.php</li>";
    echo "<li>Ou copiez config_example.php vers config/config.php</li>";
    echo "<li>Vérifiez que votre structure de dossiers est correcte</li>";
    echo "</ul>";
}

echo "<h2>🔍 Recherche des Helpers</h2>";

$helpers_attempts = [
    'includes/helpers.php',
    '../includes/helpers.php',
    'config/../includes/helpers.php',
];

$helpers_found = false;
foreach ($helpers_attempts as $path) {
    $full_path = __DIR__ . '/' . $path;
    echo "<li><strong>Test: $path</strong> → ";
    if (file_exists($full_path)) {
        echo "✅ <span style='color: green;'>TROUVÉ</span> ($full_path)</li>";
        $helpers_found = true;
        break;
    } else {
        echo "❌ <span style='color: red;'>NON TROUVÉ</span></li>";
    }
}

if (!$helpers_found) {
    echo "<p style='color: red;'><strong>❌ ERREUR:</strong> Fichier helpers.php non trouvé !</p>";
}

echo "<h2>🔍 Recherche de la Classe Database</h2>";

$database_attempts = [
    'classes/Database.php',
    '../classes/Database.php',
    'config/../classes/Database.php',
];

$database_found = false;
foreach ($database_attempts as $path) {
    $full_path = __DIR__ . '/' . $path;
    echo "<li><strong>Test: $path</strong> → ";
    if (file_exists($full_path)) {
        echo "✅ <span style='color: green;'>TROUVÉ</span> ($full_path)</li>";
        $database_found = true;
        break;
    } else {
        echo "❌ <span style='color: red;'>NON TROUVÉ</span></li>";
    }
}

if (!$database_found) {
    echo "<p style='color: red;'><strong>❌ ERREUR:</strong> Classe Database.php non trouvée !</p>";
}

echo "<h2>🔍 Test de Connexion PostgreSQL</h2>";

if ($config_found) {
    try {
        // Charger la configuration
        require_once __DIR__ . '/config/config.php';
        
        echo "<h3>📋 Configuration PostgreSQL:</h3>";
        echo "<ul>";
        echo "<li><strong>Host:</strong> " . (defined('DB_HOST') ? DB_HOST : '<span style="color: red;">NON DÉFINI</span>') . "</li>";
        echo "<li><strong>Port:</strong> " . (defined('DB_PORT') ? DB_PORT : '<span style="color: red;">NON DÉFINI</span>') . "</li>";
        echo "<li><strong>Database:</strong> " . (defined('DB_NAME') ? DB_NAME : '<span style="color: red;">NON DÉFINI</span>') . "</li>";
        echo "<li><strong>User:</strong> " . (defined('DB_USER') ? DB_USER : '<span style="color: red;">NON DÉFINI</span>') . "</li>";
        echo "<li><strong>Password:</strong> " . (defined('DB_PASS') ? (empty(DB_PASS) ? '<em>vide</em>' : '***') : '<span style="color: red;">NON DÉFINI</span>') . "</li>";
        echo "</ul>";
        
        if (defined('DB_HOST') && defined('DB_NAME') && defined('DB_USER')) {
            // Test de connexion
            $dsn = "pgsql:host=" . DB_HOST . ";port=" . (defined('DB_PORT') ? DB_PORT : '5432') . ";dbname=" . DB_NAME;
            $db = new PDO($dsn, DB_USER, defined('DB_PASS') ? DB_PASS : '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            
            echo "<p style='color: green;'><strong>✅ Connexion PostgreSQL réussie !</strong></p>";
            
            // Test de la table
            $sql = "SELECT COUNT(*) as total FROM master_data";
            $stmt = $db->prepare($sql);
            $stmt->execute();
            $result = $stmt->fetch();
            echo "<p>📊 Total records in master_data: <strong>" . $result['total'] . "</strong></p>";
            
            // Test des types
            $sql_types = "SELECT COUNT(*) as total FROM master_data WHERE idtype = 1";
            $stmt_types = $db->prepare($sql_types);
            $stmt_types->execute();
            $result_types = $stmt_types->fetch();
            echo "<p>🏷️ Types (idtype = 1): <strong>" . $result_types['total'] . "</strong></p>";
            
            if ($result_types['total'] > 0) {
                echo "<h3>📝 Exemples de types:</h3>";
                $sql_examples = "SELECT id, code, nom, solde FROM master_data WHERE idtype = 1 LIMIT 3";
                $stmt_examples = $db->prepare($sql_examples);
                $stmt_examples->execute();
                $examples = $stmt_examples->fetchAll();
                
                echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
                echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Code</th><th>Nom</th><th>Solde</th></tr>";
                foreach ($examples as $example) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($example['id']) . "</td>";
                    echo "<td>" . htmlspecialchars($example['code']) . "</td>";
                    echo "<td>" . htmlspecialchars($example['nom']) . "</td>";
                    echo "<td>" . number_format($example['solde'], 2, ',', ' ') . " €</td>";
                    echo "</tr>";
                }
                echo "</table>";
            } else {
                echo "<p style='color: orange;'><strong>⚠️ AVERTISSEMENT:</strong> Aucun type trouvé (idtype = 1)</p>";
                echo "<p>💡 Insérez des données de test avec cette requête SQL:</p>";
                echo "<pre style='background: #f5f5f5; padding: 10px; border: 1px solid #ccc;'>";
                echo "INSERT INTO master_data (id, idtype, code, nom, description, iconeii, couleur, solde) VALUES
('11111111-1111-1111-1111-111111111111', 1, 'FOURN-001', 'Fournitures de Bureau', 'Papier, stylos, classeurs', 'fas fa-briefcase', '#3B82F6', 2500.75);";
                echo "</pre>";
            }
            
        } else {
            echo "<p style='color: red;'><strong>❌ Configuration PostgreSQL incomplète</strong></p>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'><strong>❌ Erreur de connexion:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<p><strong>💡 Solutions possibles:</strong></p>";
        echo "<ul>";
        echo "<li>Vérifiez que PostgreSQL est démarré</li>";
        echo "<li>Vérifiez les paramètres de connexion</li>";
        echo "<li>Vérifiez que l'utilisateur a les droits sur la base</li>";
        echo "</ul>";
    }
} else {
    echo "<p style='color: red;'><strong>❌ Impossible de tester la connexion sans config.php</strong></p>";
}

echo "<h2>🧪 Test de l'API</h2>";

$api_url = "api/master_data_debug.php";
echo "<p><a href='$api_url' target='_blank' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🧪 Tester l'API Debug</a></p>";

echo "<h2>💡 Actions Recommandées</h2>";

if (!$config_found) {
    echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3>🔧 Créer le fichier de configuration</h3>";
    echo "<p>Copiez <code>config_example.php</code> vers <code>config/config.php</code> et modifiez les paramètres PostgreSQL.</p>";
    echo "</div>";
}

if (!$helpers_found) {
    echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3>🔧 Créer le fichier helpers.php</h3>";
    echo "<p>Créez le fichier <code>includes/helpers.php</code> avec les fonctions utilitaires.</p>";
    echo "</div>";
}

if (!$database_found) {
    echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "<h3>🔧 Créer la classe Database</h3>";
    echo "<p>Créez le fichier <code>classes/Database.php</code> avec la classe de connexion PostgreSQL.</p>";
    echo "</div>";
}

echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
echo "<h3>✅ Si tout est configuré correctement:</h3>";
echo "<p>L'API devrait maintenant fonctionner. Testez l'onglet \"Type\" dans votre application.</p>";
echo "</div>";

echo "<hr>";
echo "<p><small>Généré le " . date('d/m/Y H:i:s') . "</small></p>";
?>