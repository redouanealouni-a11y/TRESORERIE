#!/bin/bash
# GUIDE DE TEST RAPIDE - ONGLET CATÉGORIES
# À exécuter depuis la racine du projet TRESORERIE

echo "==============================================="
echo "🚀 GUIDE DE TEST - ONGLET CATÉGORIES"
echo "==============================================="
echo ""

echo "📋 ÉTAPE 1 : Installation de la base de données"
echo "   Ouvrir dans le navigateur :"
echo "   → http://localhost:8080/TRESORERIE/installer_categories.php"
echo ""
echo "   Résultat attendu :"
echo "   ✅ Connexion base de données réussie"
echo "   ✅ 10 catégories de test insérées"
echo "   ✅ APIs et fichiers vérifiés"
echo ""

echo "📋 ÉTAPE 2 : Tests des APIs"
echo "   Ouvrir dans le navigateur :"
echo "   → http://localhost:8080/TRESORERIE/test_categories.php"
echo ""
echo "   Résultat attendu :"
echo "   ✅ 10 catégories trouvées"
echo "   ✅ APIs accessibles (HTTP 200)"
echo "   ✅ Tous les fichiers présents"
echo ""

echo "📋 ÉTAPE 3 : Test de l'application"
echo "   1. Ouvrir : http://localhost:8080/TRESORERIE/"
echo "   2. Cliquer sur l'onglet 'Achat'"
echo "   3. Cliquer sur l'onglet 'Catégorie'"
echo "   4. Vérifier que 10 catégories s'affichent"
echo "   5. Tester le bouton 'Nouvelle Catégorie'"
echo ""

echo "📋 ÉTAPE 4 : Test des fonctionnalités CRUD"
echo "   ✅ Clic sur catégorie → Modal de modification"
echo "   ✅ Bouton supprimer → Confirmation de suppression"
echo "   ✅ Bouton ajouter → Modal d'ajout fonctionnel"
echo ""

echo "==============================================="
echo "🎯 RÉSULTATS ATTENDUS"
echo "==============================================="
echo "✅ Onglet Catégorie = Fonctionnel"
echo "✅ CRUD = Opérationnel"
echo "✅ APIs = Répondent correctement"
echo "✅ Interface = Identique à l'onglet Types"
echo ""

echo "🔧 EN CAS DE PROBLÈME"
echo "1. Vérifier PostgreSQL actif"
echo "2. Vérifier config database.php"
echo "3. Consulter RAPPORT_INTEGRATION_CATEGORIES_FINAL.md"
echo ""

# Test de présence des fichiers critiques
echo "📁 VÉRIFICATION DES FICHIERS CRITIQUES :"
echo ""

files=(
    "api/master_data_categories.php"
    "api/master_data_categories_add.php"
    "api/master_data_categories_update.php"
    "api/master_data_categories_delete.php"
    "js/purchases/purchases-categories.js"
    "index.php"
)

all_good=true
for file in "${files[@]}"; do
    if [ -f "$file" ]; then
        echo "✅ $file"
    else
        echo "❌ $file - MANQUANT"
        all_good=false
    fi
done

echo ""
if [ "$all_good" = true ]; then
    echo "🎉 TOUS LES FICHIERS SONT PRÉSENTS !"
    echo "   → Procéder aux tests dans le navigateur"
else
    echo "⚠️  FICHIERS MANQUANTS DÉTECTÉS"
    echo "   → Réexécuter l'installation complète"
fi

echo ""
echo "==============================================="
echo "Pour plus de détails, voir :"
echo "→ RAPPORT_INTEGRATION_CATEGORIES_FINAL.md"
echo "==============================================="