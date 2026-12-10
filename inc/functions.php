<?php
/* Compatibilité PHP 7.4 (MAMP) : fonctions natives de PHP 8 */
if (!function_exists('str_contains'))    { function str_contains(string $h, string $n): bool { return $n === '' || strpos($h, $n) !== false; } }
if (!function_exists('str_starts_with')) { function str_starts_with(string $h, string $n): bool { return strncmp($h, $n, strlen($n)) === 0; } }
if (!function_exists('str_ends_with'))   { function str_ends_with(string $h, string $n): bool { return $n === '' || substr($h, -strlen($n)) === $n; } }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money($n): string { return number_format((float)$n, 0, ',', ' ') . ' ' . DEVISE; }
function redirect(string $url) { header('Location: ' . $url); exit; }

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) { http_response_code(419); exit('Session expirée, veuillez recharger la page.'); }
}

/* ---------- Messages flash ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flash_show(): string {
    $h = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) {
        $h .= '<div class="alert alert-' . e($t) . ' alert-dismissible fade show" role="alert">' . e($m)
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button></div>';
    }
    unset($_SESSION['flash']);
    return $h;
}

/* ---------- Authentification ---------- */
function client_courant(): ?array {
    if (empty($_SESSION['client_id'])) return null;
    $s = db()->prepare('SELECT id_client, nom, email, telephone FROM client WHERE id_client = ?');
    $s->execute([$_SESSION['client_id']]);
    return $s->fetch() ?: null;
}
function admin_guard(?string $role = null): array {
    if (empty($_SESSION['admin'])) redirect(admin_url('login.php'));
    if ($role && $_SESSION['admin']['role'] !== $role) { http_response_code(403); exit('Accès réservé.'); }
    return $_SESSION['admin'];
}
function admin_url(string $f): string { return (str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ? '' : 'admin/') . $f; }

/** Limite les tentatives de connexion : 5 essais par 10 minutes et par session/IP. */
function login_bloque(string $cle): bool {
    $t = &$_SESSION['tentatives'][$cle];
    $t = array_filter($t ?? [], fn($x) => $x > time() - 600);
    return count($t) >= 5;
}
function login_echec(string $cle): void { $_SESSION['tentatives'][$cle][] = time(); usleep(400000); }

/* ---------- Divers ---------- */
function asset(string $p): string { global $base; return ($base ?? '') . $p; }
function img_voiture(?string $p): string {
    if ($p && preg_match('#^https?://#i', $p)) return $p;      // anciennes images saisies sous forme d'URL
    return asset($p ?: 'assets/img/hero.jpg');
}

/** Envoi sécurisé d'une image : type réel vérifié, taille limitée, nom aléatoire. */
function upload_image(array $f): ?string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 4 * 1024 * 1024) throw new RuntimeException('Image invalide ou supérieure à 4 Mo.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext) throw new RuntimeException('Formats acceptés : JPG, PNG, WebP.');
    $nom = 'uploads/' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], dirname(__DIR__) . '/' . $nom)) throw new RuntimeException('Échec de l\'envoi.');
    return $nom;
}
function pagination(int $total, int $page, int $parPage, array $params = []): string {
    $n = (int)ceil($total / $parPage); if ($n <= 1) return '';
    $lien = fn($p) => '?' . http_build_query($params + ['page' => $p]);
    $h = '<nav aria-label="Pagination"><ul class="pagination justify-content-center">';
    $h .= '<li class="page-item' . ($page <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . e($lien(max(1, $page - 1))) . '">Précédent</a></li>';
    for ($i = 1; $i <= $n; $i++)
        $h .= '<li class="page-item' . ($i === $page ? ' active' : '') . '"><a class="page-link" href="' . e($lien($i)) . '">' . $i . '</a></li>';
    $h .= '<li class="page-item' . ($page >= $n ? ' disabled' : '') . '"><a class="page-link" href="' . e($lien(min($n, $page + 1))) . '">Suivant</a></li></ul></nav>';
    return $h;
}
/** Icônes SVG (trait fin) : remplacent les emojis. */
function icon(string $n, int $s = 24): string {
    $p = [
     'key'=>'<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3M14 9l2 2"/>',
     'truck'=>'<path d="M2 6h11v10H2zM13 10h4l4 4v2h-8z"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
     'compass'=>'<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
     'shield'=>'<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
     'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="1"/><path d="M3 10h18M8 3v4M16 3v4"/>',
     'wrench'=>'<path d="M14 6a4 4 0 005 5l-9 9a2 2 0 01-3-3l9-9a4 4 0 01-2-2z"/>',
     'search'=>'<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
     'user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/>',
     'heart'=>'<path d="M12 20s-8-5-8-11a4.5 4.5 0 018-2.5A4.5 4.5 0 0120 9c0 6-8 11-8 11z"/>',
     'compare'=>'<path d="M8 4v16M16 4v16M4 8l4-4 4 4M12 16l4 4 4-4"/>',
     'phone'=>'<path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/>',
     'pin'=>'<path d="M12 21s7-6 7-11a7 7 0 10-14 0c0 5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
     'gauge'=>'<path d="M4 17a8 8 0 1116 0M12 17l4-6"/>',
     'fuel'=>'<path d="M5 21V5a1 1 0 011-1h8a1 1 0 011 1v16M5 21h10M15 9h2l2 2v7a1.5 1.5 0 01-3 0v-4"/>',
     'gear'=>'<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>',
     'bolt'=>'<path d="M13 2L5 14h6l-1 8 8-12h-6z"/>',
    ];
    return '<svg width="'.$s.'" height="'.$s.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($p[$n] ?? $p['wrench']).'</svg>';
}

function mdp_valide(string $p): bool { return strlen($p) >= 8 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p); }
