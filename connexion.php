<?php
require __DIR__ . '/config.php';
$titre = 'Espace client'; $actif = '';
if (client_courant()) redirect('mon-compte.php');
$err = ''; $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? ''); $cle = 'c:' . ($_SERVER['REMOTE_ADDR'] ?? '') . $email;
    if (login_bloque($cle)) $err = 'Trop de tentatives. Réessayez dans quelques minutes.';
    else {
        $s = db()->prepare('SELECT id_client, mot_de_passe FROM client WHERE email = ?'); $s->execute([$email]); $u = $s->fetch();
        $pw = $_POST['password'] ?? '';
        // Comptes migrés de l'ancienne base : empreinte « sha256: » remplacée par bcrypt à la première connexion
        if ($u && str_starts_with($u['mot_de_passe'], 'sha256:') && hash_equals(substr($u['mot_de_passe'], 7), hash('sha256', $pw))) {
            db()->prepare('UPDATE client SET mot_de_passe = ? WHERE id_client = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id_client']]);
            $u['mot_de_passe'] = password_hash($pw, PASSWORD_DEFAULT);
        }
        if ($u && password_verify($pw, $u['mot_de_passe'])) {
            session_regenerate_id(true); $_SESSION['client_id'] = (int)$u['id_client'];
            redirect('mon-compte.php');
        }
        login_echec($cle); $err = 'E-mail ou mot de passe incorrect.';
    }
}
include __DIR__ . '/inc/header.php';
?>
<section class="page-hero"><div class="container-xl"><span class="eyebrow" style="color:var(--gold-2)">Espace client</span><h1>Connexion</h1></div></section>
<section class="block pt-5"><div class="container-xl"><div class="row justify-content-center"><div class="col-md-7 col-lg-5">
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
  <form class="panel" method="post"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label" for="email">E-mail</label><input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email"></div>
    <div class="mb-4"><label class="form-label" for="password">Mot de passe</label><input class="form-control" type="password" id="password" name="password" required autocomplete="current-password"></div>
    <button class="btn btn-dark-s w-100">Se connecter</button>
    <p class="text-center small mt-4 mb-0 text-muted">Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>
  </form>
</div></div></div></section>
<?php include __DIR__ . '/inc/footer.php'; ?>
