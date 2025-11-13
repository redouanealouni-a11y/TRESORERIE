<?php
/**
 * SCRIPT DE DONNÉES DE TEST - CATÉGORIES (idtype = 3)
 * Insère des catégories exemples dans master_data pour l'onglet Catégories
 */

echo "<h2>🏷️ SCRIPT DE DONNÉES DE TEST - CATÉGORIES</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 40px; }
    .success { color: #27ae60; background: #d5f4e6; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .error { color: #e74c3c; background: #fadbd8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .warning { color: #f39c12; background: #fef9e7; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .info { color: #3498db; background: #ebf3fd; padding: 10px; border-radius: 5px; margin: 10px 0; }
</style>";

try {
    // Connexion à la base de données
    $pdo = new PDO(
        "pgsql:host=localhost;port=5432;dbname=caisse_regie", 
        "postgres", 
        "admin",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    echo "<div class='success'>✅ Connexion PostgreSQL réussie</div>";
    
    // Vérifier que la table master_data existe
    $tables = $pdo->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public' AND table_name = 'master_data'")->fetch();
    
    if (!$tables) {
        throw new Exception("La table 'master_data' n'existe pas");
    }
    
    echo "<div class='success'>✅ Table 'master_data' trouvée</div>";
    
    // Compter les catégories existantes (idtype = 3)
    $categories_count = $pdo->query("SELECT COUNT(*) FROM master_data WHERE idtype = 3")->fetchColumn();
    echo "<div class='info'>ℹ️ Catégories existantes: $categories_count</div>";
    
    // Catégories à insérer
    $categories_a_creer = [
        [
            'nom' => 'Fournitures de Bureau',
            'description' => 'Papier, stylos, cartouches d\'encre et autres fournitures administratives',
            'code' => 'FOURN',
            'couleur' => '#3B82F6',
            'solde' => 1250.50
        ],
        [
            'nom' => 'Équipement Informatique',
            'description' => 'Ordinateurs, imprimantes, logiciels et périphériques',
            'code' => 'INFO',
            'couleur' => '#8B5CF6',
            'solde' => 8750.25
        ],
        [
            'nom' => 'Mobilier',
            'description' => 'Bureaux, chaises, armoires et mobilier de bureau',
            'code' => 'MOBILIER',
            'couleur' => '#F59E0B',
            'solde' => 3250.00
        ],
        [
            'nom' => 'Maintenance et Réparation',
            'description' => 'Entretien et réparation des équipements et locaux',
            'code' => 'MAINT',
            'couleur' => '#10B981',
            'solde' => 1875.75
        ],
        [
            'nom' => 'Transport et Déplacement',
            'description' => 'Frais de transport, carburant et déplacements professionnels',
            'code' => 'TRANSPORT',
            'couleur' => '#EF4444',
            'solde' => 2100.00
        ],
        [
            'nom' => 'Communication',
            'description' => 'Téléphone, internet, abonnements et frais de communication',
            'code' => 'COM',
            'couleur' => '#06B6D4',
            'solde' => 950.30
        ],
        [
            'nom' => 'Formation et Développement',
            'description' => 'Formations, séminaires et développement professionnel',
            'code' => 'FORMATION',
            'couleur' => '#84CC16',
            'solde' => 1500.00
        ],
        [
            'nom' => 'Fournitures Médicales',
            'description' => 'Équipements médicaux, matériel de soin et fournitures santé',
            'code' => 'MEDICAL',
            'couleur' => '#EC4899',
            'solde' => 3250.80
        ],
        [
            'nom' => 'Marketing et Publicité',
            'description' => 'Publicité, communication marketing et promotion',
            'code' => 'MARKETING',
            'couleur' => '#F97316',
            'solde' => 2750.00
        ],
        [
            'nom' => 'Autres Dépenses',
            'description' => 'Dépenses diverses et autres frais opérationnels',
            'code' => 'AUTRES',
            'couleur' => '#6B7280',
            'solde' => 125.45
        ]
    ];
    
    echo "<h3>🎯 Catégories à créer</h3>";
    echo "<div class='info'>Nombre de catégories: " . count($categories_a_creer) . "</div>";
    
    $categories_inserees = 0;
    $categories_ignorees = 0;
    $erreurs = [];
    
    foreach ($categories_a_creer as $index => $categorie) {
        try {
            // Vérifier si la catégorie existe déjà
            $existe = $pdo->query("SELECT id FROM master_data WHERE LOWER(nom) = LOWER('{$categorie['nom']}') AND idtype = 3")->fetch();
            
            if ($existe) {
                echo "<div class='warning'>⚠️ Catégorie déjà existante: {$categorie['nom']}</div>";
                $categories_ignorees++;
                continue;
            }
            
            // Générer un UUID
            $id = bin2hex(random_bytes(16));
            $id = substr($id, 0, 8) . '-' . substr($id, 8, 4) . '-' . substr($id, 12, 4) . '-' . substr($id, 16, 4) . '-' . substr($id, 20);
            
            // Générer un code unique
            $code = $categorie['code'];
            $code_counter = 1;
            while ($pdo->query("SELECT id FROM master_data WHERE code = '$code' AND idtype = 3")->fetch()) {
                $code = $categorie['code'] . $code_counter;
                $code_counter++;
            }
            
            // Récupérer le prochain ordre
            $max_ordre = $pdo->query("SELECT COALESCE(MAX(ordre_affichage), 0) as max_ordre FROM master_data WHERE idtype = 3")->fetch();
            $nouvel_ordre = ($max_ordre['max_ordre'] ?? 0) + 1;
            
            // Insérer la catégorie
            $stmt = $pdo->prepare("
                INSERT INTO master_data (
                    id, idtype, code, nom, description, couleur, actif, solde, ordre_affichage, created_at, updated_at
                ) VALUES (
                    ?, 3, ?, ?, ?, ?, true, ?, ?, NOW(), NOW()
                )
            ");
            
            $stmt->execute([
                $id,
                $code,
                $categorie['nom'],
                $categorie['description'],
                $categorie['couleur'],
                $categorie['solde'],
                $nouvel_ordre
            ]);
            
            echo "<div class='success'>✅ Catégorie créée: {$categorie['nom']} (Code: $code, Couleur: {$categorie['couleur']})</div>";
            $categories_inserees++;
            
        } catch (Exception $e) {
            $erreur = "Erreur pour {$categorie['nom']}: " . $e->getMessage();
            echo "<div class='error'>❌ $erreur</div>";
            $erreurs[] = $erreur;
        }
    }
    
    // Résumé final
    echo "<h3>📊 RÉSUMÉ</h3>";
    echo "<div class='info'>📝 Catégories créées avec succès: $categories_inserees</div>";
    echo "<div class='warning'>⚠️ Catégories ignorées (déjà existantes): $categories_ignorees</div>";
    echo "<div class='error'>❌ Erreurs: " . count($erreurs) . "</div>";
    
    if (count($erreurs) > 0) {
        echo "<h4>Détails des erreurs:</h4>";
        echo "<ul>";
        foreach ($erreurs as $erreur) {
            echo "<li class='error'>$erreur</li>";
        }
        echo "</ul>";
    }
    
    // Vérification finale
    $nouveau_compte = $pdo->query("SELECT COUNT(*) FROM master_data WHERE idtype = 3")->fetchColumn();
    echo "<div class='success'>🎉 Total catégories dans la base: $nouveau_compte</div>";
    
    // Affichage des catégories créées
    echo "<h3>📋 CATÉGORIES DISPONIBLES</h3>";
    $categories = $pdo->query("
        SELECT nom, code, couleur, solde, actif 
        FROM master_data 
        WHERE idtype = 3 
        ORDER BY ordre_affichage, nom
    ")->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-top: 10px;'>";
    echo "<tr style='background-color: #f8f9fa;'>";
    echo "<th style='padding: 10px;'>Nom</th>";
    echo "<th style='padding: 10px;'>Code</th>";
    echo "<th style='padding: 10px;'>Couleur</th>";
    echo "<th style='padding: 10px;'>Solde</th>";
    echo "<th style='padding: 10px;'>Actif</th>";
    echo "</tr>";
    
    foreach ($categories as $categorie) {
        $couleur_preview = "<div style='width: 20px; height: 20px; background-color: {$categorie['couleur']}; border-radius: 50%; display: inline-block;'></div>";
        $solde_formatted = number_format($categorie['solde'], 2, ',', ' ') . ' €';
        
        echo "<tr>";
        echo "<td style='padding: 8px;'>{$categorie['nom']}</td>";
        echo "<td style='padding: 8px;'>" . ($categorie['code'] ?: 'N/A') . "</td>";
        echo "<td style='padding: 8px;'>$couleur_preview {$categorie['couleur']}</td>";
        echo "<td style='padding: 8px;'>$solde_formatted</td>";
        echo "<td style='padding: 8px; text-align: center;'>" . ($categorie['actif'] ? '✅' : '❌') . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    echo "<h3>🎯 PROCHAINES ÉTAPES</h3>";
    echo "<div class='info'>1. Rechargez votre application (Ctrl+F5)</div>";
    echo "<div class='info'>2. Allez dans l'onglet \"Achat\" → \"Catégories\"</div>";
    echo "<div class='info'>3. Vous devriez voir toutes les catégories créées</div>";
    echo "<div class='info'>4. Testez les fonctionnalités \"Modifier\" et \"Supprimer\"</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Erreur: " . $e->getMessage() . "</div>";
    echo "<div class='warning'>💡 Vérifiez que PostgreSQL est démarré et accessible</div>";
}

echo "<hr>";
echo "<div class='info'>📊 Script exécuté le: " . date('Y-m-d H:i:s') . "</div>";
?>