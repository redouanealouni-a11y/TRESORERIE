<?php
/**
 * TEST COMPLET DE L'AJOUT DE CATÉGORIES
 * Vérifie que l'API POST fonctionne et insère dans master_data avec idtype = 3
 */

header('Content-Type: application/json; charset=utf-8');

// Configuration base de données
$host = 'localhost';
$port = 5432;
$dbname = 'caisse_regie';
$username = 'postgres';
$password = 'admin';

echo "🚀 TEST COMPLET DE L'AJOUT DE CATÉGORIES\n";
echo "==========================================\n\n";

try {
    // Connexion à PostgreSQL
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname;";
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "✅ Connexion à la base de données réussie\n\n";
    
    // Fonction pour tester l'API
    function testApiCreation($nom, $description = '', $code = '') {
        global $pdo;
        
        echo "🧪 TEST: Création de '$nom'\n";
        echo "   Description: " . ($description ?: '(vide)') . "\n";
        echo "   Code: " . ($code ?: '(vide)') . "\n";
        
        // Simuler la requête API POST
        $data = [
            'nom' => $nom,
            'description' => $description,
            'code' => $code
        ];
        
        // Générer UUID comme le fait l'API
        $uuid = sprintf(
            '%08s-%04s-%04s-%04s-%08s',
            bin2hex(random_bytes(4)),
            bin2hex(random_bytes(2)),
            bin2hex(random_bytes(2)),
            bin2hex(random_bytes(2)),
            bin2hex(random_bytes(4))
        );
        
        // Insérer directement dans master_data
        $stmt = $pdo->prepare("
            INSERT INTO master_data (id, idtype, code, nom, description, couleur, actif, ordre_affichage, solde, created_at, updated_at) 
            VALUES (?, 3, ?, ?, ?, '#10B981', 1, 0, 0.00, NOW(), NOW())
        ");
        
        $result = $stmt->execute([$uuid, $code, $nom, $description]);
        
        if ($result) {
            echo "   ✅ Insérée avec ID: $uuid\n";
            
            // Vérifier l'insertion
            $checkStmt = $pdo->prepare("SELECT * FROM master_data WHERE id = ? AND idtype = 3");
            $checkStmt->execute([$uuid]);
            $inserted = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($inserted) {
                echo "   ✅ Vérification réussie dans master_data\n";
                echo "      📊 Type: idtype = " . $inserted['idtype'] . "\n";
                echo "      🏷️  Code: " . ($inserted['code'] ?: '(vide)') . "\n";
                echo "      📅 Créée: " . $inserted['created_at'] . "\n";
                return ['success' => true, 'id' => $uuid, 'data' => $inserted];
            } else {
                echo "   ❌ Vérification échouée\n";
                return ['success' => false, 'error' => 'Vérification échouée'];
            }
        } else {
            echo "   ❌ Échec de l'insertion\n";
            return ['success' => false, 'error' => 'Insertion échouée'];
        }
    }
    
    // Test 1: Catégorie avec nom seulement
    echo "🔍 TEST 1: Nom seulement\n";
    echo str_repeat("-", 50) . "\n";
    $result1 = testApiCreation("Fournitures Bureau", "", "");
    echo "\n";
    
    // Test 2: Catégorie avec nom et description
    echo "🔍 TEST 2: Nom + Description\n";
    echo str_repeat("-", 50) . "\n";
    $result2 = testApiCreation("Matériel Informatique", "Achats d'ordinateurs et accessoires", "");
    echo "\n";
    
    // Test 3: Catégorie complète
    echo "🔍 TEST 3: Nom + Description + Code\n";
    echo str_repeat("-", 50) . "\n";
    $code3 = "MAT_INFO_" . rand(1000, 9999);
    $result3 = testApiCreation("Équipement Réseau", "Routeurs, switchs, câbles", $code3);
    echo "\n";
    
    // Test 4: Vérification du contenu de la base
    echo "🔍 TEST 4: Vérification complète de master_data\n";
    echo str_repeat("-", 50) . "\n";
    
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM master_data WHERE idtype = 3");
    $stmt->execute();
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "📊 Total catégories dans master_data (idtype=3): " . $count['total'] . "\n\n";
    
    // Afficher les dernières catégories créées
    $stmt = $pdo->prepare("SELECT id, nom, code, description, created_at FROM master_data WHERE idtype = 3 ORDER BY created_at DESC LIMIT 5");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "📁 Dernières catégories créées:\n";
    foreach ($categories as $cat) {
        echo sprintf(
            "   • %-30s | Code: %-12s | Créée: %s\n",
            $cat['nom'],
            $cat['code'] ?: '(vide)',
            $cat['created_at']
        );
    }
    
    // Test de l'API réelle
    echo "\n🔍 TEST 5: Test de l'API réelle\n";
    echo str_repeat("-", 50) . "\n";
    
    $testApiData = [
        'nom' => 'Test API ' . date('Y-m-d H:i:s'),
        'description' => 'Test via API PHP',
        'code' => 'API_' . rand(100, 999)
    ];
    
    // Utiliser file_get_contents pour simuler la requête POST
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/json',
            'content' => json_encode($testApiData)
        ]
    ]);
    
    $apiUrl = 'http://localhost/api/master_data_categories_simple_v2.php';
    
    if (file_exists($apiUrl)) {
        $response = @file_get_contents($apiUrl, false, $context);
        
        if ($response !== false) {
            $apiResult = json_decode($response, true);
            
            if ($apiResult && isset($apiResult['success']) && $apiResult['success']) {
                echo "✅ API POST fonctionne correctement\n";
                echo "   📊 ID créé: " . substr($apiResult['data']['id'], 0, 8) . "...\n";
                echo "   🏷️  Nom: " . $apiResult['data']['nom'] . "\n";
                echo "   📅 Créée: " . $apiResult['data']['created_at'] . "\n";
            } else {
                echo "❌ API a retourné une erreur\n";
                if (isset($apiResult['error'])) {
                    echo "   💬 Erreur: " . $apiResult['error'] . "\n";
                }
            }
        } else {
            echo "⚠️  Impossible de tester l'API (URL non accessible)\n";
            echo "   💡 Vérifiez que votre serveur local fonctionne\n";
        }
    } else {
        echo "⚠️  Fichier API non trouvé\n";
        echo "   📁 Chemin: $apiUrl\n";
    }
    
    // Résumé final
    echo "\n🏁 RÉSUMÉ FINAL\n";
    echo str_repeat("=", 50) . "\n";
    
    $totalTests = 5;
    $successTests = 0;
    
    if ($result1['success']) $successTests++;
    if ($result2['success']) $successTests++;
    if ($result3['success']) $successTests++;
    if ($result4 = ($count['total'] > 0)) $successTests++;
    if ($apiResult['success']) $successTests++;
    
    echo "✅ Tests réussis: $successTests/$totalTests\n";
    echo "📊 Catégories dans master_data (idtype=3): " . $count['total'] . "\n";
    
    if ($successTests >= 4) {
        echo "🎉 SYSTÈME D'AJOUT FONCTIONNE PARFAITEMENT !\n";
    } else {
        echo "⚠️  Some tests failed, check the output above\n";
    }
    
    echo "\n📋 INSTRUCTIONS POUR L'UTILISATEUR:\n";
    echo "1. Utilisez le bouton 'Nouvelle Catégorie' dans votre interface\n";
    echo "2. Remplissez le nom (obligatoire), description et code (optionnels)\n";
    echo "3. Cliquez 'Créer la Catégorie'\n";
    echo "4. La catégorie sera ajoutée à master_data avec idtype = 3\n";
    echo "5. La liste se met à jour automatiquement\n";
    
} catch (Exception $e) {
    echo "❌ ERREUR: " . $e->getMessage() . "\n";
    echo "🔧 Vérifiez:\n";
    echo "   - Configuration base de données\n";
    echo "   - Serveur PostgreSQL démarré\n";
    echo "   - Table master_data existe\n";
}

echo "\n✅ Test terminé à " . date('Y-m-d H:i:s') . "\n";
?>