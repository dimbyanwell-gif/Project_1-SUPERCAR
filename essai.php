<?php
require __DIR__ . '/config.php'; require __DIR__ . '/inc/creneaux.php';
$titre = 'Demande d\'essai'; $actif = 'essai';
$client = client_courant();
$voitures = db()->query("SELECT v.id_voiture, v.modele, v.annee, m.nom marque FROM voiture v JOIN marque m ON m.id_marque = v.id_marque WHERE v.statut = 'Disponible' ORDER BY m.nom, v.modele")->fetchAll();
$d = ['voiture' => (int)($_GET['voiture'] ?? 0), 'nom' => $client['nom'] ?? '', 'email' => $client['email'] ?? '', 'telephone' => $client['telephone'] ?? '', 'date' => '', 'heure' => '', 'message' => ''];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['nom','email','telephone','date','heure','message'] as $k) $d[$k] = trim($_POST[$k] ?? '');
    $d['voiture'] = (int)($_POST['voiture'] ?? 0);
    if (mb_strlen($d['nom']) < 2) $err[] = 'Veuillez indiquer votre nom.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Adresse e-mail invalide.';
    if ($d['telephone'] !== '' && !preg_match('/^[0-9 +().-]{6,25}$/', $d['telephone'])) $err[] = 'Numéro de téléphone invalide.';
    if (!in_array($d['voiture'], array_column($voitures, 'id_voiture'))) $err[] = 'Veuillez choisir un véhicule disponible.';
    if (!date_valide($d['date'])) $err[] = 'Date invalide (du lundi au samedi, dans les 90 prochains jours).';
    if (!in_array($d['heure'], HEURES_ESSAI, true)) $err[] = 'Veuillez choisir un créneau horaire.';
    if (!$err && in_array($d['heure'], creneaux_pris($d['voiture'], $d['date']), true)) $err[] = 'Ce créneau vient d\'être réservé, merci d\'en choisir un autre.';
    if (!$err) {
        try {
            db()->prepare('INSERT INTO essai (id_voiture,id_client,nom,email,telephone,date_essai,heure_essai,message) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$d['voiture'], $client['id_client'] ?? null, $d['nom'], $d['email'], $d['telephone'] ?: null, $d['date'], $d['heure'], mb_substr($d['message'], 0, 500) ?: null]);
            flash('success', 'Votre demande d\'essai est enregistrée. Nous vous confirmons le rendez-vous très prochainement.');
            redirect($client ? 'mon-compte.php' : 'essai.php');
        } catch (PDOException $e) {
            if ($e->getCode() !== '45000') throw $e;               // trigger trg_essai_no_doublon : créneau pris entre-temps
            $err[] = 'Ce créneau vient d\'être réservé, merci d\'en choisir un autre.';
        }
    }
}
include __DIR__ . '/inc/header.php';
?>
<section class="page-hero"><div class="container-xl"><span class="eyebrow" style="color:var(--gold-2)">Sur rendez-vous</span><h1>Demande d'essai</h1>
  <p class="mb-0" style="max-width:560px">Choisissez votre véhicule et votre créneau. Un conseiller confirme ensuite votre rendez-vous au siège social.</p></div></section>
<section class="block pt-5"><div class="container-xl"><div class="row justify-content-center"><div class="col-lg-8">

  <?php if ($err): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($err as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form class="panel" method="post" id="formEssai" novalidate>
    <?= csrf_field() ?>
    <div class="row g-3">
      <div class="col-12"><label class="form-label" for="voiture">Véhicule</label>
        <select class="form-select" id="voiture" name="voiture" required><option value="">Sélectionnez un véhicule</option>
          <?php foreach ($voitures as $v): ?><option value="<?= $v['id_voiture'] ?>" <?= $d['voiture'] === (int)$v['id_voiture'] ? 'selected' : '' ?>><?= e($v['marque'] . ' ' . $v['modele'] . ' (' . $v['annee'] . ')') ?></option><?php endforeach; ?></select></div>
      <div class="col-md-6"><label class="form-label" for="nom">Nom complet</label><input class="form-control" id="nom" name="nom" value="<?= e($d['nom']) ?>" required minlength="2" autocomplete="name"></div>
      <div class="col-md-6"><label class="form-label" for="email">E-mail</label><input class="form-control" type="email" id="email" name="email" value="<?= e($d['email']) ?>" required autocomplete="email"></div>
      <div class="col-md-6"><label class="form-label" for="telephone">Téléphone (facultatif)</label><input class="form-control" type="tel" id="telephone" name="telephone" value="<?= e($d['telephone']) ?>" autocomplete="tel"></div>
      <div class="col-md-6"><label class="form-label" for="date">Date souhaitée</label><input class="form-control" type="date" id="date" name="date" value="<?= e($d['date']) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" max="<?= date('Y-m-d', strtotime('+90 days')) ?>" required></div>
      <div class="col-12"><label class="form-label">Créneau</label>
        <div class="slots" id="slots"><?php foreach (HEURES_ESSAI as $h): ?><div class="slot"><input type="radio" name="heure" id="h<?= substr($h,0,2) ?>" value="<?= $h ?>" <?= $d['heure'] === $h ? 'checked' : '' ?>><label for="h<?= substr($h,0,2) ?>"><?= $h ?></label></div><?php endforeach; ?></div>
        <div class="form-text" id="slotInfo">Choisissez un véhicule et une date pour voir les créneaux libres (fermé le dimanche).</div></div>
      <div class="col-12"><label class="form-label" for="message">Message (facultatif)</label><textarea class="form-control" id="message" name="message" rows="3" maxlength="500"><?= e($d['message']) ?></textarea></div>
      <div class="col-12 pt-2"><button class="btn btn-gold" type="submit">Envoyer ma demande</button></div>
    </div>
  </form>
</div></div></div></section>
<script>
(() => {
  const v = document.getElementById('voiture'), d = document.getElementById('date'), info = document.getElementById('slotInfo');
  const load = async () => {
    if (!v.value || !d.value) return;
    try {
      const r = await (await fetch('api/creneaux.php?voiture=' + v.value + '&date=' + d.value)).json();
      if (r.erreur) { info.textContent = r.erreur; document.querySelectorAll('#slots input').forEach(i => { i.disabled = true; i.checked = false; }); return; }
      r.creneaux.forEach(c => { const i = document.querySelector('#slots input[value="' + c.h + '"]'); i.disabled = !c.libre; if (!c.libre) i.checked = false; });
      info.textContent = 'Les créneaux barrés sont déjà réservés.';
    } catch (e) { info.textContent = 'Impossible de charger les disponibilités.'; }
  };
  v.addEventListener('change', load); d.addEventListener('change', load); load();
  document.getElementById('formEssai').addEventListener('submit', e => {
    if (!document.querySelector('#slots input:checked')) { e.preventDefault(); info.textContent = 'Veuillez sélectionner un créneau.'; info.classList.add('text-danger'); }
  });
})();
</script>
<?php include __DIR__ . '/inc/footer.php'; ?>
