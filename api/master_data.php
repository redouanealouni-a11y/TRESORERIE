<?php
/**
 * API Endpoint pour la table master_data
 * Récupère les types d'achats (idtype = 1)
 * Version sécurisée avec gestion d'erreurs robuste
 */

// Configuration d'erreur
if (defined('APP_DEBUG') && APP_DEBUG === false) {
    error_reporting(0);
    ini_set('display_errors', 0);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Chemins absolus pour éviter les problèmes de résolution
$base_dir = dirname(__DIR__);

try {
    require_once $base_dir . '/config/config.php';
    require_once $base_dir . '/includes/helpers.php';
    require_once $base_dir . '/classes/Database.php';
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Configuration manquante',
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Headers CORS améliorés
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
header('Cache-Control: no-cache, no-store, must-revalidate');

// Gérer les requêtes OPTIONS (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Vérifier la méthode HTTP
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        throw new Exception('Méthode non autorisée', 405);
    }

    // Connexion à la base de données
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        throw new Exception('Erreur de connexion à la base de données', 500);
    }

    // Construire la requête SQL pour récupérer les types (idtype = 1)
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
    
    // Logger l'erreur (optionnel)
    error_log("API master_data error: " . $error_message);
    
    http_response_code($error_code);
    echo json_encode([
        'success' => false,
        'error' => $error_message,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>