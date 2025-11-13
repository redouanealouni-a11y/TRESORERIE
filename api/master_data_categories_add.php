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

// ✅ Fonctions utilitaires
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

// Vérifier que c'est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    handleError('Seules les requêtes POST sont acceptées pour cette API', 405);
}

try {
    $db = Database::getInstance();
    
    // Récupérer et valider les données POST
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        // Essayer de récupérer depuis $_POST si JSON échoue
        $input = $_POST;
    }
    
    $nom = trim($input['nom'] ?? '');
    $description = trim($input['description'] ?? '');
    
    // 🔧 CORRECTION : Validation des champs obligatoires
    if (empty($nom)) {
        handleError('Le nom de la catégorie est requis', 400);
    }
    
    // Validation de la longueur
    if (strlen($nom) > 255) {
        handleError('Le nom ne peut pas dépasser 255 caractères', 400);
    }
    
    if (strlen($description) > 1000) {
        handleError('La description ne peut pas dépasser 1000 caractères', 400);
    }
    
    // ✅ Vérifier que le nom n'existe pas déjà (idtype = 3)
    $existing = $db->fetchOne(
        "SELECT id FROM master_data WHERE LOWER(nom) = LOWER(?) AND idtype = 3",
        [$nom]
    );
    
    if ($existing) {
        handleError('Une catégorie avec ce nom existe déjà', 400);
    }
    
    // Générer un code unique basé sur le nom
    $code = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $nom), 0, 8));
    if (strlen($code) < 3) $code = 'CAT-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    
    // S'assurer que le code est unique
    $counter = 1;
    $original_code = $code;
    while ($db->fetchOne("SELECT id FROM master_data WHERE code = ? AND idtype = 3", [$code])) {
        $code = $original_code . $counter;
        $counter++;
    }
    
    // ✅ Récupérer le prochain ordre d'affichage
    $max_ordre = $db->fetchOne(
        "SELECT COALESCE(MAX(ordre_affichage), 0) as max_ordre FROM master_data WHERE idtype = 3",
        []
    );
    
    // 🔧 CORRECTION : Champs par défaut pour les catégories
    $idtype = 3; // idtype = 3 pour les catégories
    $actif = true;
    $couleur = '#10B981'; // Vert par défaut pour les catégories
    
    // Générer un UUID
    $id = bin2hex(random_bytes(16));
    $id = substr($id, 0, 8) . '-' . substr($id, 8, 4) . '-' . substr($id, 12, 4) . '-' . substr($id, 16, 4) . '-' . substr($id, 20);
    
    // Commencer la transaction
    $db->beginTransaction();
    
    try {
        // Insérer la nouvelle catégorie
        $result = $db->query(
            "INSERT INTO master_data (
                id, idtype, code, nom, description, couleur, actif, solde, ordre_affichage, created_at, updated_at
            ) VALUES (
                :id, :idtype, :code, :nom, :description, :couleur, :actif, 0.00, :ordre_affichage, NOW(), NOW()
            ) RETURNING id, nom, description, code, couleur, actif, solde, ordre_affichage",
            [
                'id' => $id,
                'idtype' => $idtype,
                'code' => $code,
                'nom' => $nom,
                'description' => $description,
                'couleur' => $couleur,
                'actif' => $actif,
                'ordre_affichage' => ($max_ordre['max_ordre'] ?? 0) + 1
            ]
        );
        
        // Audit trail
        error_log("✅ Catégorie créée: {$nom} (ID: {$id}, Code: {$code}, Couleur: {$couleur})");
        
        // Confirmer la transaction
        $db->commit();
        
        jsonResponse([
            'success' => true,
            'message' => 'Catégorie créée avec succès',
            'data' => $result,
            'audit' => [
                'action' => 'create',
                'entity' => 'master_data',
                'nom' => $nom,
                'id' => $id,
                'code' => $code,
                'couleur' => $couleur,
                'actif' => $actif
            ]
        ]);
        
    } catch (Exception $e) {
        $db->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Erreur API master_data_categories_add.php: " . $e->getMessage());
    handleError('Erreur serveur interne: ' . $e->getMessage(), 500);
}
?>