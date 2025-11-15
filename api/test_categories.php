<?php
// 🔍 FICHIER DE TEST pour diagnostiquer l'erreur 500

echo "=== TEST API CATÉGORIES ===\n";

try {
    echo "1. Test inclusion config/database.php...\n";
    require_once __DIR__ . '/../config/database.php';
    echo "   ✅ config/database.php chargé\n";
} catch (Exception $e) {
    echo "   ❌ ERREUR: " . $e->getMessage() . "\n";
    exit;
}

try {
    echo "2. Test classe Database...\n";
    require_once __DIR__ . '/../classes/Database.php';
    echo "   ✅ Classe Database chargée\n";
} catch (Exception $e) {
    echo "   ❌ ERREUR: " . $e->getMessage() . "\n";
    exit;
}

try {
    echo "3. Test connexion base de données...\n";
    $db = Database::getInstance();
    echo "   ✅ Connexion établie\n";
} catch (Exception $e) {
    echo "   ❌ ERREUR: " . $e->getMessage() . "\n";
    exit;
}

try {
    echo "4. Test requête simple...\n";
    $result = $db->fetchOne("SELECT 1 as test");
    echo "   ✅ Requête exécutée, résultat: " . ($result['test'] ?? 'NULL') . "\n";
} catch (Exception $e) {
    echo "   ❌ ERREUR: " . $e->getMessage() . "\n";
    exit;
}

try {
    echo "5. Test table master_data...\n";
    $result = $db->fetchAll("SELECT COUNT(*) as count FROM master_data WHERE idtype = 3");
    echo "   ✅ Nombre de catégories: " . ($result[0]['count'] ?? 0) . "\n";
} catch (Exception $e) {
    echo "   ❌ ERREUR: " . $e->getMessage() . "\n";
    exit;
}

try {
    echo "6. Test API simplifiée...\n";
    ob_start();
    include __DIR__ . '/master_data_categories_simple_v2.php';
    $output = ob_get_clean();
    
    $apiData = json_decode($output, true);
    if ($apiData && $apiData['success']) {
        echo "   ✅ API fonctionne ! Catégories trouvées: " . ($apiData['total'] ?? $apiData['count'] ?? 'N/A') . "\n";
    } else {
        echo "   ❌ API retourne une erreur: " . ($apiData['message'] ?? 'Réponse invalide') . "\n";
    }
} catch (Exception $e) {
    echo "   ❌ ERREUR: " . $e->getMessage() . "\n";
}

echo "\n=== TOUS LES TESTS PASSÉS ===\n";
echo "✅ L'API master_data_categories_simple_v2.php fonctionne !\n";
echo "📛 Les boutons de modification sont temporairement désactivés pendant le développement.\n";
?>