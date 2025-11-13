<?php

// ✅ SOLUTION: Bufferiser la sortie pour nettoyer tout HTML inattendu
ob_start();

// ✅ SOLUTION: Supprimer les erreurs affichées (évite HTML dans JSON)
ini_set('display_errors', 1); // Debug activé
ini_set('log_errors', 1);
error_reporting(E_ALL);

// ✅ SOLUTION: Définir ALLOWED_ORIGIN si non défini
if (!defined('ALLOWED_ORIGIN')) {
    define('ALLOWED_ORIGIN', '*'); 
}

require_once __DIR__ . '/../config/database.php';

// ✅ SOLUTION: Fonctions utilitaires pour handleError et jsonResponse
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
    $method = $_SERVER['REQUEST_METHOD'];
    
    // 🔍 Debug: log des paramètres reçus
    $inputDebug = json_decode(file_get_contents('php://input'), true);
    error_log("🔍 API catégories: method={$method}, action=" . ($_GET['action'] ?? 'null') . ", id=" . ($_GET['id'] ?? 'null') . ", input=" . json_encode($inputDebug));
    
    // ✅ PRIORITÉ: Récupérer une catégorie par ID (si id est présent)
    if ($method === 'GET' && isset($_GET['id'])) {
        $id = $_GET['id'];
        
        // Validation de l'ID (peut être UUID ou numérique)
        if (empty($id) || $id === 'undefined' || $id === 'null') {
            handleError('ID de la catégorie requis et valide', 400);
        }
        
        // Validation UUID (format standard) ou numérique
        $isValidUUID = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id);
        $isNumeric = is_numeric($id);
        
        if (!$isValidUUID && !$isNumeric) {
            handleError('ID doit être un UUID valide ou un nombre', 400);
        }
        
        // Utiliser l'ID directement (pas de conversion intval)
        $categorie = $db->fetchOne(
            "SELECT 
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
            WHERE id = ? AND idtype = 3",
            [$id]
        );
        
        if (!$categorie) {
            handleError('Catégorie non trouvée', 404);
        }
        
        jsonResponse([
            'success' => true,
            'data' => [
                'id' => $categorie['id'],
                'idtype' => (int)$categorie['idtype'],
                'code' => $categorie['code'] ?: '',
                'nom' => $categorie['nom'] ?: '',
                'description' => $categorie['description'] ?: '',
                'iconeii' => $categorie['iconeii'] ?: '',
                'couleur' => $categorie['couleur'] ?: '#10B981', // Couleur par défaut pour catégories
                'actif' => (bool)($categorie['actif'] ?? true),
                'ordre_affichage' => (int)($categorie['ordre_affichage'] ?? 0),
                'created_at' => $categorie['created_at'],
                'updated_at' => $categorie['updated_at'],
                'icone' => $categorie['icone'] ?: '',
                'solde' => (float)($categorie['solde'] ?: 0.00)
            ]
        ]);
    }
    
    // ✅ Récupérer toutes les catégories (si aucun id)
    elseif ($method === 'GET' && (!isset($_GET['action']) || $_GET['action'] === null)) {
        $includeInactive = $_GET['include_inactive'] ?? false;
        
        // 🔧 CORRECTION: idtype = 3 pour les catégories (au lieu de 1)
        $whereClause = $includeInactive ? "idtype = 3" : "idtype = 3 AND (actif IS NULL OR actif = true)";
        
        $categories = $db->fetchAll(
            "SELECT 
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
            WHERE {$whereClause}
            ORDER BY ordre_affichage ASC, nom ASC"
        );

        // Formater les données pour l'affichage
        $formatted_categories = array_map(function($categorie) {
            return [
                'id' => $categorie['id'],
                'idtype' => (int)$categorie['idtype'],
                'code' => $categorie['code'] ?: '',
                'nom' => $categorie['nom'] ?: '',
                'description' => $categorie['description'] ?: '',
                'iconeii' => $categorie['iconeii'] ?: '',
                'couleur' => $categorie['couleur'] ?: '#10B981', // Couleur par défaut pour catégories
                'actif' => (bool)($categorie['actif'] ?? true),
                'ordre_affichage' => (int)($categorie['ordre_affichage'] ?? 0),
                'created_at' => $categorie['created_at'],
                'updated_at' => $categorie['updated_at'],
                'icone' => $categorie['icone'] ?: '',
                'solde' => (float)($categorie['solde'] ?: 0.00)
            ];
        }, $categories);

        jsonResponse([
            'success' => true,
            'data' => $formatted_categories,
            'total' => count($formatted_categories),
            'filters' => [
                'idtype' => 3,
                'include_inactive' => $includeInactive
            ]
        ]);
    }
    
    // ✅ POST - Créer une nouvelle catégorie
    elseif ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $input = $_POST;
        }
        
        $nom = trim($input['nom'] ?? '');
        $description = trim($input['description'] ?? '');
        $couleur = trim($input['couleur'] ?? '#10B981');
        $icone = trim($input['icone'] ?? '');
        
        // Validation basique
        if (empty($nom)) {
            handleError('Le nom de la catégorie est requis', 400);
        }
        
        // Vérifier l'unicité du nom pour idtype = 3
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
        
        // Vérifier l'unicité du code pour idtype = 3
        $existing_code = $db->fetchOne(
            "SELECT id FROM master_data WHERE code = ? AND idtype = 3",
            [$code]
        );
        
        if ($existing_code) {
            $counter = 1;
            while ($db->fetchOne("SELECT id FROM master_data WHERE code = ? AND idtype = 3", [$code . $counter])) {
                $counter++;
            }
            $code = $code . $counter;
        }
        
        // Récupérer le prochain ordre d'affichage
        $max_ordre = $db->fetchOne(
            "SELECT COALESCE(MAX(ordre_affichage), 0) as max_ordre FROM master_data WHERE idtype = 3",
            []
        );
        
        $next_ordre = ($max_ordre['max_ordre'] ?? 0) + 1;
        
        // Générer un UUID
        $id = bin2hex(random_bytes(16));
        $id = substr($id, 0, 8) . '-' . substr($id, 8, 4) . '-' . substr($id, 12, 4) . '-' . substr($id, 16, 4) . '-' . substr($id, 20);
        
        // Insérer la nouvelle catégorie
        $result = $db->query(
            "INSERT INTO master_data (
                id, idtype, code, nom, description, couleur, actif, solde, 
                ordre_affichage, icone, created_at, updated_at
            ) VALUES (
                :id, 3, :code, :nom, :description, :couleur, true, 0.00,
                :ordre_affichage, :icone, NOW(), NOW()
            ) RETURNING id, nom, description, code, couleur, actif, solde, ordre_affichage, icone",
            [
                'id' => $id,
                'code' => $code,
                'nom' => $nom,
                'description' => $description,
                'couleur' => $couleur,
                'ordre_affichage' => $next_ordre,
                'icone' => $icone
            ]
        );
        
        if (!$result || count($result) === 0) {
            throw new Exception('Aucune catégorie créée');
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'Catégorie créée avec succès',
            'data' => $result[0]
        ]);
    }
    
    // ✅ PUT/PATCH/POST - Mettre à jour une catégorie
    elseif ($method === 'PUT' || $method === 'PATCH' || ($method === 'POST' && !empty($input['id']))) {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $input = $_POST;
        }
        
        $id = trim($input['id'] ?? '');
        $nom = trim($input['nom'] ?? '');
        $description = trim($input['description'] ?? '');
        $couleur = trim($input['couleur'] ?? '');
        $icone = trim($input['icone'] ?? '');
        $actif = $input['actif'] ?? null;
        
        if (empty($id)) {
            handleError('ID de la catégorie requis', 400);
        }
        
        // Vérifier que la catégorie existe et appartient à idtype = 3
        $existing = $db->fetchOne(
            "SELECT id FROM master_data WHERE id = ? AND idtype = 3",
            [$id]
        );
        
        if (!$existing) {
            handleError('Catégorie non trouvée', 404);
        }
        
        // Vérifier l'unicité du nom (sauf pour cette catégorie)
        if (!empty($nom)) {
            $nameConflict = $db->fetchOne(
                "SELECT id FROM master_data WHERE LOWER(nom) = LOWER(?) AND id != ? AND idtype = 3",
                [$nom, $id]
            );
            
            if ($nameConflict) {
                handleError('Une catégorie avec ce nom existe déjà', 400);
            }
        }
        
        // Construire la requête de mise à jour
        $updateFields = [];
        $params = ['id' => $id];
        
        if (!empty($nom)) {
            $updateFields[] = 'nom = :nom';
            $params['nom'] = $nom;
        }
        if (!empty($description)) {
            $updateFields[] = 'description = :description';
            $params['description'] = $description;
        }
        if (!empty($couleur)) {
            $updateFields[] = 'couleur = :couleur';
            $params['couleur'] = $couleur;
        }
        if (!empty($icone)) {
            $updateFields[] = 'icone = :icone';
            $params['icone'] = $icone;
        }
        if ($actif !== null) {
            $updateFields[] = 'actif = :actif';
            $params['actif'] = $actif;
        }
        
        $updateFields[] = 'updated_at = NOW()';
        
        if (empty($updateFields)) {
            handleError('Aucune donnée à mettre à jour', 400);
        }
        
        $sql = "UPDATE master_data SET " . implode(', ', $updateFields) . " WHERE id = :id AND idtype = 3 RETURNING id, nom, description, code, couleur, actif, solde, ordre_affichage, icone";
        
        $result = $db->query($sql, $params);
        
        if (!$result || count($result) === 0) {
            throw new Exception('Aucune catégorie mise à jour');
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'Catégorie mise à jour avec succès',
            'data' => $result[0]
        ]);
    }
    
    // ✅ DELETE - Supprimer une catégorie
    elseif ($method === 'DELETE') {
        $id = trim($_GET['id'] ?? '');
        
        if (empty($id)) {
            handleError('ID de la catégorie requis', 400);
        }
        
        // Vérifier que la catégorie existe et appartient à idtype = 3
        $existing = $db->fetchOne(
            "SELECT id FROM master_data WHERE id = ? AND idtype = 3",
            [$id]
        );
        
        if (!$existing) {
            handleError('Catégorie non trouvée', 404);
        }
        
        // Supprimer la catégorie
        $result = $db->query(
            "DELETE FROM master_data WHERE id = ? AND idtype = 3 RETURNING nom",
            [$id]
        );
        
        if (!$result || count($result) === 0) {
            throw new Exception('Aucune catégorie supprimée');
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'Catégorie supprimée avec succès',
            'deleted_id' => $id,
            'data' => $result[0]
        ]);
    }
    
    else {
        handleError('Méthode non supportée ou action invalide', 405);
    }
    
} catch (Exception $e) {
    error_log("Erreur API master_data_categories_simple.php: " . $e->getMessage());
    handleError('Erreur serveur interne: ' . $e->getMessage(), 500);
}
?>