<?php

// ✅ SOLUTION: Bufferiser la sortie pour nettoyer tout HTML inattendu
ob_start();

// ✅ SOLUTION: Supprimer les erreurs affichées (évite HTML dans JSON)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// ✅ SOLUTION: Définir ALLOWED_ORIGIN si non défini
if (!defined('ALLOWED_ORIGIN')) {
    define('ALLOWED_ORIGIN', '*'); 
}

require_once __DIR__ . '/../config/database.php';

// ✅ SOLUTION: Fonctions utilitaires pour handleError et jsonResponse
if (!function_exists('handleError')) {
    function handleError($message, $statusCode = 400) {
        if (ob_get_level()) ob_clean(); // Nettoie buffer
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
        if (ob_get_level()) ob_clean(); // Nettoie buffer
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
    
    // Debug: log des paramètres reçus
    error_log("🔍 API types: method={$method}, action=" . ($_GET['action'] ?? 'null'));
    
    // GET /api/master_data - Récupérer tous les types d'achats (idtype = 1)
    if ($method === 'GET' && (!isset($_GET['action']) || $_GET['action'] === null)) {
        $includeInactive = $_GET['include_inactive'] ?? false;
        
        $whereClause = $includeInactive ? "idtype = 1" : "idtype = 1 AND (actif IS NULL OR actif = true)";
        
        $types = $db->fetchAll(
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

        // Formater les données pour l'affichage (même format que categories)
        $formatted_types = array_map(function($type) {
            return [
                'id' => $type['id'],
                'idtype' => (int)$type['idtype'],
                'code' => $type['code'] ?: '',
                'nom' => $type['nom'] ?: '',
                'description' => $type['description'] ?: '',
                'iconeii' => $type['iconeii'] ?: '',
                'couleur' => $type['couleur'] ?: '#3B82F6', // Couleur par défaut
                'actif' => (bool)($type['actif'] ?? true),
                'ordre_affichage' => (int)($type['ordre_affichage'] ?? 0),
                'created_at' => $type['created_at'],
                'updated_at' => $type['updated_at'],
                'icone' => $type['icone'] ?: '',
                'solde' => (float)($type['solde'] ?: 0.00)
            ];
        }, $types);

        jsonResponse([
            'success' => true,
            'data' => $formatted_types,
            'count' => count($formatted_types),
            'total' => count($formatted_types)
        ]);
    }
    
    // GET /api/master_data?id={id} - Récupérer un type par ID (UUID ou numérique)
    elseif ($method === 'GET' && isset($_GET['id'])) {
        $id = $_GET['id'];
        
        // Validation de l'ID (peut être UUID ou numérique)
        if (empty($id) || $id === 'undefined' || $id === 'null') {
            handleError('ID du type requis et valide', 400);
        }
        
        // Validation UUID (format standard) ou numérique
        $isValidUUID = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id);
        $isNumeric = is_numeric($id);
        
        if (!$isValidUUID && !$isNumeric) {
            handleError('ID doit être un UUID valide ou un nombre', 400);
        }
        
        // Utiliser l'ID directement (pas de conversion intval)
        $type = $db->fetchOne(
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
            WHERE id = ? AND idtype = 1",
            [$id]
        );

        if (!$type) {
            handleError('Type non trouvé avec ID: ' . $id, 404);
        }

        jsonResponse(['success' => true, 'data' => $type]);
    }
    
    else {
        handleError('Action non supportée. Utilisez GET pour récupérer les types', 405);
    }

} catch (Exception $e) {
    error_log('Erreur API Types: ' . $e->getMessage());
    handleError('Erreur serveur interne: ' . $e->getMessage(), 500);
}
?>