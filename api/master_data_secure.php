<?php
/**
 * API Endpoint sécurisé pour la table master_data
 * Version production-ready avec gestion complète des erreurs
 */

// Configuration de sécurité en production
if (defined('APP_DEBUG') && APP_DEBUG === false) {
    error_reporting(0);
    ini_set('display_errors', 0);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Headers CORS sécurisés
header('Content-Type: application/json; charset=utf-8');

// CORS - Restreindre l'origine pour la production
if (defined('APP_DEBUG') && APP_DEBUG === false) {
    // En production, spécifier des domaines autorisés spécifiques
    $allowed_origins = [
        'https://yourdomain.com',
        'https://www.yourdomain.com'
        // Ajouter vos domaines de confiance
    ];
    
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (in_array($origin, $allowed_origins)) {
        header("Access-Control-Allow-Origin: {$origin}");
    } else {
        header('Access-Control-Allow-Origin: *'); // En cas de besoin temporaire
    }
} else {
    header('Access-Control-Allow-Origin: *');
}

header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-API-Key, Authorization');

// Prévention du cache
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Gestion de la préflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Chemins absolus pour éviter les problèmes de résolution
$base_dir = dirname(__DIR__);

try {
    // Inclusion des fichiers de configuration avec chemins absolus
    if (file_exists($base_dir . '/config/config.php')) {
        require_once $base_dir . '/config/config.php';
    } elseif (file_exists($base_dir . '/config/config_local.php')) {
        require_once $base_dir . '/config/config_local.php';
    } else {
        throw new Exception('Fichier de configuration non trouvé');
    }
    
    if (file_exists($base_dir . '/includes/helpers.php')) {
        require_once $base_dir . '/includes/helpers.php';
    } else {
        throw new Exception('Fichier helpers non trouvé');
    }
    
    if (file_exists($base_dir . '/classes/Database.php')) {
        require_once $base_dir . '/classes/Database.php';
    } else {
        throw new Exception('Classe Database non trouvée');
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Configuration manquante',
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Logger personnalisé pour la production
function secureLog($message, $level = 'ERROR') {
    $log_file = dirname(__DIR__) . '/logs/api_' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $log_entry = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
    file_put_contents($log_file, $log_entry, FILE_APPEND | LOCK_EX);
}

// Validation de la méthode HTTP
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    secureLog('Méthode non autorisée: ' . $_SERVER['REQUEST_METHOD']);
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Méthode non autorisée. Seules les requêtes GET sont acceptées.',
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Validation de l'en-tête de sécurité (optionnel)
$headers = getallheaders();
if (defined('SECURITY_TOKEN') && SECURITY_TOKEN !== '') {
    $provided_token = $headers['X-API-Key'] ?? '';
    if ($provided_token !== SECURITY_TOKEN) {
        secureLog('Token API invalide: ' . substr($provided_token, 0, 8) . '...');
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => 'Token d\'API invalide',
            'timestamp' => date('Y-m-d H:i:s')
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
}

try {
    // Vérification des constantes de base de données
    if (!defined('DB_HOST') || !defined('DB_NAME') || !defined('DB_USER') || !defined('DB_PASS')) {
        throw new Exception('Configuration de base de données incomplète');
    }
    
    // Connexion sécurisée à la base de données
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception('Erreur de connexion à la base de données');
    }
    
    // Requête SQL sécurisée avec préparé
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
    
    // Validation et formatage des données
    $formatted_types = array_map(function($type) {
        return [
            'id' => (int)$type['id'],
            'idtype' => (int)$type['idtype'],
            'code' => htmlspecialchars($type['code'] ?: '', ENT_QUOTES, 'UTF-8'),
            'nom' => htmlspecialchars($type['nom'] ?: '', ENT_QUOTES, 'UTF-8'),
            'description' => htmlspecialchars($type['description'] ?: '', ENT_QUOTES, 'UTF-8'),
            'iconeii' => htmlspecialchars($type['iconeii'] ?: '', ENT_QUOTES, 'UTF-8'),
            'couleur' => filter_var($type['couleur'] ?: '#3B82F6', FILTER_VALIDATE_REGEXP, 
                ['options' => ['regexp' => '/^#[0-9A-Fa-f]{6}$/']]) ?: '#3B82F6',
            'actif' => (bool)$type['actif'],
            'ordre_affichage' => (int)$type['ordre_affichage'],
            'created_at' => $type['created_at'],
            'updated_at' => $type['updated_at'],
            'icone' => htmlspecialchars($type['icone'] ?: '', ENT_QUOTES, 'UTF-8'),
            'solde' => round((float)$type['solde'] ?: 0.00, 2)
        ];
    }, $types);
    
    // Réponse de succès
    echo json_encode([
        'success' => true,
        'data' => $formatted_types,
        'total' => count($formatted_types),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
    // Log de succès (optionnel en production)
    if (defined('APP_DEBUG') && APP_DEBUG === true) {
        secureLog('Requête réussie: ' . count($formatted_types) . ' types récupérés', 'INFO');
    }
    
} catch (Exception $e) {
    $error_code = $e->getCode() ?: 500;
    $error_message = APP_DEBUG ? $e->getMessage() : 'Erreur interne du serveur';
    
    // Log détaillé en cas d'erreur
    secureLog("API master_data error [{$error_code}]: " . $e->getMessage() . " in " . $e->getFile() . " line " . $e->getLine());
    
    http_response_code($error_code);
    echo json_encode([
        'success' => false,
        'error' => $error_message,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>