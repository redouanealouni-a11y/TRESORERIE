<?php
/**
 * TEST CIBLÉ DE MODIFICATION DES CATÉGORIES
 * Ce script teste spécifiquement les modifications pour identifier le problème
 */

header('Content-Type: application/json; charset=utf-8');

// Simuler la configuration de base
$host = 'localhost';
$port = 5432;
$dbname = 'caisse_regie';
$username = 'postgres';
$password = 'admin';

try {
    // Connexion à PostgreSQL
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname;";
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "🔍 TEST DE MODIFICATION DES CATÉGORIES\n";
    echo "====================================\n\n";
    
    // Récupérer les catégories existantes
    $stmt = $pdo->prepare("SELECT id, nom, code FROM master_data WHERE idtype = 3 ORDER BY nom LIMIT 5");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($categories)) {
        echo "❌ Aucune catégorie trouvée dans la base.\n";
        exit;
    }
    
    echo "📊 Test sur " . count($categories) . " catégories :\n\n";
    
    $successCount = 0;
    $failCount = 0;
    
    foreach ($categories as $index => $category) {
        $id = $category['id'];
        $nom = $category['nom'];
        $code = $category['code'] ?: '';
        
        echo "Test " . ($index + 1) . "/5 : $nom\n";
        echo "ID: $id\n";
        echo "Code actuel: '$code'\n";
        
        // Simuler les données de modification
        $updateData = [
            'nom' => $nom . ' (TEST)',
            'description' => 'Test modification',
            'code' => $code,
            'couleur' => '#10B981',
            'actif' => 1,
            'ordre_affichage' => 0
        ];
        
        // Valider l'ID selon les règles de l'API
        $isValidUUID = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id);
        $isNumeric = is_numeric($id);
        
        if (!$isValidUUID && !$isNumeric) {
            echo "❌ ÉCHEC - ID invalide (format non reconnu)\n";
            echo "   Longueur: " . strlen($id) . " caractères\n";
            echo "   Caractères: " . implode(', ', str_split($id)) . "\n";
            $failCount++;
        } else {
            echo "✅ ID valide ($type)\n";
            
            // Tester la requête UPDATE
            try {
                $updateFields = [];
                $updateValues = [];
                
                foreach ($updateData as $field => $value) {
                    $updateFields[] = "$field = ?";
                    $updateValues[] = $value;
                }
                
                $updateValues[] = $id;
                
                $query = "UPDATE master_data SET " . implode(', ', $updateFields) . " WHERE id = ? AND idtype = 3";
                
                $stmt = $pdo->prepare($query);
                $result = $stmt->execute($updateValues);
                
                if ($result && $stmt->rowCount() > 0) {
                    echo "✅ SUCCÈS - Modification effectuée\n";
                    $successCount++;
                    
                    // Restaurer les données originales
                    $restoreData = [
                        'nom' => $nom,
                        'description' => null,
                        'updated_at' => date('Y-m-d H:i:s')
                    ];
                    
                    $restoreFields = [];
                    $restoreValues = [];
                    
                    foreach ($restoreData as $field => $value) {
                        if ($value !== null) {
                            $restoreFields[] = "$field = ?";
                            $restoreValues[] = $value;
                        }
                    }
                    
                    $restoreValues[] = $id;
                    $restoreQuery = "UPDATE master_data SET " . implode(', ', $restoreFields) . " WHERE id = ?";
                    $pdo->prepare($restoreQuery)->execute($restoreValues);
                    
                } else {
                    echo "❌ ÉCHEC - Aucun enregistrement modifié\n";
                    $failCount++;
                }
                
            } catch (PDOException $e) {
                echo "❌ ÉCHEC - Erreur base de données : " . $e->getMessage() . "\n";
                $failCount++;
            }
        }
        
        echo "\n" . str_repeat("-", 50) . "\n\n";
    }
    
    echo "📊 RÉSUMÉ FINAL :\n";
    echo "=================\n";
    echo "✅ Modifications réussies: $successCount\n";
    echo "❌ Modifications échouées: $failCount\n";
    echo "🎯 Taux de réussite: " . round(($successCount / count($categories)) * 100, 1) . "%\n";
    
    if ($failCount > 0) {
        echo "\n🚨 PROBLÈME IDENTIFIÉ !\n";
        echo "Des catégories ne peuvent pas être modifiées.\n";
        echo "Cela explique pourquoi la modification ne fonctionne que sur certains enregistrements.\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERREUR CRITIQUE : " . $e->getMessage() . "\n";
}
?>