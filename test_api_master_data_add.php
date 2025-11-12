<?php
/**
 * Fichier de test pour l'API master_data_add.php
 * Teste l'ajout de nouveaux types
 */

echo "<h1>🔧 Test API master_data_add.php</h1>";

echo "<h2>1. Test de connexion</h2>";
try {
    require_once 'config/database.php';
    require_once 'classes/Database.php';
    
    $db = Database::getInstance();
    echo "<p style='color: green;'>✅ Connexion DB OK</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur DB: " . $e->getMessage() . "</p>";
    exit;
}

echo "<h2>2. Simulation test POST</h2>";

// Simuler les données POST
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'nom' => 'Test Type ' . date('Y-m-d H:i:s'),
    'description' => 'Type de test créé automatiquement'
];

// Capturer la sortie de l'API
ob_start();

try {
    // Inclure l'API
    include 'api/master_data_add.php';
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Exception: " . $e->getMessage() . "</p>";
}

$output = ob_get_clean();

echo "<h2>3. Résultat de l'API</h2>";
echo "<pre style='background: #f5f5f5; padding: 10px; border: 1px solid #ddd;'>";
echo htmlspecialchars($output);
echo "</pre>";

// Parse JSON response
$response = json_decode($output, true);

echo "<h2>4. Analyse de la réponse</h2>";
if ($response) {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Clé</th><th>Valeur</th></tr>";
    foreach ($response as $key => $value) {
        if (is_array($value)) {
            $value = json_encode($value);
        }
        echo "<tr><td><strong>" . htmlspecialchars($key) . "</strong></td><td>" . htmlspecialchars($value) . "</td></tr>";
    }
    echo "</table>";
    
    if (isset($response['success']) && $response['success']) {
        echo "<p style='color: green;'>✅ Type créé avec succès!</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Réponse JSON invalide</p>";
}

echo "<h2>5. Vérification en base</h2>";
try {
    // Vérifier que le type a été ajouté
    $types = $db->fetchAll("SELECT * FROM master_data WHERE idtype = 1 ORDER BY created_at DESC LIMIT 5");
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Code</th><th>Nom</th><th>Description</th><th>Actif</th><th>Solde</th><th>Ordre</th></tr>";
    
    foreach ($types as $type) {
        echo "<tr>";
        echo "<td>" . $type['id'] . "</td>";
        echo "<td>" . htmlspecialchars($type['code']) . "</td>";
        echo "<td>" . htmlspecialchars($type['nom']) . "</td>";
        echo "<td>" . htmlspecialchars($type['description']) . "</td>";
        echo "<td>" . ($type['actif'] ? 'Oui' : 'Non') . "</td>";
        echo "<td>" . number_format($type['solde'], 2) . "</td>";
        echo "<td>" . $type['ordre_affichage'] . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur vérification DB: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='api/master_data.php'>📋 Voir tous les types (API existante)</a></p>";
echo "<p><a href='test_database_connection.php'>🔍 Test base de données</a></p>";
?>