<?php
// Copiez ce fichier en config.local.php et adaptez-le.

// --- MAMP (Mac) : MySQL sur le port 8889, root / root ---
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '8889');
define('DB_NAME', 'supercar');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DEBUG', true);          // à mettre à false en production

// --- XAMPP / WAMP : DB_PORT '3306', DB_USER 'root', DB_PASS '' ---
// --- AlwaysData : DB_HOST 'mysql-VOTRECOMPTE.alwaysdata.net', DB_PORT '3306', identifiants de votre compte, DEBUG false ---
