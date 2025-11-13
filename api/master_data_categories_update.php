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
    $nom = trim($input['nom'] ?? '');
    $description = trim($input['description'] ?? '');
    
    // ✅ Validation des champs obligatoires - CORRIGÉE
    if (empty($categoryId)) {
        handleError('ID de la catégorie requis', 400);
    }
    
    // Validation basique d'un UUID (format regex simple)
    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $categoryId)) {
        handleError('Format d\'ID invalide (UUID attendu)', 400);
    }
    
    if (empty($nom)) {
        handleError('Le nom de la catégorie est requis', 400);
    }
    
    if (strlen($nom) > 255) {
        handleError('Le nom ne peut pas dépasser 255 caractères', 400);
    }
    
    if (strlen($description) > 1000) {
        handleError('La description ne peut pas dépasser 1000 caractères', 400);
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
        handleError('Cette catégorie ne peut pas être modifiée (idtype != 3)', 400);
    }
    
    // ✅ Vérifier l'unicité du nom (sauf pour la catégorie en cours de modification)
    $nameConflict = $db->fetchOne(
        "SELECT id FROM master_data WHERE LOWER(nom) = LOWER(?) AND id != ? AND idtype = 3",
        [$nom, $categoryId]
    );
    
    if ($nameConflict) {
        handleError('Une catégorie avec ce nom existe déjà', 400);
    }
    
    // Commencer la transaction
    $db->beginTransaction();
    
    try {
        // Mettre à jour la catégorie
        $result = $db->query(
            "UPDATE master_data SET
                nom = :nom,
                description = :description,
                updated_at = NOW()
            WHERE id = :id AND idtype = 3
            RETURNING id, nom, description, code, couleur, actif, solde, ordre_affichage",
            [
                'id' => $categoryId,
                'nom' => $nom,
                'description' => $description
            ]
        );
        
        // Vérifier qu'une ligne a été modifiée
        if (!$result || count($result) === 0) {
            throw new Exception('Aucune catégorie mise à jour');
        }
        
        // Audit trail
        error_log("✅ Catégorie modifiée: {$nom} (ID: {$categoryId})");
        
        // Confirmer la transaction
        $db->commit();
        
        jsonResponse([
            'success' => true,
            'message' => 'Catégorie modifiée avec succès',
            'data' => $result,
            'audit' => [
                'action' => 'update',
                'entity' => 'master_data',
                'nom' => $nom,
                'id' => $categoryId
            ]
        ]);
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Erreur API master_data_categories_update.php: " . $e->getMessage());
    handleError('Erreur serveur interne: ' . $e->getMessage(), 500);
}
?>