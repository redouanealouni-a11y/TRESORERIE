<?php

// ✅ Bufferiser la sortie pour nettoyer tout HTML inattendu
ob_start();

// ✅ Supprimer les erreurs affichées (évite HTML dans JSON)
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

try {
    $pdo = getDbConnection();
    
    // GET /api/master_data_categories.php - Récupérer toutes les catégories (idtype = 3)
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && (!isset($_GET['action']) || $_GET['action'] === null)) {
        
        $includeInactive = $_GET['include_inactive'] ?? false;
        
        // 🔧 Filtrer par idtype = 3 pour les catégories
        $whereClause = $includeInactive ? "idtype = 3" : "idtype = 3 AND (actif IS NULL OR actif = true)";
        
        $stmt = $pdo->prepare("SELECT 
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
        ");
        $stmt->execute();
        $categories = $stmt->fetchAll();
        
        apiSuccess($categories, count($categories) . ' catégories chargées avec succès');
    }
    
    // GET /api/master_data_categories.php?id=... - Récupérer une catégorie spécifique
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['id'])) {
        $id = trim($_GET['id']);
        
        if (empty($id)) {
            apiError('ID de la catégorie requis', 400);
        }
        
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id)) {
            apiError('Format d\'ID invalide (UUID attendu)', 400);
        }
        
        $stmt = $pdo->prepare("SELECT 
            id, 
            nom, 
            description, 
            code, 
            couleur, 
            actif, 
            solde
        FROM master_data 
        WHERE id = ? AND idtype = 3");
        $stmt->execute([$id]);
        $category = $stmt->fetch();
        
        if (!$category) {
            apiError('Catégorie non trouvée', 404);
        }
        
        apiSuccess($category);
    }
    
    // POST /api/master_data_categories.php - Créer une nouvelle catégorie
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $input = $_POST;
        }
        
        $nom = trim($input['nom'] ?? '');
        $description = trim($input['description'] ?? '');
        
        if (empty($nom)) {
            apiError('Le nom de la catégorie est requis', 400);
        }
        
        if (strlen($nom) > 255) {
            apiError('Le nom ne peut pas dépasser 255 caractères', 400);
        }
        
        if (strlen($description) > 1000) {
            apiError('La description ne peut pas dépasser 1000 caractères', 400);
        }
        
        // Vérifier que le nom n'existe pas déjà (idtype = 3)
        $stmt = $pdo->prepare("SELECT id FROM master_data WHERE LOWER(nom) = LOWER(?) AND idtype = 3");
        $stmt->execute([$nom]);
        if ($stmt->fetch()) {
            apiError('Une catégorie avec ce nom existe déjà', 400);
        }
        
        // Générer un code unique basé sur le nom
        $code = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $nom), 0, 8));
        if (strlen($code) < 3) $code = 'CAT-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
        
        // S'assurer que le code est unique
        $counter = 1;
        $original_code = $code;
        $stmt = $pdo->prepare("SELECT id FROM master_data WHERE code = ? AND idtype = 3");
        while ($stmt->execute([$code])) {
            if ($stmt->fetch()) {
                $code = $original_code . $counter;
                $counter++;
            } else {
                break;
            }
        }
        
        // Récupérer le prochain ordre d'affichage
        $stmt = $pdo->prepare("SELECT COALESCE(MAX(ordre_affichage), 0) as max_ordre FROM master_data WHERE idtype = 3");
        $stmt->execute();
        $max_ordre = $stmt->fetch();
        $next_ordre = ($max_ordre['max_ordre'] ?? 0) + 1;
        
        // Champs par défaut pour les catégories
        $idtype = 3; // idtype = 3 pour les catégories
        $actif = true;
        $couleur = '#10B981'; // Vert par défaut pour les catégories
        $solde = 0.00;
        
        // Générer un UUID
        $id = bin2hex(random_bytes(16));
        $id = substr($id, 0, 8) . '-' . substr($id, 8, 4) . '-' . substr($id, 12, 4) . '-' . substr($id, 16, 4) . '-' . substr($id, 20);
        
        // Insérer la nouvelle catégorie
        $stmt = $pdo->prepare("INSERT INTO master_data (
            id, idtype, code, nom, description, couleur, actif, solde, ordre_affichage, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW()) RETURNING id, nom, description, code, couleur, actif, solde, ordre_affichage");
        
        $stmt->execute([$id, $idtype, $code, $nom, $description, $couleur, $actif, $solde, $next_ordre]);
        $result = $stmt->fetch();
        
        apiSuccess($result, 'Catégorie créée avec succès');
    }
    
    // Méthode non supportée
    apiError('Méthode non supportée', 405);
    
} catch (Exception $e) {
    error_log("Erreur API master_data_categories.php: " . $e->getMessage());
    apiError('Erreur serveur interne: ' . $e->getMessage(), 500);
}
?>