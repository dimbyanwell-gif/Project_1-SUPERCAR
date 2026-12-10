<?php
require __DIR__ . '/config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $mail = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    if ($mail) { db()->prepare('INSERT IGNORE INTO newsletter (email) VALUES (?)')->execute([$mail]); flash('success', 'Merci, votre inscription est enregistrée.'); }
    else flash('danger', 'Adresse e-mail invalide.');
}
$ref = $_SERVER['HTTP_REFERER'] ?? '';
$ok = $ref && parse_url($ref, PHP_URL_HOST) === explode(':', $_SERVER['HTTP_HOST'] ?? '')[0] ;   // évite toute redirection vers un autre site
redirect($ok ? $ref : 'index.php');
