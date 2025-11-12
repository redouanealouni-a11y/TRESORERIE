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
    
    // ✅ Récupérer et valider les données POST
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        // Essayer de récupérer depuis $_POST si JSON échoue
        $input = $_POST;
    }
    
    // ✅ Validation des champs obligatoires
    $nom = trim($input['nom'] ?? '');
    $description = trim($input['description'] ?? '');
    
    if (empty($nom)) {
        handleError('Le nom du type est obligatoire', 400);
    }
    
    if (strlen($nom) > 255) {
        handleError('Le nom du type ne peut pas dépasser 255 caractères', 400);
    }
    
    if (strlen($description) > 1000) {
        handleError('La description ne peut pas dépasser 1000 caractères', 400);
    }
    
    // ✅ Vérifier que le nom n'existe pas déjà (idtype = 1)
    $existing = $db->fetchOne(
        "SELECT id FROM master_data WHERE LOWER(nom) = LOWER(?) AND idtype = 1",
        [$nom]
    );
    
    if ($existing) {
        handleError('Un type avec ce nom existe déjà', 409);
    }
    
    // ✅ Générer un code unique
    $code = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $nom), 0, 8));
    if (empty($code)) {
        $code = 'TYPE' . time();
    }
    
    // S'assurer que le code est unique
    $counter = 1;
    $original_code = $code;
    while ($db->fetchOne("SELECT id FROM master_data WHERE code = ? AND idtype = 1", [$code])) {
        $code = $original_code . $counter;
        $counter++;
    }
    
    // ✅ Récupérer le prochain ordre d'affichage
    $max_ordre = $db->fetchOne(
        "SELECT COALESCE(MAX(ordre_affichage), 0) as max_ordre FROM master_data WHERE idtype = 1",
        []
    );
    
    $nouvel_ordre = ($max_ordre['max_ordre'] ?? 0) + 1;
    
    // ✅ Champs par défaut comme spécifié par l'utilisateur
    $idtype = 1;
    $actif = true;
    $couleur = '#3B82F6'; // Bleu par défaut
    $solde = 0.00;
    
    // ✅ Insérer le nouveau type dans la base de données
    $sql = "
        INSERT INTO master_data (
            idtype,
            code,
            nom,
            description,
            couleur,
            actif,
            solde,
            ordre_affichage,
            created_at,
            updated_at
        ) VALUES (
            :idtype,
            :code,
            :nom,
            :description,
            :couleur,
            :actif,
            :solde,
            :ordre_affichage,
            NOW(),
            NOW()
        ) RETURNING id, nom, code
    ";
    
    $stmt = $db->query($sql, [
        'idtype' => $idtype,
        'code' => $code,
        'nom' => $nom,
        'description' => $description,
        'couleur' => $couleur,
        'actif' => $actif,
        'solde' => $solde,
        'ordre_affichage' => $nouvel_ordre
    ]);
    
    $result = $stmt->fetch();
    
    if (!$result) {
        handleError('Erreur lors de la création du type', 500);
    }
    
    // ✅ Log de création pour audit
    error_log("Nouveau type créé: ID={$result['id']}, Nom={$nom}, Code={$code}");
    
    // ✅ Retourner la réponse de succès avec les données du nouveau type
    jsonResponse([
        'success' => true,
        'message' => 'Type créé avec succès',
        'data' => [
            'id' => $result['id'],
            'nom' => $result['nom'],
            'code' => $result['code'],
            'idtype' => $idtype,
            'description' => $description,
            'couleur' => $couleur,
            'actif' => $actif,
            'solde' => $solde,
            'ordre_affichage' => $nouvel_ordre,
            'created_at' => date('Y-m-d H:i:s')
        ]
    ]);

} catch (Exception $e) {
    error_log('Erreur API master_data_add: ' . $e->getMessage());
    handleError('Erreur serveur interne: ' . $e->getMessage(), 500);
}
?>