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
    $typeId = intval($input['id'] ?? 0);
    $nom = trim($input['nom'] ?? '');
    $description = trim($input['description'] ?? '');
    $couleur = trim($input['couleur'] ?? '#3B82F6');
    $code = trim($input['code'] ?? '');
    
    if (empty($typeId) || $typeId <= 0) {
        handleError('ID du type requis et valide', 400);
    }
    
    if (empty($nom)) {
        handleError('Le nom du type est obligatoire', 400);
    }
    
    if (strlen($nom) > 255) {
        handleError('Le nom du type ne peut pas dépasser 255 caractères', 400);
    }
    
    if (strlen($description) > 1000) {
        handleError('La description ne peut pas dépasser 1000 caractères', 400);
    }
    
    if (strlen($code) > 10) {
        handleError('Le code ne peut pas dépasser 10 caractères', 400);
    }
    
    // ✅ Vérifier que le type existe et appartient bien à idtype = 1
    $existingType = $db->fetchOne(
        "SELECT id, nom, idtype FROM master_data WHERE id = ?",
        [$typeId]
    );
    
    if (!$existingType) {
        handleError('Type non trouvé', 404);
    }
    
    if ($existingType['idtype'] != 1) {
        handleError('Ce type ne peut pas être modifié (idtype != 1)', 400);
    }
    
    // ✅ Vérifier l'unicité du nom (sauf pour le type en cours de modification)
    $nameConflict = $db->fetchOne(
        "SELECT id FROM master_data WHERE LOWER(nom) = LOWER(?) AND id = ? AND idtype = 1",
        [$nom, $typeId]
    );
    
    if ($nameConflict) {
        handleError('Un type avec ce nom existe déjà', 409);
    }
    
    // ✅ Vérifier l'unicité du code (sauf pour le type en cours de modification)
    if (!empty($code)) {
        $codeConflict = $db->fetchOne(
            "SELECT id FROM master_data WHERE LOWER(code) = LOWER(?) AND id != ? AND idtype = 1",
            [$code, $typeId]
        );
        
        if ($codeConflict) {
            handleError('Un type avec ce code existe déjà', 409);
        }
    } else {
        // Si pas de code fourni, générer un code basé sur le nom
        $code = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $nom), 0, 8));
        if (empty($code)) {
            $code = 'TYPE' . time();
        }
    }
    
    // ✅ Commencer une transaction pour la sécurité
    $db->beginTransaction();
    
    try {
        // ✅ Mettre à jour le type
        $sql = "
            UPDATE master_data 
            SET 
                nom = :nom,
                description = :description,
                code = :code,
                couleur = :couleur,
                updated_at = NOW()
            WHERE id = :id AND idtype = 1
            RETURNING id, nom, code
        ";
        
        $stmt = $db->query($sql, [
            'id' => $typeId,
            'nom' => $nom,
            'description' => $description,
            'code' => $code,
            'couleur' => $couleur
        ]);
        
        $result = $stmt->fetch();
        
        if (!$result) {
            throw new Exception('Aucun type mis à jour');
        }
        
        // ✅ Committer la transaction
        $db->commit();
        
        // ✅ Log de modification pour audit
        error_log("Type modifié: ID={$typeId}, Nom={$nom}, Code={$code}");
        
        // ✅ Retourner la réponse de succès
        jsonResponse([
            'success' => true,
            'message' => 'Type modifié avec succès',
            'data' => [
                'id' => $result['id'],
                'nom' => $result['nom'],
                'code' => $result['code'],
                'description' => $description,
                'couleur' => $couleur,
                'updated_at' => date('Y-m-d H:i:s')
            ]
        ]);

    } catch (Exception $e) {
        // Rollback en cas d'erreur
        $db->rollback();
        throw $e;
    }

} catch (Exception $e) {
    error_log('Erreur API master_data_update: ' . $e->getMessage());
    handleError('Erreur serveur interne: ' . $e->getMessage(), 500);
}
?>