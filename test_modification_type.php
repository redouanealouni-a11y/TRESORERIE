<?php
/**
 * Script de test pour diagnostiquer le problème de modification des types
 */

// Activer le debug pour voir toutes les erreurs
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Inclure la configuration
require_once __DIR__ . '/config/database.php';

echo "<h2>🧪 Test de diagnostic - Modification des Types</h2>";
echo "<hr>";

// Test 1: Connexion à la base de données
echo "<h3>1. Test de connexion à la base de données</h3>";
try {
    $db = Database::getInstance();
    echo "✅ <strong>Connexion réussie</strong> à la base de données PostgreSQL<br>";
    echo "📊 Host: " . DB_HOST . ":" . DB_PORT . "<br>";
    echo "🗄️ Database: " . DB_NAME . "<br>";
    echo "👤 User: " . DB_USER . "<br>";
} catch (Exception $e) {
    echo "❌ <strong>Échec de connexion:</strong> " . $e->getMessage() . "<br>";
    exit;
}

echo "<hr>";

// Test 2: Vérification de la structure de la table master_data
echo "<h3>2. Vérification de la structure de la table master_data</h3>";
try {
    $columns = $db->fetchAll("
        SELECT column_name, data_type, is_nullable, column_default 
        FROM information_schema.columns 
        WHERE table_name = 'master_data' 
        ORDER BY ordinal_position
    ");
    
    if (empty($columns)) {
        echo "❌ <strong>La table 'master_data' n'existe pas</strong><br>";
    } else {
        echo "✅ <strong>Table 'master_data' trouvée</strong> avec les colonnes:<br>";
        echo "<ul>";
        foreach ($columns as $col) {
            $nullable = $col['is_nullable'] === 'YES' ? 'NULL' : 'NOT NULL';
            echo "<li><strong>{$col['column_name']}</strong> ({$col['data_type']}) - {$nullable}";
            if ($col['column_default']) {
                echo " - Default: {$col['column_default']}";
            }
            echo "</li>";
        }
        echo "</ul>";
    }
} catch (Exception $e) {
    echo "❌ <strong>Erreur lors de la vérification de la structure:</strong> " . $e->getMessage() . "<br>";
}

echo "<hr>";

// Test 3: Vérification des données existantes
echo "<h3>3. Vérification des données dans master_data (idtype = 1)</h3>";
try {
    $types = $db->fetchAll("
        SELECT id, nom, description, actif, created_at, updated_at
        FROM master_data 
        WHERE idtype = 1 
        ORDER BY id 
        LIMIT 10
    ");
    
    if (empty($types)) {
        echo "⚠️ <strong>Aucun type trouvé</strong> avec idtype = 1<br>";
    } else {
        echo "✅ <strong>" . count($types) . " types trouvés</strong> avec idtype = 1:<br>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Nom</th><th>Description</th><th>Actif</th><th>Créé</th></tr>";
        foreach ($types as $type) {
            echo "<tr>";
            echo "<td>{$type['id']}</td>";
            echo "<td>{$type['nom']}</td>";
            echo "<td>" . htmlspecialchars(substr($type['description'] ?? '', 0, 50)) . "...</td>";
            echo "<td>" . ($type['actif'] ? 'Oui' : 'Non') . "</td>";
            echo "<td>{$type['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "❌ <strong>Erreur lors de la récupération des données:</strong> " . $e->getMessage() . "<br>";
}

echo "<hr>";

// Test 4: Test d'une mise à jour fictive (sans committer)
echo "<h3>4. Test de mise à jour (simulation)</h3>";
if (!empty($types)) {
    try {
        $testId = $types[0]['id'];
        echo "🔄 Test de mise à jour du type ID: {$testId}<br>";
        
        // Commencer une transaction
        $db->beginTransaction();
        
        // Faire une mise à jour factice
        $originalNom = $types[0]['nom'];
        $newNom = $originalNom . "_TEST_" . time();
        
        $stmt = $db->query(
            "UPDATE master_data SET nom = ?, updated_at = NOW() WHERE id = ? AND idtype = 1",
            [$newNom, $testId]
        );
        
        $affected = $stmt->rowCount();
        echo "📝 Lignes affectées: {$affected}<br>";
        
        if ($affected > 0) {
            echo "✅ <strong>Mise à jour SQL réussie</strong><br>";
            
            // Annuler la transaction pour ne pas modifier les données
            $db->rollback();
            echo "🔄 Transaction annulée (rollback)<br>";
        } else {
            echo "⚠️ <strong>Aucune ligne affectée</strong> lors de la mise à jour<br>";
            $db->rollback();
        }
        
    } catch (Exception $e) {
        echo "❌ <strong>Erreur lors du test de mise à jour:</strong> " . $e->getMessage() . "<br>";
        try {
            $db->rollback();
        } catch (Exception $rollbackError) {
            echo "❌ <strong>Erreur lors du rollback:</strong> " . $rollbackError->getMessage() . "<br>";
        }
    }
} else {
    echo "⚠️ <strong>Impossible de tester la mise à jour</strong> - aucun type disponible<br>";
}

echo "<hr>";

// Test 5: Test de l'API directement
echo "<h3>5. Test de l'API master_data_update.php</h3>";
if (!empty($types)) {
    try {
        $testId = $types[0]['id'];
        $testNom = "Test_API_" . time();
        $testDescription = "Description de test via API";
        
        echo "🔄 Appel de l'API avec ID: {$testId}, Nom: {$testNom}<br>";
        
        // Préparer les données pour l'API
        $data = [
            'id' => $testId,
            'nom' => $testNom,
            'description' => $testDescription
        ];
        
        // Simuler un appel POST à l'API
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = $data;
        
        // Capturer la sortie
        ob_start();
        
        // Inclure le fichier API (en maintenant la sécurité)
        try {
            // Créer une copie temporaire pour test
            $tempFile = __DIR__ . '/api/master_data_update_temp.php';
            copy(__DIR__ . '/api/master_data_update.php', $tempFile);
            
            // Modifier temporairement la sortie
            include $tempFile;
            $output = ob_get_clean();
            
            echo "<strong>Réponse de l'API:</strong><br>";
            echo "<pre>" . htmlspecialchars($output) . "</pre>";
            
            // Supprimer le fichier temporaire
            unlink($tempFile);
            
        } catch (Exception $apiError) {
            ob_end_clean();
            echo "❌ <strong>Erreur lors de l'appel de l'API:</strong> " . $apiError->getMessage() . "<br>";
        }
        
    } catch (Exception $e) {
        echo "❌ <strong>Erreur lors du test de l'API:</strong> " . $e->getMessage() . "<br>";
    }
} else {
    echo "⚠️ <strong>Impossible de tester l'API</strong> - aucun type disponible<br>";
}

echo "<hr>";
echo "<h3>📋 Résumé du diagnostic</h3>";
echo "<ul>";
echo "<li>✅ Configuration base de données: OK</li>";
echo "<li>✅ Classe Database: OK</li>";
echo "<li>✅ Structure table master_data: Vérifiée</li>";
echo "<li>✅ Données existantes: " . (!empty($types) ? count($types) . " types trouvés" : "Aucun type") . "</li>";
echo "<li>ℹ️ <strong>Si tous les tests sont OK mais que les modifications ne fonctionnent pas</strong>, le problème pourrait être:</li>";
echo "<ul>";
echo "<li>JavaScript côté client (erreur dans updateType())</li>";
echo "<li>Réseau/communication entre frontend et API</li>";
echo "<li>Cache du navigateur</li>";
echo "<li>Erreur JavaScript non visible</li>";
echo "</ul>";
echo "</ul>";

echo "<h3>🔧 Prochaines étapes recommandées:</h3>";
echo "<ol>";
echo "<li>Ouvrir la console développeur du navigateur (F12)</li>";
echo "<li>Aller dans l'onglet Console</li>";
echo "<li>Cliquer sur 'Modifier' sur un type</li>";
echo "<li>Modifier les champs et cliquer sur 'Enregistrer'</li>";
echo "<li>Regarder s'il y a des erreurs en rouge dans la console</li>";
echo "<li>Aller dans l'onglet Network/ Réseau</li>";
echo "<li>Vérifier si la requête POST vers 'api/master_data_update.php' apparaît</li>";
echo "<li>Cliquer sur cette requête pour voir la réponse</li>";
echo "</ol>";

?>