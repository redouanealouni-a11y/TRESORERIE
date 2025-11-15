<?php

// ✅ VERSION SIMPLIFIÉE - PRÉCÉDENCE SIMPLE COMME LES TYPES
ob_start();

ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

if (!defined('ALLOWED_ORIGIN')) {
    define('ALLOWED_ORIGIN', '*'); 
}

require_once __DIR__ . '/../config/database.php';

// Fonctions utilitaires
if (!function_exists('handleError')) {
    function handleError($message, $statusCode = 400) {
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
}

if (!function_exists('jsonResponse')) {
    function jsonResponse($data) {
        if (ob_get_level()) ob_clean();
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
    
    // Debug
    error_log("🔍 API Categories V2: method={$method}, action=" . ($_GET['action'] ?? 'null') . ", id=" . ($_GET['id'] ?? 'null'));
    
    // ✅ PRIORITÉ: Récupérer une catégorie par ID (si id est présent)
    if ($method === 'GET' && isset($_GET['id'])) {
        $id = $_GET['id'];
        
        if (empty($id) || $id === 'undefined' || $id === 'null') {
            handleError('ID de la catégorie requis et valide', 400);
        }
        
        // Validation UUID ou numérique
        $isValidUUID = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id);
        $isNumeric = is_numeric($id);
        
        if (!$isValidUUID && !$isNumeric) {
            handleError('ID doit être un UUID valide ou un nombre', 400);
        }
        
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
        
        // Formatage identique aux types
        $formatted_categorie = [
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
        
        jsonResponse(['success' => true, 'data' => $formatted_categorie]);
    }
    
    // ✅ Récupérer toutes les catégories (si aucun id) - IDENTIQUE AUX TYPES
    elseif ($method === 'GET' && (!isset($_GET['action']) || $_GET['action'] === null)) {
        $includeInactive = $_GET['include_inactive'] ?? false;
        
        // ⭐ SEULE DIFFÉRENCE: idtype = 3 au lieu de idtype = 1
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

        // Formatage identique aux types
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
            'count' => count($formatted_categories),
            'total' => count($formatted_categories)
        ]);
    }
    
    // ✅ PHASE 2: Ajout support pour CREATE (POST) - NOUVELLES CATÉGORIES
    elseif ($method === 'POST' && (!isset($_GET['action']) || $_GET['action'] === null)) {
        // Vérifier si c'est une création (pas d'ID fourni) ou une modification (ID fourni)
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input) {
            handleError('Données JSON invalides', 400);
        }
        
        $nom = trim($input['nom'] ?? '');
        $description = trim($input['description'] ?? '');
        $code = trim($input['code'] ?? '');
        $couleur = trim($input['couleur'] ?? '#10B981');
        $actif = $input['actif'] ?? true;
        $ordre_affichage = (int)($input['ordre_affichage'] ?? 0);
        
        if (empty($nom)) {
            handleError('Le nom de la catégorie est requis', 400);
        }
        
        // Générer un UUID pour la nouvelle catégorie
        $uuid = sprintf(
            '%08s-%04s-%04s-%04s-%08s',
            bin2hex(random_bytes(4)),
            bin2hex(random_bytes(2)),
            bin2hex(random_bytes(2)),
            bin2hex(random_bytes(2)),
            bin2hex(random_bytes(4))
        );
        
        // Préparer les données d'insertion
        $insertData = [
            'id' => $uuid,
            'idtype' => 3, // Catégories
            'code' => $code,
            'nom' => $nom,
            'description' => $description,
            'couleur' => $couleur,
            'actif' => $actif ? 1 : 0,
            'ordre_affichage' => $ordre_affichage,
            'solde' => 0.00,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Exécuter l'insertion
        $insertFields = array_keys($insertData);
        $placeholders = array_map(function($field) { return ':' . $field; }, $insertFields);
        
        $query = "INSERT INTO master_data (" . implode(', ', $insertFields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        
        $result = $db->execute($query, $insertData);
        
        if (!$result) {
            handleError('Erreur lors de la création de la catégorie', 500);
        }
        
        // Récupérer la catégorie créée
        $categorieCree = $db->fetchOne("SELECT * FROM master_data WHERE id = ?", [$uuid]);
        
        $formatted_categorie = [
            'id' => $categorieCree['id'],
            'idtype' => (int)$categorieCree['idtype'],
            'code' => $categorieCree['code'] ?: '',
            'nom' => $categorieCree['nom'] ?: '',
            'description' => $categorieCree['description'] ?: '',
            'couleur' => $categorieCree['couleur'] ?: '#10B981',
            'actif' => (bool)($categorieCree['actif'] ?? true),
            'ordre_affichage' => (int)($categorieCree['ordre_affichage'] ?? 0),
            'created_at' => $categorieCree['created_at'],
            'updated_at' => $categorieCree['updated_at'],
            'solde' => (float)($categorieCree['solde'] ?: 0.00)
        ];
        
        jsonResponse([
            'success' => true,
            'message' => 'Catégorie créée avec succès',
            'data' => $formatted_categorie
        ]);
    }
    
    // ✅ PHASE 2.2: Ajout support pour PUT/PATCH - MODIFICATION DE CATÉGORIES
    elseif ($method === 'PUT' || ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'update')) {
        // Modification d'une catégorie par ID
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || empty($input['id'])) {
            handleError('ID de la catégorie requis pour la modification', 400);
        }
        
        $id = trim($input['id']);
        $nom = trim($input['nom'] ?? '');
        $description = trim($input['description'] ?? '');
        $code = trim($input['code'] ?? '');
        $couleur = trim($input['couleur'] ?? '#10B981');
        $actif = $input['actif'] ?? true;
        $ordre_affichage = (int)($input['ordre_affichage'] ?? 0);
        
        if (empty($nom)) {
            handleError('Le nom de la catégorie est requis', 400);
        }
        
        // Validation plus flexible des IDs
        $isValidUUID = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id);
        $isNumeric = is_numeric($id);
        $isSimpleString = strlen($id) > 0 && !preg_match('/[^\w\-]/', $id);
        
        // Accepter l'ID si c'est un UUID, un nombre, ou une chaîne simple valide
        // Si ce n'est pas un format standard, on vérifiera qu'il existe dans la base
        if (!$isValidUUID && !$isNumeric && !$isSimpleString) {
            // Vérifier dans la base si cet ID existe pour éviter les erreurs de validation
            $existsCheck = $db->fetchOne(
                "SELECT id FROM master_data WHERE id = ? AND idtype = 3", 
                [$id]
            );
            
            if (!$existsCheck) {
                handleError('ID de catégorie non trouvé dans la base de données', 404);
            }
        }
        
        // Vérifier que la catégorie existe et est de type 3 (catégorie)
        $existingCategory = $db->fetchOne(
            "SELECT id, nom FROM master_data WHERE id = ? AND idtype = 3", 
            [$id]
        );
        
        if (!$existingCategory) {
            handleError('Catégorie non trouvée ou type incorrect', 404);
        }
        
        // Mettre à jour la catégorie
        $updateData = [
            'nom' => $nom,
            'description' => $description,
            'code' => $code,
            'couleur' => $couleur,
            'actif' => $actif ? 1 : 0,
            'ordre_affichage' => $ordre_affichage,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $updateFields = [];
        $updateValues = [];
        
        foreach ($updateData as $field => $value) {
            $updateFields[] = "$field = ?";
            $updateValues[] = $value;
        }
        
        $updateValues[] = $id; // Pour la clause WHERE
        
        $query = "UPDATE master_data SET " . implode(', ', $updateFields) . " WHERE id = ? AND idtype = 3";
        
        try {
            $affectedRows = $db->execute($query, $updateValues);
            
            if ($affectedRows === 0) {
                handleError('Aucune catégorie trouvée avec cet ID ou modification impossible (0 lignes affectées)', 404);
            }
            
            if ($affectedRows < 0) {
                handleError('Erreur lors de la modification de la catégorie', 500);
            }
            
        } catch (Exception $e) {
            handleError('Erreur de base de données lors de la modification : ' . $e->getMessage(), 500);
        }
        
        // Récupérer la catégorie modifiée
        $categorieModifiee = $db->fetchOne("SELECT * FROM master_data WHERE id = ?", [$id]);
        
        $formatted_categorie = [
            'id' => $categorieModifiee['id'],
            'idtype' => (int)$categorieModifiee['idtype'],
            'code' => $categorieModifiee['code'] ?: '',
            'nom' => $categorieModifiee['nom'] ?: '',
            'description' => $categorieModifiee['description'] ?: '',
            'couleur' => $categorieModifiee['couleur'] ?: '#10B981',
            'actif' => (bool)($categorieModifiee['actif'] ?? true),
            'ordre_affichage' => (int)($categorieModifiee['ordre_affichage'] ?? 0),
            'created_at' => $categorieModifiee['created_at'],
            'updated_at' => $categorieModifiee['updated_at'],
            'solde' => (float)($categorieModifiee['solde'] ?: 0.00)
        ];
        
        jsonResponse([
            'success' => true,
            'message' => 'Catégorie modifiée avec succès',
            'data' => $formatted_categorie
        ]);
    }
    
    // ✅ PHASE 2.3: Ajout support pour DELETE - SUPPRESSION DE CATÉGORIES
    elseif ($method === 'DELETE') {
        // Suppression d'une catégorie par ID
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || empty($input['id'])) {
            handleError('ID de la catégorie requis pour la suppression', 400);
        }
        
        $id = trim($input['id']);
        
        // Validation UUID ou numérique
        $isValidUUID = preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id);
        $isNumeric = is_numeric($id);
        
        if (!$isValidUUID && !$isNumeric) {
            handleError('ID doit être un UUID valide ou un nombre', 400);
        }
        
        // Vérifier que la catégorie existe et est de type 3 (catégorie)
        $categorie = $db->fetchOne(
            "SELECT id, nom FROM master_data WHERE id = ? AND idtype = 3", 
            [$id]
        );
        
        if (!$categorie) {
            handleError('Catégorie non trouvée ou type incorrect', 404);
        }
        
        // Supprimer la catégorie
        $result = $db->execute("DELETE FROM master_data WHERE id = ? AND idtype = 3", [$id]);
        
        if (!$result) {
            handleError('Erreur lors de la suppression de la catégorie', 500);
        }
        
        jsonResponse([
            'success' => true,
            'message' => 'Catégorie "' . $categorie['nom'] . '" supprimée avec succès',
            'deleted_id' => $id
        ]);
    }
    
    // 🚫 SIMPLE: Pas d'autres opérations pour l'instant (comme les types)
    else {
        handleError('Action non supportée. Utilisez GET pour récupérer, POST pour créer, PUT pour modifier, DELETE pour supprimer', 405);
    }

} catch (Exception $e) {
    error_log('Erreur API Categories V2: ' . $e->getMessage());
    handleError('Erreur serveur interne: ' . $e->getMessage(), 500);
}
?>