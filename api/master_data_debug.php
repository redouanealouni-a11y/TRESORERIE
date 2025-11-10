<?php
/**
 * API Endpoint pour la table master_data - VERSION DEBUG
 * Récupère les types d'achats (idtype = 1)
 * Version avec diagnostic complet
 */

// Activer le mode debug pour voir toutes les erreurs
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Headers CORS et JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-Key');

// Gérer les requêtes OPTIONS (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Diagnostic 1: Afficher le chemin actuel
    $debug_info = [
        'current_dir' => __DIR__,
        'script_name' => $_SERVER['SCRIPT_NAME'] ?? 'unknown',
        'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'unknown'
    ];
    
    // Diagnostic 2: Essayer de trouver les fichiers de configuration
    $possible_config_paths = [
        __DIR__ . '/../config/config.php',
        __DIR__ . '/config/config.php',
        dirname(__DIR__) . '/config/config.php',
        dirname(__DIR__, 2) . '/config/config.php'
    ];
    
    $config_path = null;
    foreach ($possible_config_paths as $path) {
        if (file_exists($path)) {
            $config_path = $path;
            break;
        }
    }
    
    $debug_info['config_attempts'] = $possible_config_paths;
    $debug_info['config_found'] = $config_path;
    
    if (!$config_path) {
        throw new Exception("Fichier config.php non trouvé dans les chemins testés");
    }
    
    // Charger la configuration
    require_once $config_path;
    $debug_info['config_loaded'] = true;
    
    // Charger les helpers
    $possible_helpers_paths = [
        dirname($config_path) . '/includes/helpers.php',
        dirname($config_path) . '/../includes/helpers.php',
        __DIR__ . '/../includes/helpers.php',
        __DIR__ . '/includes/helpers.php'
    ];
    
    $helpers_path = null;
    foreach ($possible_helpers_paths as $path) {
        if (file_exists($path)) {
            $helpers_path = $path;
            break;
        }
    }
    
    $debug_info['helpers_attempts'] = $possible_helpers_paths;
    $debug_info['helpers_found'] = $helpers_path;
    
    if (!$helpers_path) {
        throw new Exception("Fichier helpers.php non trouvé dans les chemins testés");
    }
    
    require_once $helpers_path;
    $debug_info['helpers_loaded'] = true;
    
    // Charger la classe Database
    $possible_database_paths = [
        dirname($config_path) . '/classes/Database.php',
        dirname($config_path) . '/../classes/Database.php',
        __DIR__ . '/../classes/Database.php',
        __DIR__ . '/classes/Database.php'
    ];
    
    $database_path = null;
    foreach ($possible_database_paths as $path) {
        if (file_exists($path)) {
            $database_path = $path;
            break;
        }
    }
    
    $debug_info['database_attempts'] = $possible_database_paths;
    $debug_info['database_found'] = $database_path;
    
    if (!$database_path) {
        throw new Exception("Classe Database.php non trouvée dans les chemins testés");
    }
    
    require_once $database_path;
    $debug_info['database_loaded'] = true;
    
    // Vérifier la méthode HTTP
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        throw new Exception('Méthode non autorisée. Méthode actuelle: ' . $_SERVER['REQUEST_METHOD'], 405);
    }
    
    // Connexion à la base de données
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception('Erreur de connexion à la base de données', 500);
    }
    
    $debug_info['database_connected'] = true;
    $debug_info['db_config'] = [
        'host' => defined('DB_HOST') ? DB_HOST : 'not defined',
        'port' => defined('DB_PORT') ? DB_PORT : 'not defined',
        'dbname' => defined('DB_NAME') ? DB_NAME : 'not defined',
        'user' => defined('DB_USER') ? DB_USER : 'not defined'
    ];
    
    // Construire la requête SQL
    $sql = "SELECT 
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
            WHERE idtype = :idtype 
            AND (actif IS NULL OR actif = true)
            ORDER BY ordre_affichage ASC, nom ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':idtype', 1, PDO::PARAM_INT);
    $stmt->execute();
    
    $types = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $debug_info['query_executed'] = true;
    $debug_info['types_count'] = count($types);
    
    // Formater les données pour l'affichage
    $formatted_types = array_map(function($type) {
        return [
            'id' => $type['id'],
            'idtype' => (int)$type['idtype'],
            'code' => $type['code'] ?: '',
            'nom' => $type['nom'] ?: '',
            'description' => $type['description'] ?: '',
            'iconeii' => $type['iconeii'] ?: '',
            'couleur' => $type['couleur'] ?: '#3B82F6', // Couleur par défaut
            'actif' => (bool)$type['actif'],
            'ordre_affichage' => (int)$type['ordre_affichage'],
            'created_at' => $type['created_at'],
            'updated_at' => $type['updated_at'],
            'icone' => $type['icone'] ?: '',
            'solde' => (float)$type['solde'] ?: 0.00
        ];
    }, $types);
    
    // Réponse de succès
    $response = [
        'success' => true,
        'data' => $formatted_types,
        'total' => count($formatted_types),
        'timestamp' => date('Y-m-d H:i:s'),
        'debug' => $debug_info
    ];
    
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    $error_code = $e->getCode() ?: 500;
    $error_message = $e->getMessage();
    
    // Logger l'erreur
    error_log("API master_data error: " . $error_message);
    error_log("Stack trace: " . $e->getTraceAsString());
    
    $error_response = [
        'success' => false,
        'error' => $error_message,
        'code' => $error_code,
        'timestamp' => date('Y-m-d H:i:s'),
        'debug' => $debug_info ?? [],
        'stack_trace' => $e->getTraceAsString()
    ];
    
    http_response_code($error_code);
    echo json_encode($error_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>