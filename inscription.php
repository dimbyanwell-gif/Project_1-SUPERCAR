<?php
require __DIR__ . '/config.php';
$titre = 'Créer un compte'; $actif = '';
$d = ['nom' => '', 'email' => '', 'telephone' => '']; $err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($d as $k => $_) $d[$k] = trim($_POST[$k] ?? ''); $pw = $_POST['password'] ?? '';
    if (mb_strlen($d['nom']) < 2) $err[] = 'Veuillez indiquer votre nom.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Adresse e-mail invalide.';
    if ($d['telephone'] !== '' && !preg_match('/^[0-9 +().-]{6,25}$/', $d['telephone'])) $err[] = 'Numéro de téléphone invalide.';
    if (strlen($pw) < 8 || !preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) $err[] = 'Le mot de passe doit contenir au moins 8 caractères, avec lettres et chiffres.';
    if ($pw !== ($_POST['password2'] ?? '')) $err[] = 'Les mots de passe ne correspondent pas.';
    if (!$err) {
        $x = db()->prepare('SELECT 1 FROM client WHERE email = ?'); $x->execute([$d['email']]);
        if ($x->fetch()) $err[] = 'Un compte existe déjà avec cet e-mail.';
        else {
            db()->prepare('INSERT INTO client (nom,email,telephone,mot_de_passe) VALUES (?,?,?,?)')
              ->execute([$d['nom'], $d['email'], $d['telephone'] ?: null, password_hash($pw, PASSWORD_DEFAULT)]);
            session_regenerate_id(true); $_SESSION['client_id'] = (int)db()->lastInsertId();
            flash('success', 'Bienvenue ! Votre compte est créé.'); redirect('mon-compte.php');
        }
    }
}
include __DIR__ . '/inc/header.php';
?>
<section class="page-hero"><div class="container-xl"><span class="eyebrow" style="color:var(--gold-2)">Espace client</span><h1>Créer un compte</h1></div></section>
<section class="block pt-5"><div class="container-xl"><div class="row justify-content-center"><div class="col-md-8 col-lg-6">
  <?php if ($err): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($err as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form class="panel" method="post" novalidate><?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-12"><label class="form-label" for="nom">Nom complet</label><input class="form-control" id="nom" name="nom" value="<?= e($d['nom']) ?>" required></div>
      <div class="col-md-6"><label class="form-label" for="email">E-mail</label><input class="form-control" type="email" id="email" name="email" value="<?= e($d['email']) ?>" required></div>
      <div class="col-md-6"><label class="form-label" for="telephone">Téléphone</label><input class="form-control" type="tel" id="telephone" name="telephone" value="<?= e($d['telephone']) ?>"></div>
      <div class="col-md-6"><label class="form-label" for="password">Mot de passe</label><input class="form-control" type="password" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
      <div class="col-md-6"><label class="form-label" for="password2">Confirmation</label><input class="form-control" type="password" id="password2" name="password2" required autocomplete="new-password"></div>
      <div class="col-12 pt-2"><button class="btn btn-dark-s w-100">Créer mon compte</button></div>
    </div>
    <p class="text-center small mt-4 mb-0 text-muted">Déjà inscrit ? <a href="connexion.php">Se connecter</a></p>
  </form>
</div></div></div></section>
<?php include __DIR__ . '/inc/footer.php'; ?>
