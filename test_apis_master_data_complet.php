<?php
/**
 * Fichier de test pour les APIs master_data_add, update et delete
 */

echo "<h1>🧪 Test complet des APIs Master Data</h1>";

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

echo "<h2>2. Récupération des types existants</h2>";
try {
    $types = $db->fetchAll("SELECT * FROM master_data WHERE idtype = 1 ORDER BY id DESC LIMIT 3");
    
    if (empty($types)) {
        echo "<p style='color: orange;'>⚠️ Aucun type trouvé, création d'un type de test...</p>";
        
        // Créer un type de test
        $db->query(
            "INSERT INTO master_data (idtype, nom, description, couleur, actif, solde, ordre_affichage) VALUES (1, ?, ?, '#3B82F6', true, 0, 1)",
            ['Type Test', 'Type créé pour les tests']
        );
        
        // Récupérer le type créé
        $types = $db->fetchAll("SELECT * FROM master_data WHERE idtype = 1 ORDER BY id DESC LIMIT 1");
    }
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Nom</th><th>Code</th><th>Description</th><th>Actions</th></tr>";
    
    foreach ($types as $type) {
        echo "<tr>";
        echo "<td>" . $type['id'] . "</td>";
        echo "<td>" . htmlspecialchars($type['nom']) . "</td>";
        echo "<td>" . htmlspecialchars($type['code']) . "</td>";
        echo "<td>" . htmlspecialchars($type['description']) . "</td>";
        echo "<td>";
        echo "<button onclick='testUpdate(" . $type['id'] . ")'>✏️ Modifier</button> ";
        echo "<button onclick='testDelete(" . $type['id'] . ", \"" . addslashes($type['nom']) . "\")'>🗑️ Supprimer</button>";
        echo "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erreur: " . $e->getMessage() . "</p>";
}

echo "<h2>3. Test des APIs</h2>";

echo "<h3>3.1. Test API Ajout (master_data_add.php)</h3>";
echo "<button onclick='testAdd()'>📝 Créer un nouveau type</button>";

echo "<h3>3.2. Test API Modification (master_data_update.php)</h3>";
echo "<p>Cliquez sur '✏️ Modifier' dans le tableau ci-dessus</p>";

echo "<h3>3.3. Test API Suppression (master_data_delete.php)</h3>";
echo "<p>Cliquez sur '🗑️ Supprimer' dans le tableau ci-dessus</p>";

echo "<h2>4. Résultats des tests</h2>";
echo "<div id='testResults' style='background: #f5f5f5; padding: 10px; border: 1px solid #ddd; min-height: 200px;'>";
echo "<p>Les résultats des tests apparaîtront ici...</p>";
echo "</div>";

?>

<script>
function addResult(message, type = 'info') {
    const results = document.getElementById('testResults');
    const timestamp = new Date().toLocaleTimeString();
    const color = type === 'success' ? 'green' : type === 'error' ? 'red' : 'blue';
    results.innerHTML += `<p style='color: ${color};'>[${timestamp}] ${message}</p>`;
    results.scrollTop = results.scrollHeight;
}

async function testAdd() {
    addResult('🔄 Test ajout type...');
    
    try {
        const response = await fetch('api/master_data_add.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                nom: 'Test Type API ' + Date.now(),
                description: 'Type créé via test API'
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            addResult('✅ Type ajouté avec succès: ' + data.data.nom, 'success');
        } else {
            addResult('❌ Erreur ajout: ' + data.message, 'error');
        }
    } catch (error) {
        addResult('❌ Erreur connexion: ' + error.message, 'error');
    }
}

async function testUpdate(typeId) {
    addResult(`🔄 Test modification type ID ${typeId}...`);
    
    try {
        const response = await fetch('api/master_data_update.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: typeId,
                nom: 'Type Modifié ' + Date.now(),
                description: 'Description modifiée',
                couleur: '#FF6B6B',
                code: 'MOD' + Date.now()
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            addResult('✅ Type modifié avec succès: ' + data.data.nom, 'success');
        } else {
            addResult('❌ Erreur modification: ' + data.message, 'error');
        }
    } catch (error) {
        addResult('❌ Erreur connexion: ' + error.message, 'error');
    }
}

async function testDelete(typeId, typeName) {
    if (!confirm(`Supprimer le type "${typeName}" ?`)) {
        return;
    }
    
    addResult(`🔄 Test suppression type ID ${typeId}...`);
    
    try {
        const response = await fetch('api/master_data_delete.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: typeId
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            addResult('✅ Type supprimé avec succès: ' + data.data.deleted_nom, 'success');
            // Recharger la page après 2 secondes
            setTimeout(() => location.reload(), 2000);
        } else {
            addResult('❌ Erreur suppression: ' + data.message, 'error');
        }
    } catch (error) {
        addResult('❌ Erreur connexion: ' + error.message, 'error');
    }
}
</script>

<hr>
<p><a href='api/master_data.php'>📋 Voir tous les types (API existante)</a></p>
<p><a href='test_database_connection.php'>🔍 Test base de données</a></p>
<p><a href='test_api_master_data_add.php'>🧪 Test spécifique ajout</a></p>