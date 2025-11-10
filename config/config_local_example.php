<?php
/**
 * Exemple de configuration locale pour la production
 * Copiez ce fichier en config_local.php et modifiez selon votre environnement
 */

// ================================================================
// CONFIGURATION DE LA BASE DE DONNÉES
// ================================================================

// Adresse du serveur PostgreSQL
define('DB_HOST', 'localhost');

// Port PostgreSQL (généralement 5432)
define('DB_PORT', '5432');

// Nom de la base de données
define('DB_NAME', 'tresorerie');

// Utilisateur PostgreSQL
define('DB_USER', 'postgres');

// Mot de passe PostgreSQL
define('DB_PASS', 'votre_mot_de_passe');

// Charset de connexion
define('DB_CHARSET', 'utf8');

// ================================================================
// CONFIGURATION DE L'APPLICATION
// ================================================================

// Mode debug (FALSE en production !)
define('APP_DEBUG', false);

// Nom de l'application
define('APP_NAME', 'Gestion de Trésorerie');

// Version de l'application
define('APP_VERSION', '1.0.0');

// URL de base de l'application
define('BASE_URL', 'https://votre-domaine.com');

// Fuseau horaire
define('DEFAULT_TIMEZONE', 'Europe/Paris');

// ================================================================
// CONFIGURATION DE SÉCURITÉ
// ================================================================

// Token d'API pour l'authentification
define('SECURITY_TOKEN', 'generer_un_token_securise_ici');

// Domaines autorisés pour CORS (production)
$allowed_cors_origins = [
    'https://votre-domaine.com',
    'https://www.votre-domaine.com'
];

// Timeout des requêtes API (en secondes)
define('API_TIMEOUT', 30);

// Rate limiting (requêtes par minute)
define('RATE_LIMIT_PER_MINUTE', 60);

// ================================================================
// CONFIGURATION DES LOGS
// ================================================================

// Répertoire des logs
define('LOG_DIR', __DIR__ . '/../logs/');

// Niveau de log (DEBUG, INFO, WARNING, ERROR)
define('LOG_LEVEL', 'INFO');

// Activer les logs PHP
ini_set('log_errors', 1);
ini_set('error_log', LOG_DIR . 'php_errors.log');

// Créer le répertoire de logs s'il n'existe pas
if (!file_exists(LOG_DIR)) {
    mkdir(LOG_DIR, 0755, true);
}

// ================================================================
// CONFIGURATION EMAIL (optionnel)
// ================================================================

// Serveur SMTP
define('SMTP_HOST', 'localhost');
define('SMTP_PORT', 587);
define('SMTP_USER', 'noreply@votre-domaine.com');
define('SMTP_PASS', 'mot_de_passe_smtp');
define('SMTP_FROM', 'noreply@votre-domaine.com');

// ================================================================
// CONFIGURATION SESSION
// ================================================================

// Durée de session (en secondes)
define('SESSION_LIFETIME', 3600); // 1 heure

// Nom de la session
define('SESSION_NAME', 'TRESORERIE_SESSION');

// ================================================================
// CONFIGURATION UPLOAD (si applicable)
// ================================================================

// Taille maximum d'upload (en bytes)
define('MAX_UPLOAD_SIZE', 5242880); // 5MB

// Répertoire d'upload
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

// Types de fichiers autorisés
$allowed_file_types = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];

// ================================================================
// CONFIGURATION CACHE (optionnel)
// ================================================================

// Activer le cache
define('ENABLE_CACHE', true);

// Durée du cache (en secondes)
define('CACHE_LIFETIME', 3600);

// Répertoire de cache
define('CACHE_DIR', __DIR__ . '/../cache/');

// ================================================================
// VALIDATION ET SÉCURITÉ
// ================================================================

// Vérifier que la configuration est complète
if (DB_HOST === '' || DB_NAME === '' || DB_USER === '') {
    die('Configuration de base de données incomplète. Vérifiez config_local.php');
}

// Vérifier que le mode debug est désactivé en production
if (APP_DEBUG === true) {
    error_log('ATTENTION: APP_DEBUG est activé ! Désactivez-le en production.');
}

// Vérifier que le token de sécurité est défini
if (defined('SECURITY_TOKEN') && SECURITY_TOKEN === '') {
    error_log('ATTENTION: SECURITY_TOKEN n\'est pas défini !');
}

// Définir le fuseau horaire
date_default_timezone_set(DEFAULT_TIMEZONE);

// Configuration des erreurs selon le mode debug
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    ini_set('log_errors', 1);
}

// ================================================================
// CONFIGURATION FINALE
// ================================================================

// Messages système
define('SYSTEM_MAINTENANCE', false);
define('MAINTENANCE_MESSAGE', 'Le système est en maintenance. Veuillez réessayer plus tard.');

// Version de sécurité
define('SECURITY_VERSION', '1.0.0');

echo "Configuration locale chargée avec succès.\n";
echo "Mode debug: " . (APP_DEBUG ? "Activé (DEV)" : "Désactivé (PROD)") . "\n";
echo "Base de données: " . DB_NAME . " sur " . DB_HOST . ":" . DB_PORT . "\n";
echo "Logs: " . LOG_DIR . "\n";
?>