<?php

// ✅ Bufferiser la sortie pour nettoyer tout HTML inattendu
ob_start();

// ✅ Supprimer les erreurs affichées (évite HTML dans JSON)
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// ✅ Définir ALLOWED_ORIGIN si non défini
if (!defined('ALLOWED_ORIGIN')) {
    define('ALLOWED_ORIGIN', '*'); 
}

require_once __DIR__ . '/../config/database.php';

// ✅ Fonctions utilitaires pour handleError et jsonResponse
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

// ✅ Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    handleError('Seules les requêtes POST sont acceptées pour cette API', 405);
}

try {
    $db = Database::getInstance();
    
    // 🔧 CORRECTION : Récupérer et valider les données POST
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        // Essayer de récupérer depuis $_POST si JSON échoue
        $input = $_POST;
    }
    
    // Traiter l'ID comme string (pas integer) pour les UUID
    $categoryId = trim($input['id'] ?? '');
    
    // ✅ Validation des champs obligatoires - CORRIGÉE
    if (empty($categoryId)) {
        handleError('ID de la catégorie requis', 400);
    }
    
    // Validation basique d'un UUID (format regex simple)
    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $categoryId)) {
        handleError('Format d\'ID invalide (UUID attendu)', 400);
    }
    
    // ✅ Vérifier que la catégorie existe et appartient bien à idtype = 3
    $existingCategory = $db->fetchOne(
        "SELECT id, nom, idtype FROM master_data WHERE id = ?",
        [$categoryId]
    );
    
    if (!$existingCategory) {
        handleError('Catégorie non trouvée', 404);
    }
    
    if ($existingCategory['idtype'] != 3) {
        handleError('Cette catégorie ne peut pas être supprimée (idtype != 3)', 400);
    }
    
    // Commencer la transaction
    $db->beginTransaction();
    
    try {
        // Supprimer la catégorie
        $stmt = $db->query(
            "DELETE FROM master_data WHERE id = ? AND idtype = 3",
            [$categoryId]  // 🔧 CORRECTION : Utiliser l'UUID directement (string)
        );
        
        // Vérifier qu'une ligne a été supprimée
        if ($stmt->rowCount() === 0) {
            throw new Exception('Aucune catégorie supprimée');
        }
        
        // Audit trail
        error_log("✅ Catégorie supprimée: {$existingCategory['nom']} (ID: {$categoryId})");
        
        // Confirmer la transaction
        $db->commit();
        
        jsonResponse([
            'success' => true,
            'message' => 'Catégorie supprimée avec succès',
            'data' => [
                'id' => $categoryId,
                'nom' => $existingCategory['nom']
            ],
            'audit' => [
                'action' => 'delete',
                'entity' => 'master_data',
                'nom' => $existingCategory['nom'],
                'id' => $categoryId
            ]
        ]);
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Erreur API master_data_categories_delete.php: " . $e->getMessage());
    handleError('Erreur serveur interne: ' . $e->getMessage(), 500);
}
?>