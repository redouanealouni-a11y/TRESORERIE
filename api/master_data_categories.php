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

try {
    $db = Database::getInstance();
    
    // GET /api/master_data_categories.php - Récupérer toutes les catégories (idtype = 3)
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && (!isset($_GET['action']) || $_GET['action'] === null)) {
        
        $includeInactive = $_GET['include_inactive'] ?? false;
        
        // 🔧 CORRECTION : Filtrer par idtype = 3 pour les catégories
        $whereClause = $includeInactive ? "idtype = 3" : "idtype = 3 AND (actif IS NULL OR actif = true)";
        
        $categories = $db->fetchAll(
            "SELECT 
                id,
                nom,
                description,
                code,
                couleur,
                actif,
                solde,
                ordre_affichage,
                created_at,
                updated_at
            FROM master_data 
            WHERE {$whereClause}
            ORDER BY ordre_affichage ASC, nom ASC
            ",
            []
        );
        
        jsonResponse([
            'success' => true,
            'data' => $categories,
            'total' => count($categories),
            'filters' => [
                'idtype' => 3,
                'include_inactive' => $includeInactive
            ]
        ]);
    }
    
    // GET /api/master_data_categories.php?id=... - Récupérer une catégorie spécifique
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
        $id = trim($_GET['id']);
        
        if (empty($id)) {
            handleError('ID de la catégorie requis', 400);
        }
        
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)) {
            handleError('Format d\'ID invalide (UUID attendu)', 400);
        }
        
        $category = $db->fetchOne(
            "SELECT 
                id, 
                nom, 
                description, 
                code, 
                couleur, 
                actif, 
                solde
            FROM master_data 
            WHERE id = ? AND idtype = 3",
            [$id]
        );
        
        if (!$category) {
            handleError('Catégorie non trouvée', 404);
        }
        
        jsonResponse([
            'success' => true,
            'data' => $category
        ]);
    }
    
    // POST /api/master_data_categories.php - Créer une nouvelle catégorie
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Vérifier le JSON d'entrée
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $input = $_POST;
        }
        
        $nom = trim($input['nom'] ?? '');
        $description = trim($input['description'] ?? '');
        
        // Validation des champs obligatoires
        if (empty($nom)) {
            handleError('Le nom de la catégorie est requis', 400);
        }
        
        if (strlen($nom) > 255) {
            handleError('Le nom ne peut pas dépasser 255 caractères', 400);
        }
        
        if (strlen($description) > 1000) {
            handleError('La description ne peut pas dépasser 1000 caractères', 400);
        }
        
        // Vérifier que le nom n'existe pas déjà (idtype = 3)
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
        
        // Récupérer le prochain ordre d'affichage
        $max_ordre = $db->fetchOne(
            "SELECT COALESCE(MAX(ordre_affichage), 0) as max_ordre FROM master_data WHERE idtype = 3",
            []
        );
        
        $next_ordre = ($max_ordre['max_ordre'] ?? 0) + 1;
        
        // Champs par défaut pour les catégories
        $idtype = 3; // 🔧 CORRECTION : idtype = 3 pour les catégories
        $actif = true;
        $couleur = '#10B981'; // Vert par défaut pour les catégories
        
        // Générer un UUID
        $id = bin2hex(random_bytes(16));
        $id = substr($id, 0, 8) . '-' . substr($id, 8, 4) . '-' . substr($id, 12, 4) . '-' . substr($id, 16, 4) . '-' . substr($id, 20);
        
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
                'ordre_affichage' => $next_ordre
            ]
        );
        
        jsonResponse([
            'success' => true,
            'message' => 'Catégorie créée avec succès',
            'data' => $result
        ]);
    }
    
    // Méthode non supportée
    handleError('Méthode non supportée', 405);
    
} catch (Exception $e) {
    error_log("Erreur API master_data_categories.php: " . $e->getMessage());
    handleError('Erreur serveur interne: ' . $e->getMessage(), 500);
}
?>