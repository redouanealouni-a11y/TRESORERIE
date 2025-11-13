<?php
/**
 * CORRECTION AUTOMATIQUE - ONGLET TYPES
 * Corrige automatiquement les problèmes les plus courants
 */

echo "<h2>🔧 CORRECTION AUTOMATIQUE - ONGLET TYPES</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 40px; }
    .success { color: #27ae60; background: #d5f4e6; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .error { color: #e74c3c; background: #fadbd8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .warning { color: #f39c12; background: #fef9e7; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .info { color: #3498db; background: #ebf3fd; padding: 10px; border-radius: 5px; margin: 10px 0; }
</style>";

$corrections_appliquees = [];
$erreurs_correction = [];

// Fonction pour sauvegarder avec backup
function sauvegarder_avec_backup($filename, $content, $description) {
    global $corrections_appliquees, $erreurs_correction;
    
    try {
        // Créer backup
        if (file_exists($filename)) {
            $backup = $filename . '.backup.' . date('YmdHis');
            if (!copy($filename, $backup)) {
                throw new Exception("Impossible de créer backup");
            }
            echo "<div class='info'>📋 Backup créé: $backup</div>";
        }
        
        // Écrire nouveau contenu
        if (file_put_contents($filename, $content) === false) {
            throw new Exception("Impossible d'écrire le fichier");
        }
        
        echo "<div class='success'>✅ $description - CORRIGÉ</div>";
        $corrections_appliquees[] = $description;
        
    } catch (Exception $e) {
        echo "<div class='error'>❌ ERREUR $description: " . $e->getMessage() . "</div>";
        $erreurs_correction[] = "$description: " . $e->getMessage();
    }
}

// 1. CORRECTION URLs JAVASCRIPT MALFORMÉES
echo "<h3>1️⃣ CORRECTION URLs JavaScript</h3>";

// Correction index.php
if (file_exists('index.php')) {
    $index_content = file_get_contents('index.php');
    $original_content = $index_content;
    
    // Remplacer URLs malformées
    $index_content = preg_replace(
        "/fetch\(['\"](?!\\.\/)api\//", 
        "fetch('./api/", 
        $index_content
    );
    
    if ($index_content !== $original_content) {
        sauvegarder_avec_backup('index.php', $index_content, "URLs JavaScript dans index.php");
    } else {
        echo "<div class='info'>ℹ️ index.php - Aucune URL malformée détectée</div>";
    }
}

// Correction purchases-data.js
if (file_exists('js/purchases/purchases-data.js')) {
    $js_content = file_get_contents('js/purchases/purchases-data.js');
    $original_js = $js_content;
    
    // Remplacer URLs malformées
    $js_content = preg_replace(
        "/fetch\(['\"](?!\\.\/)api\//", 
        "fetch('./api/", 
        $js_content
    );
    
    if ($js_content !== $original_js) {
        sauvegarder_avec_backup('js/purchases/purchases-data.js', $js_content, "URLs JavaScript dans purchases-data.js");
    } else {
        echo "<div class='info'>ℹ️ purchases-data.js - Aucune URL malformée détectée</div>";
    }
}

// 2. CORRECTION UUID HANDLING APIs
echo "<h3>2️⃣ CORRECTION UUID HANDLING APIs</h3>";

// Correction master_data_update.php
if (file_exists('api/master_data_update.php')) {
    $update_content = file_get_contents('api/master_data_update.php');
    $original_update = $update_content;
    
    // Remplacer intval par trim + validation
    $update_content = preg_replace(
        '/\$typeId\s*=\s*intval\(\$input\[\'id\'\]\s*\|\|\s*0\);/',
        '$typeId = trim($input[\'id\'] ?? \'\');
    if (empty($typeId)) {
        handleError(\'ID du type requis\', 400);
    }
    if (!preg_match(\'/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i\', $typeId)) {
        handleError(\'Format d\\\'ID invalide (UUID attendu)\', 400);
    }',
        $update_content
    );
    
    if ($update_content !== $original_update) {
        sauvegarder_avec_backup('api/master_data_update.php', $update_content, "UUID handling dans master_data_update.php");
    } else {
        echo "<div class='info'>ℹ️ master_data_update.php - UUID handling déjà correct</div>";
    }
}

// Correction master_data_delete.php
if (file_exists('api/master_data_delete.php')) {
    $delete_content = file_get_contents('api/master_data_delete.php');
    $original_delete = $delete_content;
    
    // Remplacer intval par trim + validation
    $delete_content = preg_replace(
        '/\$typeId\s*=\s*intval\(\$input\[\'id\'\]\s*\|\|\s*0\);/',
        '$typeId = trim($input[\'id\'] ?? \'\');
    if (empty($typeId)) {
        handleError(\'ID du type requis\', 400);
    }
    if (!preg_match(\'/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i\', $typeId)) {
        handleError(\'Format d\\\'ID invalide (UUID attendu)\', 400);
    }',
        $delete_content
    );
    
    if ($delete_content !== $original_delete) {
        sauvegarder_avec_backup('api/master_data_delete.php', $delete_content, "UUID handling dans master_data_delete.php");
    } else {
        echo "<div class='info'>ℹ️ master_data_delete.php - UUID handling déjà correct</div>";
    }
}

// 3. VÉRIFICATION BASE DE DONNÉES
echo "<h3>3️⃣ VÉRIFICATION BASE DE DONNÉES</h3>";

try {
    $pdo = new PDO(
        "pgsql:host=localhost;port=5432;dbname=caisse_regie", 
        "postgres", 
        "admin",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "<div class='success'>✅ Connexion PostgreSQL OK</div>";
    
    // Vérifier si des types existent
    $types_count = $pdo->query("SELECT COUNT(*) FROM master_data WHERE idtype = 1")->fetchColumn();
    echo "<div class='info'>ℹ️ Types disponibles: $types_count enregistrements</div>";
    
    if ($types_count == 0) {
        echo "<div class='warning'>⚠️ Aucun type trouvé - Vérifiez vos données</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ PostgreSQL non accessible: " . $e->getMessage() . "</div>";
    echo "<div class='warning'>⚠️ Assurez-vous que PostgreSQL est démarré dans Laragon</div>";
}

// 4. TESTS POST-CORRECTION
echo "<h3>4️⃣ TESTS POST-CORRECTION</h3>";

// Test que les APIs corrigées sont syntaxiquement valides
$apis_test = ['api/master_data_update.php', 'api/master_data_delete.php'];
foreach ($apis_test as $api_file) {
    if (file_exists($api_file)) {
        // Test syntaxe PHP
        $output = [];
        $return_code = 0;
        exec("php -l " . escapeshellarg($api_file) . " 2>&1", $output, $return_code);
        
        if ($return_code === 0) {
            echo "<div class='success'>✅ $api_file - Syntaxe PHP valide</div>";
        } else {
            echo "<div class='error'>❌ $api_file - Erreur syntaxe: " . implode("\n", $output) . "</div>";
        }
    }
}

// 5. INSTRUCTIONS UTILISATEUR
echo "<h3>5️⃣ INSTRUCTIONS POUR TESTER</h3>";

echo "<div class='info'>📝 Étapes de test recommandées:</div>";
echo "<div class='info'>1. Démarrez PostgreSQL dans Laragon (bouton \"Démarrer tout\")</div>";
echo "<div class='info'>2. Rechargez votre page avec Ctrl+F5 (forcer cache refresh)</div>";
echo "<div class='info'>3. Ouvrez la console développeur (F12)</div>";
echo "<div class='info'>4. Testez les boutons \"Modifier\" et \"Supprimer\" sur un type</div>";
echo "<div class='info'>5. Vérifiez qu'il n'y a plus d'erreurs 500</div>";

// 6. RÉSUMÉ DES CORRECTIONS
echo "<h3>6️⃣ RÉSUMÉ DES CORRECTIONS</h3>";

if (!empty($corrections_appliquees)) {
    echo "<div class='success'>🎉 CORRECTIONS APPLIQUÉES (" . count($corrections_appliquees) . "):</div>";
    foreach ($corrections_appliquees as $i => $correction) {
        echo "<div class='success'>" . ($i + 1) . ". $correction</div>";
    }
} else {
    echo "<div class='info'>ℹ️ Aucune correction automatique nécessaire</div>";
}

if (!empty($erreurs_correction)) {
    echo "<div class='error'>❌ ERREURS DE CORRECTION (" . count($erreurs_correction) . "):</div>";
    foreach ($erreurs_correction as $i => $erreur) {
        echo "<div class='error'>" . ($i + 1) . ". $erreur</div>";
    }
}

echo "<hr>";
echo "<div class='info'>🔄 Pour appliquer les corrections, rechargez la page (Ctrl+F5)</div>";
echo "<div class='info'>📊 Corrections générées le: " . date('Y-m-d H:i:s') . "</div>";

// Sauvegarder rapport de correction
$rapport = "CORRECTION AUTOMATIQUE - " . date('Y-m-d H:i:s') . "\n";
$rapport .= str_repeat("=", 50) . "\n";
$rapport .= "CORRECTIONS: " . count($corrections_appliquees) . "\n";
$rapport .= implode("\n", $corrections_appliquees) . "\n";
if (!empty($erreurs_correction)) {
    $rapport .= "\nERREURS: " . count($erreurs_correction) . "\n";
    $rapport .= implode("\n", $erreurs_correction) . "\n";
}

file_put_contents('correction_rapport.txt', $rapport);
?>