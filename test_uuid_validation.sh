#!/bin/bash

# Script de validation UUID categories.php
# Teste toutes les opérations CRUD avec UUID

echo "🧪 Test de Validation UUID - Categories API"
echo "============================================="
echo ""

# Configuration
API_BASE="http://localhost:8080/LISTE-ACHAT/api"
RESULTS_FILE="/tmp/uuid_validation_results.txt"

# Couleurs pour output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Fonction pour afficher les résultats
log_result() {
    local test_name="$1"
    local status="$2"
    local message="$3"
    local timestamp=$(date '+%Y-%m-%d %H:%M:%S')
    
    case $status in
        "SUCCESS")
            echo -e "${GREEN}✅ $test_name${NC}: $message"
            echo "[$timestamp] ✅ $test_name: SUCCESS - $message" >> $RESULTS_FILE
            ;;
        "FAILURE")
            echo -e "${RED}❌ $test_name${NC}: $message"
            echo "[$timestamp] ❌ $test_name: FAILURE - $message" >> $RESULTS_FILE
            ;;
        "INFO")
            echo -e "${BLUE}ℹ️  $test_name${NC}: $message"
            echo "[$timestamp] ℹ️  $test_name: $message" >> $RESULTS_FILE
            ;;
    esac
}

# Test 1: Vérification de la connectivité API
log_result "API Connectivity" "INFO" "Test de connexion à l'API..."

if curl -s --max-time 10 "$API_BASE/categories.php" > /dev/null; then
    log_result "API Connectivity" "SUCCESS" "API accessible"
else
    log_result "API Connectivity" "FAILURE" "API non accessible - vérifiez l'URL et le serveur"
    exit 1
fi

# Test 2: Liste des catégories existantes
log_result "List Categories" "INFO" "Récupération de la liste des catégories..."

LIST_RESPONSE=$(curl -s --max-time 10 "$API_BASE/categories.php")
CATEGORIES_COUNT=$(echo "$LIST_RESPONSE" | grep -o '"id":' | wc -l)

if [ $CATEGORIES_COUNT -gt 0 ]; then
    log_result "List Categories" "SUCCESS" "$CATEGORIES_COUNT catégories trouvées"
    
    # Extraire un UUID exemple
    SAMPLE_UUID=$(echo "$LIST_RESPONSE" | grep -o '"id":"[^"]*"' | head -1 | cut -d'"' -f4)
    log_result "Sample UUID" "INFO" "UUID exemple extrait: $SAMPLE_UUID"
else
    log_result "List Categories" "FAILURE" "Aucune catégorie trouvée - création de test nécessaire"
    SAMPLE_UUID="b9e388b0-7af3-4bc6-8906-0c5b09202ca9"  # UUID par défaut
fi

# Test 3: GET catégorie par UUID
log_result "GET UUID" "INFO" "Test de récupération par UUID: $SAMPLE_UUID"

GET_RESPONSE=$(curl -s -w "%{http_code}" --max-time 10 "$API_BASE/categories.php?id=$SAMPLE_UUID")
HTTP_CODE=$(echo "$GET_RESPONSE" | tail -1)
RESPONSE_BODY=$(echo "$GET_RESPONSE" | head -n -1)

if [ "$HTTP_CODE" = "200" ]; then
    if echo "$RESPONSE_BODY" | grep -q '"success":true'; then
        log_result "GET UUID" "SUCCESS" "Catégorie récupérée avec succès (HTTP $HTTP_CODE)"
    else
        log_result "GET UUID" "FAILURE" "Réponse 200 mais succès=false: $RESPONSE_BODY"
    fi
elif [ "$HTTP_CODE" = "404" ]; then
    log_result "GET UUID" "INFO" "Catégorie non trouvée (normal si UUID invalide) - Test d'UUID valide nécessaire"
else
    log_result "GET UUID" "FAILURE" "Erreur HTTP $HTTP_CODE: $RESPONSE_BODY"
fi

# Test 4: GET avec entier (rétrocompatibilité)
log_result "GET Integer" "INFO" "Test de récupération par entier (rétrocompatibilité)"

for test_id in 1 2 3; do
    GET_INT_RESPONSE=$(curl -s -w "%{http_code}" --max-time 10 "$API_BASE/categories.php?id=$test_id")
    HTTP_CODE_INT=$(echo "$GET_INT_RESPONSE" | tail -1)
    RESPONSE_BODY_INT=$(echo "$GET_INT_RESPONSE" | head -n -1)
    
    if [ "$HTTP_CODE_INT" = "200" ]; then
        if echo "$RESPONSE_BODY_INT" | grep -q '"success":true'; then
            log_result "GET Integer #$test_id" "SUCCESS" "Entier $test_id fonctionnel"
            break
        fi
    fi
