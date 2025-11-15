<?php
/**
 * DIAGNOSTIC DES IDs DE CATÉGORIES
 * Ce script va identifier exactement quels IDs causent l'erreur de validation
 */

header('Content-Type: application/json; charset=utf-8');

require_once 'config/database.php';

try {
    $db = new Database();
    
    echo json_encode([
        'message' => '🔍 DIAGNOSTIC DES IDs DE CATÉGORIES',
        'timestamp' => date('Y-m-d H:i:s'),
        'test_validation' => 'Analyse des formats d\'IDs dans la base'
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
    echo "\n\n";
    
    // Récupérer tous les IDs de catégories
    $categories = $db->fetchAll("SELECT id, nom, code FROM master_data WHERE idtype = 3 ORDER BY nom");
    
    echo "📊 RÉSULTATS DE L'ANALYSE :\n";
    echo "========================\n\n";
    
    $validUUID = 0;
    $validNumeric = 0;
    $invalidIDs = [];
    
    foreach ($categories as $category) {
        $id = $category['id'];
        $nom = $category['nom'];
        $code = $category['code'] ?: '(vide)';
        
        // Validation UUID
        $isValidUUID = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id);
        
        // Validation numérique
        $isNumeric = is_numeric($id);
        
        $status = "✅";
        if ($isValidUUID) {
            $validUUID++;
            $type = "UUID";
        } elseif ($isNumeric) {
            $validNumeric++;
            $type = "NUMERIC";
        } else {
            $status = "❌ PROBLÈME";
            $invalidIDs[] = [
                'id' => $id,
                'nom' => $nom,
                'code' => $code,
                'length' => strlen($id),
                'chars' => str_split($id)
            ];
        }
        
        echo sprintf(
            "%s ID: %-37s | Nom: %-25s | Code: %-10s | Type: %s\n",
            $status,
            substr($id, 0, 37),
            substr($nom, 0, 25),
            substr($code, 0, 10),
            $type
        );
    }
    
    echo "\n\n📈 STATISTIQUES :\n";
    echo "================\n";
    echo "✅ UUIDs valides: $validUUID\n";
    echo "✅ IDs numériques valides: $validNumeric\n";
    echo "❌ IDs PROBLÉMATIQUES: " . count($invalidIDs) . "\n";
    
    if (!empty($invalidIDs)) {
        echo "\n\n🚨 DÉTAILS DES IDs PROBLÉMATIQUES :\n";
        echo "==================================\n";
        
        foreach ($invalidIDs as $invalid) {
            echo "\n--- PROBLÈME DÉTECTÉ ---\n";
            echo "Nom: " . $invalid['nom'] . "\n";
            echo "ID: " . $invalid['id'] . "\n";
            echo "Longueur: " . $invalid['length'] . " caractères\n";
            echo "Caractères: " . implode(', ', array_unique($invalid['chars'])) . "\n";
            
            // Identifier le problème spécifique
            $hasInvalidChars = false;
            $invalidCharList = [];
            
            for ($i = 0; $i < strlen($invalid['id']); $i++) {
                $char = $invalid['id'][$i];
                if (!preg_match('/[0-9a-f]/i', $char) && $char !== '-') {
                    if (!in_array($char, $invalidCharList)) {
                        $invalidCharList[] = $char;
                    }
                    $hasInvalidChars = true;
                }
            }
            
            if ($hasInvalidChars) {
                echo "❌ Caractères invalides trouvés: " . implode(', ', $invalidCharList) . "\n";
            }
            
            if (substr_count($invalid['id'], '-') !== 4) {
                echo "❌ Format UUID incorrect (devrait avoir 4 tirets)\n";
            }
        }
        
        echo "\n\n🔧 SOLUTIONS POSSIBLES :\n";
        echo "=======================\n";
        echo "1. Nettoyer les IDs invalides dans la base\n";
        echo "2. Modifier la validation dans l'API\n";
        echo "3. Corriger les IDs lors de l'insertion\n";
    }
    
    echo "\n\n💡 RECOMMANDATION :\n";
    echo "==================\n";
    if (count($invalidIDs) > 0) {
        echo "❌ La validation dans l'API doit être ajustée pour accepter les formats d'IDs existants.\n";
        echo "   Ou les IDs problématiques doivent être corrigés dans la base de données.\n";
    } else {
        echo "✅ Tous les IDs sont dans un format valide.\n";
        echo "   Le problème vient peut-être d'autre chose.\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERREUR : " . $e->getMessage() . "\n";
}
?>