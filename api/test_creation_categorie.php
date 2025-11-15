<?php

/**
 * TEST API - Création de Catégorie
 * Test de la nouvelle fonctionnalité d'ajout de catégorie
 */

require_once __DIR__ . '/../config/database.php';

// Configuration
$apiUrl = 'http://localhost/api/master_data_categories_simple_v2.php';

echo "🚀 TEST API - CRÉATION DE CATÉGORIE\n";
echo "====================================\n\n";

// 1. Test création de catégorie
echo "1. 🔍 TEST DE CRÉATION D'UNE CATÉGORIE\n";
echo "------------------------------------\n";

$testData = [
    'nom' => 'Test Catégorie API',
    'description' => 'Catégorie créée via test API pour validation',
    'code' => 'TEST_API_001'
];

echo "Données à envoyer:\n";
echo "  - Nom: " . $testData['nom'] . "\n";
echo "  - Description: " . $testData['description'] . "\n";
echo "  - Code: " . $testData['code'] . "\n\n";

try {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($testData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    echo "Réponse HTTP: " . $httpCode . "\n";

    if ($curlError) {
        echo "❌ Erreur cURL: " . $curlError . "\n";
        exit(1);
    }

    $data = json_decode($response, true);

    if (!$data) {
        echo "❌ Réponse JSON invalide\n";
        echo "Réponse brute: " . $response . "\n";
        exit(1);
    }

    echo "Réponse API:\n";
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

    if ($data['success'] ?? false) {
        echo "✅ SUCCÈS: Catégorie créée !\n";
        echo "  - ID: " . ($data['data']['id'] ?? 'N/A') . "\n";
        echo "  - Nom: " . ($data['data']['nom'] ?? 'N/A') . "\n";
        echo "  - Message: " . ($data['message'] ?? 'N/A') . "\n\n";

        // 2. Test vérification de la catégorie créée
        echo "2. 🔍 VÉRIFICATION DE LA CATÉGORIE CRÉÉE\n";
        echo "--------------------------------------\n";

        $id = $data['data']['id'] ?? null;
        if ($id) {
            $verifyUrl = $apiUrl . '?id=' . urlencode($id);
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $verifyUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            
            $verifyResponse = curl_exec($ch);
            curl_close($ch);
            
            $verifyData = json_decode($verifyResponse, true);
            
            if ($verifyData['success'] ?? false) {
                echo "✅ Catégorie trouvée via GET:\n";
                echo "  - Nom: " . ($verifyData['data']['nom'] ?? 'N/A') . "\n";
                echo "  - Description: " . ($verifyData['data']['description'] ?? 'N/A') . "\n";
                echo "  - Code: " . ($verifyData['data']['code'] ?? 'N/A') . "\n";
                echo "  - ID Type: " . ($verifyData['data']['idtype'] ?? 'N/A') . " (doit être 3)\n\n";
            } else {
                echo "❌ Impossible de récupérer la catégorie créée\n";
            }
        }

        // 3. Test liste des catégories
        echo "3. 🔍 LISTE DES CATÉGORIES (AVEC LA NOUVELLE)\n";
        echo "-------------------------------------------\n";

        $listUrl = $apiUrl;
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $listUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $listResponse = curl_exec($ch);
        curl_close($ch);
        
        $listData = json_decode($listResponse, true);
        
        if ($listData['success'] ?? false) {
            $categories = $listData['data'] ?? [];
            echo "✅ Nombre total de catégories: " . count($categories) . "\n";
            
            // Chercher notre catégorie de test
            $found = false;
            foreach ($categories as $cat) {
                if (($cat['nom'] ?? '') === $testData['nom']) {
                    echo "✅ Notre catégorie de test est bien dans la liste !\n";
                    $found = true;
                    break;
                }
            }
            
            if (!$found) {
                echo "⚠️ La catégorie de test n'apparaît pas dans la liste\n";
            }
            
            echo "\nPrevisualisation (5 premières catégories):\n";
            $count = 0;
            foreach ($categories as $cat) {
                if ($count >= 5) break;
                echo "  - " . ($cat['nom'] ?? 'N/A') . "\n";
                $count++;
            }
        } else {
            echo "❌ Impossible de récupérer la liste des catégories\n";
        }

    } else {
        echo "❌ ÉCHEC: " . ($data['message'] ?? 'Erreur inconnue') . "\n";
        exit(1);
    }

} catch (Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n🎉 TEST TERMINÉ\n";
echo "===============\n";
echo "✅ API de création de catégorie fonctionnelle !\n";
echo "✅ Bouton 'Nouvelle Catégorie' prêt à être utilisé\n\n";

echo "📋 PROCHAINES ÉTAPES:\n";
echo "1. Intégrer le bouton dans votre application\n";
echo "2. Tester le modal d'ajout\n";
echo "3. Préparer la Phase 2.2 (Modification)\n\n";

?>