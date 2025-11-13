<?php
/**
 * INSTALLATEUR AUTOMATIQUE POUR L'ONGLET CATÉGORIES
 * Vérifie la structure de la base et insère des données de test
 */

echo "<h1>🔧 Installation de l'onglet Catégories</h1>";

// Configuration base de données (adapter selon votre config)
$config = [
    'host' => 'localhost',
    'port' => '5432', 
    'dbname' => 'caisse_regie',
    'user' => 'postgres',
    'password' => 'admin'
];

try {
    $pdo = new PDO(
        "pgsql:host={$config['host']};port={$config['port']};dbname={$config['dbname']}", 
        $config['user'], 
        $config['password']
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p>✅ <strong>Connexion à la base de données réussie</strong></p>";
    
    // Vérifier si la table master_data existe
    $stmt = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public' AND table_name = 'master_data'");
    if (!$stmt->fetch()) {
        throw new Exception("❌ La table 'master_data' n'existe pas !");
    }
    
    echo "<p>✅ <strong>Table 'master_data' trouvée</strong></p>";
    
    // Vérifier la structure
    $stmt = $pdo->query("SELECT column_name, data_type FROM information_schema.columns WHERE table_name = 'master_data' ORDER BY ordinal_position");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>📋 Structure de la table master_data :</h3>";
    echo "<ul>";
    foreach ($columns as $col) {
        echo "<li>{$col['column_name']} ({$col['data_type']})</li>";
    }
    echo "</ul>";
    
    // Compter les catégories existantes (idtype = 3)
    $stmt = $pdo->query("SELECT COUNT(*) FROM master_data WHERE idtype = 3");
    $count = $stmt->fetchColumn();
    
    echo "<p>📊 <strong>Catégories existantes (idtype=3) :</strong> $count</p>";
    
    if ($count == 0) {
        echo "<h3>🚀 Insertion des catégories de test...</h3>";
        
        // Insérer des catégories de test
        $categories = [
            ['FOURN', 'Fournitures de Bureau', '#10B981', 'Papeterie, stylo,agrafeuses, classeurs', 1000],
            ['EQUIP', 'Équipement Informatique', '#3B82F6', 'Ordinateurs, imprimantes, accessoires', 5000],
            ['MOBIL', 'Mobilier', '#F59E0B', 'Bureaux, chaises, rangements', 2000],
            ['MAINT', 'Maintenance', '#EF4444', 'Entretien, réparations, contrats', 800],
            ['TRANS', 'Transport', '#8B5CF6', 'Carburant, transport, livraison', 1200],
            ['COMM', 'Communication', '#06B6D4', 'Télécom, internet, marketing', 600],
            ['FORM', 'Formation', '#84CC16', 'Stages, formations, documentation', 400],
            ['MEDIC', 'Fournitures Médicales', '#F97316', 'Équipements santé, consommables', 1500],
            ['MARK', 'Marketing', '#EC4899', 'Publicité, événements, promotions', 900],
            ['AUTO', 'Autres Dépenses', '#6B7280', 'Frais divers, achats imprévus', 500]
        ];
        
        $stmt = $pdo->prepare("
            INSERT INTO master_data (id, nom, code, couleur, description, idtype, actif, solde, ordre_affichage, icone) 
            VALUES (gen_random_uuid(), ?, ?, ?, ?, 3, true, ?, 0, 'fas fa-tag')
        ");
        
        foreach ($categories as $cat) {
            $stmt->execute($cat);
            echo "<p>✅ Catégorie créée : <strong>{$cat[1]}</strong> ({$cat[0]})</p>";
        }
    } else {
        echo "<p>⚠️ <strong>Catégories déjà présentes, insertion ignorée</strong></p>";
    }
    
    // Vérifier les APIs
    echo "<h3>🔌 Vérification des APIs :</h3>";
    $api_files = [
        'api/master_data_categories.php' => 'Liste des catégories',
        'api/master_data_categories_add.php' => 'Ajout catégorie',
        'api/master_data_categories_update.php' => 'Modification catégorie', 
        'api/master_data_categories_delete.php' => 'Suppression catégorie'
    ];
    
    foreach ($api_files as $file => $desc) {
        if (file_exists($file)) {
            echo "<p>✅ $desc : <code>$file</code></p>";
        } else {
            echo "<p>❌ $desc : <code>$file</code> MANQUANT</p>";
        }
    }
    
    // Vérifier le JavaScript
    echo "<h3>📜 Vérification du JavaScript :</h3>";
    if (file_exists('js/purchases/purchases-categories.js')) {
        echo "<p>✅ JavaScript catégories : <code>js/purchases/purchases-categories.js</code></p>";
    } else {
        echo "<p>❌ JavaScript catégories MANQUANT</p>";
    }
    
    echo "<h2>🎉 Installation terminée !</h2>";
    echo "<p><strong>Prochaines étapes :</strong></p>";
    echo "<ol>";
    echo "<li>Ajouter <code>&lt;script src=\"js/purchases/purchases-categories.js\"&gt;&lt;/script&gt;</code> dans le &lt;head&gt; de index.php</li>";
    echo "<li>Ajouter la fonction <code>function openCategoryModal() { openNouveauCategoryModal(); }</code></li>";
    echo "<li>Tester l'onglet Catégories dans votre navigateur</li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p>❌ <strong>Erreur :</strong> " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
code { background: #f0f0f0; padding: 2px 4px; border-radius: 3px; }
h1, h2, h3 { color: #333; }
ul, ol { padding-left: 20px; }
li { margin: 5px 0; }
</style>