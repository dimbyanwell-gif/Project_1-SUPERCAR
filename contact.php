<?php
require __DIR__ . '/config.php';
$titre = 'Contact'; $actif = 'contact';
$d = ['nom' => '', 'email' => '', 'objet' => trim($_GET['objet'] ?? ''), 'message' => '']; $err = [];
if ($c = client_courant()) { $d['nom'] = $c['nom']; $d['email'] = $c['email']; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!empty($_POST['site_web'])) redirect('contact.php');                       // champ piège anti-robots
    foreach ($d as $k => $_) $d[$k] = trim($_POST[$k] ?? '');
    if (mb_strlen($d['nom']) < 2) $err[] = 'Veuillez indiquer votre nom.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Adresse e-mail invalide.';
    if (mb_strlen($d['objet']) < 3) $err[] = 'Veuillez préciser l\'objet.';
    if (mb_strlen($d['message']) < 10) $err[] = 'Votre message est trop court.';
    if (!$err) {
        db()->prepare('INSERT INTO contact (nom,email,objet,message) VALUES (?,?,?,?)')->execute([$d['nom'], $d['email'], mb_substr($d['objet'], 0, 150), mb_substr($d['message'], 0, 3000)]);
        flash('success', 'Merci, votre message a bien été envoyé. Nous vous répondrons rapidement.');
        redirect('contact.php');
    }
}
include __DIR__ . '/inc/header.php';
?>
<section class="page-hero"><div class="container-xl"><span class="eyebrow" style="color:var(--gold-2)">Parlons-en</span><h1>Contactez-nous</h1></div></section>
<section class="block pt-5"><div class="container-xl"><div class="row g-5">
  <div class="col-lg-4">
    <h3>Coordonnées</h3><div class="rule"></div>
    <p><?= icon('pin', 18) ?> <?= e(SITE_ADRESSE) ?></p>
    <p><?= icon('phone', 18) ?> <a href="tel:<?= e(preg_replace('/\s+/', '', SITE_TEL)) ?>"><?= e(SITE_TEL) ?></a></p>
    <p class="text-muted">Du lundi au samedi, sur rendez-vous pour les essais.</p>
  </div>
  <div class="col-lg-8">

    <?php if ($err): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($err as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form class="panel" method="post" novalidate>
      <?= csrf_field() ?><input type="text" name="site_web" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="nom">Nom</label><input class="form-control" id="nom" name="nom" value="<?= e($d['nom']) ?>" required></div>
        <div class="col-md-6"><label class="form-label" for="email">E-mail</label><input class="form-control" type="email" id="email" name="email" value="<?= e($d['email']) ?>" required></div>
        <div class="col-12"><label class="form-label" for="objet">Objet</label><input class="form-control" id="objet" name="objet" value="<?= e($d['objet']) ?>" required maxlength="150"></div>
        <div class="col-12"><label class="form-label" for="message">Message</label><textarea class="form-control" id="message" name="message" rows="6" required minlength="10" maxlength="3000"><?= e($d['message']) ?></textarea></div>
        <div class="col-12"><button class="btn btn-gold">Envoyer</button></div>
      </div>
    </form>
  </div>
</div></div></section>
<?php include __DIR__ . '/inc/footer.php'; ?>