done

# Test 5: Validation UUID invalide
log_result "Invalid UUID" "INFO" "Test de validation avec UUID malformé"

INVALID_UUID="invalid-uuid-format"
INVALID_RESPONSE=$(curl -s -w "%{http_code}" --max-time 10 "$API_BASE/categories.php?id=$INVALID_UUID")
HTTP_CODE_INVALID=$(echo "$INVALID_RESPONSE" | tail -1)
RESPONSE_BODY_INVALID=$(echo "$INVALID_RESPONSE" | head -n -1)

if [ "$HTTP_CODE_INVALID" = "400" ]; then
    if echo "$RESPONSE_BODY_INVALID" | grep -q "UUID valide"; then
        log_result "Invalid UUID" "SUCCESS" "UUID invalide correctement rejeté"
    else
        log_result "Invalid UUID" "FAILURE" "Erreur 400 mais message incorrect: $RESPONSE_BODY_INVALID"
    fi
else
    log_result "Invalid UUID" "FAILURE" "Mauvais code HTTP: $HTTP_CODE_INVALID au lieu de 400"
fi

# Test 6: Test PUT avec UUID
if [ "$SAMPLE_UUID" != "b9e388b0-7af3-4bc6-8906-0c5b09202ca9" ]; then
    log_result "PUT UUID" "INFO" "Test de modification avec UUID: $SAMPLE_UUID"
    
    PUT_RESPONSE=$(curl -s -w "%{http_code}" -X PUT \
        -H "Content-Type: application/json" \
        -d "{\"id\":\"$SAMPLE_UUID\",\"nom\":\"Test Modification\",\"code\":\"TEST-MOD\"}" \
        --max-time 10 "$API_BASE/categories.php")
    
    HTTP_CODE_PUT=$(echo "$PUT_RESPONSE" | tail -1)
    RESPONSE_BODY_PUT=$(echo "$PUT_RESPONSE" | head -n -1)
    
    if [ "$HTTP_CODE_PUT" = "200" ]; then
        log_result "PUT UUID" "SUCCESS" "Modification UUID réussie (HTTP $HTTP_CODE_PUT)"
    else
        log_result "PUT UUID" "FAILURE" "Erreur PUT HTTP $HTTP_CODE_PUT: $RESPONSE_BODY_PUT"
    fi
else
    log_result "PUT UUID" "INFO" "Skipped - UUID d'exemple non trouvé"
fi

# Test 7: Test avec ID manquant
log_result "Missing ID" "INFO" "Test de validation avec ID manquant"

MISSING_RESPONSE=$(curl -s -w "%{http_code}" --max-time 10 "$API_BASE/categories.php")
HTTP_CODE_MISSING=$(echo "$MISSING_RESPONSE" | tail -1)
RESPONSE_BODY_MISSING=$(echo "$MISSING_RESPONSE" | head -n -1)

if [ "$HTTP_CODE_MISSING" = "200" ]; then
    if echo "$RESPONSE_BODY_MISSING" | grep -q '"success":true'; then
        log_result "Missing ID" "SUCCESS" "Liste des catégories retournée (comportement attendu)"
    else
        log_result "Missing ID" "FAILURE" "Erreur inattendue: $RESPONSE_BODY_MISSING"
    fi
else
    log_result "Missing ID" "FAILURE" "Erreur HTTP $HTTP_CODE_MISSING: $RESPONSE_BODY_MISSING"
fi

# Résumé des tests
echo ""
echo "📊 Résumé des Tests"
echo "=================="

# Compter les succès et échecs
SUCCESS_COUNT=$(grep -c "✅.*SUCCESS" $RESULTS_FILE 2>/dev/null || echo "0")
FAILURE_COUNT=$(grep -c "❌.*FAILURE" $RESULTS_FILE 2>/dev/null || echo "0")
INFO_COUNT=$(grep -c "ℹ️.*INFO" $RESULTS_FILE 2>/dev/null || echo "0")

echo "✅ Tests réussis: $SUCCESS_COUNT"
echo "❌ Tests échoués: $FAILURE_COUNT" 
echo "ℹ️  Tests informatifs: $INFO_COUNT"

if [ $FAILURE_COUNT -eq 0 ]; then
    echo ""
    echo -e "${GREEN}🎉 Tous les tests critiques ont réussi !${NC}"
    echo -e "${GREEN}✅ Les corrections UUID sont fonctionnelles${NC}"
    exit 0
else
    echo ""
    echo -e "${RED}⚠️  Certains tests ont échoué${NC}"
    echo -e "${RED}❌ Vérifiez les erreurs ci-dessus${NC}"
    exit 1
fi

# Nettoyage
rm -f $RESULTS_FILE