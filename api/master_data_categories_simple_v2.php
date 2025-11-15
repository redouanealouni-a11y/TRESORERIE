<?php

// ✅ VERSION SIMPLIFIÉE - PRÉCÉDENCE SIMPLE COMME LES TYPES
ob_start();

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

if (!defined('ALLOWED_ORIGIN')) {
    define('ALLOWED_ORIGIN', '*'); 
}

require_once __DIR__ . '/../config/database.php';

// Fonctions utilitaires
if (!function_exists('handleError')) {
    function handleError($message, $statusCode = 400) {
        if (ob_get_level()) ob_clean();
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8'); 
        echo json_encode([
            'success' => false,
            'error' => true,
            'message' => $message
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('jsonResponse')) {
    function jsonResponse($data) {
        if (ob_get_level()) ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (php_sapi_name() !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: ' . ALLOWED_ORIGIN);
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, Authorization');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    $db = Database::getInstance();
    $method = $_SERVER['REQUEST_METHOD'];
    
    // Debug
    error_log("🔍 API Categories V2: method={$method}, action=" . ($_GET['action'] ?? 'null') . ", id=" . ($_GET['id'] ?? 'null'));
    
    // ✅ PRIORITÉ: Récupérer une catégorie par ID (si id est présent)
    if ($method === 'GET' && isset($_GET['id'])) {
        $id = $_GET['id'];
        
        if (empty($id) || $id === 'undefined' || $id === 'null') {
            handleError('ID de la catégorie requis et valide', 400);
        }
        
        // Validation UUID ou numérique
        $isValidUUID = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id);
        $isNumeric = is_numeric($id);
        
        if (!$isValidUUID && !$isNumeric) {
            handleError('ID doit être un UUID valide ou un nombre', 400);
        }
        
        $categorie = $db->fetchOne(
            "SELECT 
                id,
                idtype,
                code,
                nom,
                description,
                iconeii,
                couleur,
                actif,
                ordre_affichage,
                created_at,
                updated_at,
                icone,
                solde
            FROM master_data 
            WHERE id = ? AND idtype = 3",
            [$id]
        );
        
        if (!$categorie) {
            handleError('Catégorie non trouvée', 404);
        }
        
        // Formatage identique aux types
        $formatted_categorie = [
            'id' => $categorie['id'],
            'idtype' => (int)$categorie['idtype'],
            'code' => $categorie['code'] ?: '',
            'nom' => $categorie['nom'] ?: '',
            'description' => $categorie['description'] ?: '',
            'iconeii' => $categorie['iconeii'] ?: '',
            'couleur' => $categorie['couleur'] ?: '#10B981', // Couleur par défaut pour catégories
            'actif' => (bool)($categorie['actif'] ?? true),
            'ordre_affichage' => (int)($categorie['ordre_affichage'] ?? 0),
            'created_at' => $categorie['created_at'],
            'updated_at' => $categorie['updated_at'],
            'icone' => $categorie['icone'] ?: '',
            'solde' => (float)($categorie['solde'] ?: 0.00)
        ];
        
        jsonResponse(['success' => true, 'data' => $formatted_categorie]);
    }
    
    // ✅ Récupérer toutes les catégories (si aucun id) - IDENTIQUE AUX TYPES
    elseif ($method === 'GET' && (!isset($_GET['action']) || $_GET['action'] === null)) {
        $includeInactive = $_GET['include_inactive'] ?? false;
        
        // ⭐ SEULE DIFFÉRENCE: idtype = 3 au lieu de idtype = 1
        $whereClause = $includeInactive ? "idtype = 3" : "idtype = 3 AND (actif IS NULL OR actif = true)";
        
        $categories = $db->fetchAll(
            "SELECT 
                id,
                idtype,
                code,
                nom,
                description,
                iconeii,
                couleur,
                actif,
                ordre_affichage,
                created_at,
                updated_at,
                icone,
                solde
            FROM master_data 
            WHERE {$whereClause}
            ORDER BY ordre_affichage ASC, nom ASC"
        );

        // Formatage identique aux types
        $formatted_categories = array_map(function($categorie) {
            return [
                'id' => $categorie['id'],
                'idtype' => (int)$categorie['idtype'],
                'code' => $categorie['code'] ?: '',
                'nom' => $categorie['nom'] ?: '',
                'description' => $categorie['description'] ?: '',
                'iconeii' => $categorie['iconeii'] ?: '',
                'couleur' => $categorie['couleur'] ?: '#10B981', // Couleur par défaut pour catégories
                'actif' => (bool)($categorie['actif'] ?? true),
                'ordre_affichage' => (int)($categorie['ordre_affichage'] ?? 0),
                'created_at' => $categorie['created_at'],
                'updated_at' => $categorie['updated_at'],
                'icone' => $categorie['icone'] ?: '',
                'solde' => (float)($categorie['solde'] ?: 0.00)
            ];
        }, $categories);

        jsonResponse([
            'success' => true,
            'data' => $formatted_categories,
            'count' => count($formatted_categories),
            'total' => count($formatted_categories)
        ]);
    }
    
    // 🚫 SIMPLE: Pas d'autres opérations pour l'instant (comme les types)
    else {
        handleError('Action non supportée. Utilisez GET pour récupérer les catégories', 405);
    }

} catch (Exception $e) {
    error_log('Erreur API Categories V2: ' . $e->getMessage());
    handleError('Erreur serveur interne: ' . $e->getMessage(), 500);
}
?>