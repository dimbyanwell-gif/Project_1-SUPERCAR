<?php
/**
 * Configuration SUPERCAR-WEB.
 * Les identifiants réels ne doivent JAMAIS être dans le code versionné :
 * copiez config.local.example.php en config.local.php et renseignez-le.
 */
if (is_file(__DIR__ . '/config.local.php')) { require __DIR__ . '/config.local.php'; }

defined('DB_HOST') || define('DB_HOST', 'localhost');
defined('DB_PORT') || define('DB_PORT', '3306');
defined('DEBUG')   || define('DEBUG', false);   // true en local : affiche la vraie erreur de connexion
defined('DB_NAME') || define('DB_NAME', 'supercar');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', 'root');

// Informations affichées sur le site (à adapter)
const SITE_NOM     = 'SuperCar';
const SITE_TEL     = '+230 5478 5893';
const SITE_EMAIL   = 'contact@supercar.mu';
const SITE_ADRESSE = 'Siège social, Maurice';
const DEVISE       = '€';
const PAR_PAGE     = 9;     // voitures par page (pagination)

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit(DEBUG ? 'Erreur BDD : ' . htmlspecialchars($e->getMessage()) : 'Service momentanément indisponible.');   // aucun détail technique affiché
        }
    }
    return $pdo;
}
require_once __DIR__ . '/inc/functions.php';
