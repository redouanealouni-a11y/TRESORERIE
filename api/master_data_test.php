<?php
/**
 * Test simple de l'API master_data
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

try {
    echo "=== Test API Master Data ===\n";
    echo "Méthode: " . $_SERVER['REQUEST_METHOD'] . "\n";
    echo "Timestamp: " . date('Y-m-d H:i:s') . "\n\n";
    
    // Simuler une réponse positive pour le test
    $testData = [
        'success' => true,
        'data' => [
            [
                'id' => 'type-test-1',
                'idtype' => 1,
                'code' => 'TEST-001',
                'nom' => 'Test Type 1',
                'description' => 'Type de test pour vérification API',
                'iconeii' => 'fas fa-cog',
                'couleur' => '#FF5722',
                'solde' => 1234.56
            ],
            [
                'id' => 'type-test-2',
                'idtype' => 1,
                'code' => 'TEST-002',
                'nom' => 'Test Type 2',
                'description' => 'Deuxième type de test',
                'iconeii' => 'fas fa-star',
                'couleur' => '#4CAF50',
                'solde' => 789.12
            ]
        ],
        'total' => 2,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    echo json_encode($testData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
}

?>