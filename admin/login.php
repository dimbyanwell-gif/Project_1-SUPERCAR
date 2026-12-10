<?php
require __DIR__ . '/../config.php';
if (!empty($_SESSION['admin'])) redirect('index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nom = trim($_POST['nom_utilisateur'] ?? ''); $cle = 'a:' . ($_SERVER['REMOTE_ADDR'] ?? '') . $nom;
    if (login_bloque($cle)) $err = 'Trop de tentatives. Réessayez dans 10 minutes.';
    else {
        $s = db()->prepare('SELECT * FROM login_admin WHERE nom_utilisateur = ? AND actif = 1'); $s->execute([$nom]); $u = $s->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = ['id' => (int)$u['id_utilisateur'], 'nom' => $u['nom_complet'], 'role' => $u['role']];
            db()->prepare('UPDATE login_admin SET derniere_connexion = NOW() WHERE id_utilisateur = ?')->execute([$u['id_utilisateur']]);
            redirect('index.php');
        }
        login_echec($cle); $err = 'Identifiants incorrects.';
    }
}
$base = '../';
?><!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Connexion — SuperCar Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Inter:wght@400;500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet"><link href="../assets/css/admin.css" rel="stylesheet"></head>
<body><div class="login-wrap"><form class="login-box" method="post"><?= csrf_field() ?>
  <div class="brand text-center mb-1" style="color:var(--ink)!important">SUPER<span>CAR</span></div>
  <p class="text-center text-muted small mb-4" style="letter-spacing:.2em;text-transform:uppercase">Espace administration</p>
  <?php if ($err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endif; ?>
  <div class="mb-3"><label class="form-label" for="u">Identifiant</label><input class="form-control" id="u" name="nom_utilisateur" required autofocus autocomplete="username"></div>
  <div class="mb-4"><label class="form-label" for="p">Mot de passe</label><input class="form-control" type="password" id="p" name="password" required autocomplete="current-password"></div>
  <button class="btn btn-dark-s w-100">Connexion</button>
  <p class="text-center mt-4 mb-0 small"><a href="../index.php">&larr; Retour au site</a></p>
</form></div></body></html>
