<?php
require __DIR__ . '/config.php';
$titre = 'Services & événements'; $actif = 'services';
$rows = db()->query("SELECT * FROM service WHERE actif = 1 ORDER BY type, date_evenement, id_service")->fetchAll();
$services = array_filter($rows, fn($r) => $r['type'] === 'Service');
$events = array_filter($rows, fn($r) => $r['type'] === 'Événement');
include __DIR__ . '/inc/header.php';
$mois = ['', 'janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
?>
<section class="page-hero"><div class="container-xl"><span class="eyebrow" style="color:var(--gold-2)">Accompagnement</span><h1>Services & événements</h1></div></section>
<section class="block"><div class="container-xl"><div class="row g-5">
  <?php foreach ($services as $s): ?>
    <div class="col-md-6 col-lg-3"><div class="feature"><?= icon($s['icone'], 34) ?><h3><?= e($s['libelle']) ?></h3><p class="text-muted"><?= nl2br(e($s['description'])) ?></p></div></div>
  <?php endforeach; ?>
</div></div></section>
<?php if ($events): ?>
<section class="block bg-ink"><div class="container-xl"><span class="eyebrow">Agenda</span><h2 class="mb-5">Prochains événements</h2>
  <div class="row g-4"><?php foreach ($events as $ev): $t = $ev['date_evenement'] ? strtotime($ev['date_evenement']) : null; ?>
    <div class="col-md-6"><div class="d-flex gap-4 py-4" style="border-top:1px solid rgba(255,255,255,.15)">
      <?php if ($t): ?><div class="text-center" style="min-width:70px"><div class="stat-n"><?= date('d', $t) ?></div><div class="stat-l"><?= $mois[(int)date('n', $t)] . ' ' . date('Y', $t) ?></div></div><?php endif; ?>
      <div><h3><?= e($ev['libelle']) ?></h3><p class="mb-0"><?= nl2br(e($ev['description'])) ?></p></div></div></div>
  <?php endforeach; ?></div></div></section>
<?php endif; ?>
<section class="block text-center"><div class="container-xl"><h2>Une question sur nos services ?</h2><div class="rule mx-auto"></div>
  <a class="btn btn-gold" href="contact.php">Nous contacter</a></div></section>
<?php include __DIR__ . '/inc/footer.php'; ?>
