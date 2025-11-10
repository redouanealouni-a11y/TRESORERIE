<?php
/**
 * API Endpoint pour la table master_data - VERSION CHEMIN FIXE
 * Récupère les types d'achats (idtype = 1)
 * Version avec chemins absolus pour éviter les problèmes de structure
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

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
    // Utiliser des chemins absolus depuis le répertoire de l'API
    $app_root = dirname(__DIR__); // Remonter d'un niveau depuis /api/
    
    // Configuration de base en dur (à adapter selon votre setup)
    $config_file = $app_root . '/config/config.php';
    $helpers_file = $app_root . '/includes/helpers.php';
    $database_file = $app_root . '/classes/Database.php';
    
    // Vérifier que les fichiers existent
    if (!file_exists($config_file)) {
        throw new Exception("Fichier config.php non trouvé: $config_file");
    }
    
    if (!file_exists($helpers_file)) {
        throw new Exception("Fichier helpers.php non trouvé: $helpers_file");
    }
    
    if (!file_exists($database_file)) {
        throw new Exception("Classe Database.php non trouvée: $database_file");
    }
    
    // Charger les fichiers
    require_once $config_file;
    require_once $helpers_file;
    require_once $database_file;
    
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
    echo json_encode([
        'success' => true,
        'data' => $formatted_types,
        'total' => count($formatted_types),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    $error_code = $e->getCode() ?: 500;
    $error_message = $e->getMessage();
    
    // Logger l'erreur
    error_log("API master_data error: " . $error_message);
    error_log("Stack trace: " . $e->getTraceAsString());
    
    http_response_code($error_code);
    echo json_encode([
        'success' => false,
        'error' => $error_message,
        'code' => $error_code,
        'timestamp' => date('Y-m-d H:i:s'),
        'debug_info' => [
            'api_dir' => __DIR__,
            'app_root' => $app_root ?? 'non défini',
            'config_file' => $config_file ?? 'non défini',
            'helpers_file' => $helpers_file ?? 'non défini',
            'database_file' => $database_file ?? 'non défini'
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>