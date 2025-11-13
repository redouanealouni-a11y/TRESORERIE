<?php

// ✅ Bufferiser la sortie pour nettoyer tout HTML inattendu
ob_start();

// ✅ Afficher les erreurs pour le debug
ini_set('display_errors', 1);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// ✅ Définir ALLOWED_ORIGIN si non défini
if (!defined('ALLOWED_ORIGIN')) {
    define('ALLOWED_ORIGIN', '*'); 
}

// Configuration de base de données directe (pas de require pour éviter les conflits)
$db_config = [
    'host' => 'localhost',
    'port' => '5432', 
    'dbname' => 'caisse_regie',
    'user' => 'postgres',
    'pass' => 'admin'
];

// ✅ Fonctions utilitaires simplifiées
function apiError($message, $statusCode = 400) {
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

function apiSuccess($data, $message = 'Succès') {
    if (ob_get_level()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => true,
        'data' => $data,
        'message' => $message
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function getDbConnection() {
    global $db_config;
    try {
        $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", $db_config['host'], $db_config['port'], $db_config['dbname']);
        $pdo = new PDO($dsn, $db_config['user'], $db_config['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET search_path TO public");
        return $pdo;
    } catch (PDOException $e) {
        apiError("Erreur de connexion base de données: " . $e->getMessage(), 500);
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
    apiError('Seules les requêtes POST sont acceptées pour cette API', 405);
}

try {
    $pdo = getDbConnection();
    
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
        apiError('ID de la catégorie requis', 400);
    }
    
    // Validation basique d'un UUID (format regex simple)
    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $categoryId)) {
        apiError('Format d\'ID invalide (UUID attendu)', 400);
    }
    
    if (empty($nom)) {
        apiError('Le nom de la catégorie est requis', 400);
    }
    
    if (strlen($nom) > 255) {
        apiError('Le nom ne peut pas dépasser 255 caractères', 400);
    }
    
    if (strlen($description) > 1000) {
        apiError('La description ne peut pas dépasser 1000 caractères', 400);
    }
    
    // ✅ Vérifier que la catégorie existe et appartient bien à idtype = 3
    $stmt = $pdo->prepare("SELECT id, nom, idtype FROM master_data WHERE id = ?");
    $stmt->execute([$categoryId]);
    $existingCategory = $stmt->fetch();
    
    if (!$existingCategory) {
        apiError('Catégorie non trouvée', 404);
    }
    
    if ($existingCategory['idtype'] != 3) {
        apiError('Cette catégorie ne peut pas être modifiée (idtype != 3)', 400);
    }
    
    // ✅ Vérifier l'unicité du nom (sauf pour la catégorie en cours de modification)
    $stmt = $pdo->prepare("SELECT id FROM master_data WHERE LOWER(nom) = LOWER(?) AND id != ? AND idtype = 3");
    $stmt->execute([$nom, $categoryId]);
    $nameConflict = $stmt->fetch();
    
    if ($nameConflict) {
        apiError('Une catégorie avec ce nom existe déjà', 400);
    }
    
    // Commencer la transaction
    $pdo->beginTransaction();
    
    try {
        // Mettre à jour la catégorie
        $stmt = $pdo->prepare("UPDATE master_data SET
            nom = ?,
            description = ?,
            updated_at = NOW()
        WHERE id = ? AND idtype = 3
        RETURNING id, nom, description, code, couleur, actif, solde, ordre_affichage");
        
        $stmt->execute([$nom, $description, $categoryId]);
        $result = $stmt->fetch();
        
        // Vérifier qu'une ligne a été modifiée
        if (!$result) {
            throw new Exception('Aucune catégorie mise à jour');
        }
        
        // Audit trail
        error_log("✅ Catégorie modifiée: {$nom} (ID: {$categoryId})");
        
        // Confirmer la transaction
        $pdo->commit();
        
        apiSuccess($result, 'Catégorie modifiée avec succès');
        
    } catch (Exception $e) {
        $pdo->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Erreur API master_data_categories_update.php: " . $e->getMessage());
    apiError('Erreur serveur interne: ' . $e->getMessage(), 500);
}
?>