<?php
require __DIR__ . '/config.php'; require __DIR__ . '/inc/carte.php';
$s = db()->prepare(SQL_VOITURE . ' WHERE v.id_voiture = ?'); $s->execute([(int)($_GET['id'] ?? 0)]);
$v = $s->fetch();
if (!$v) { http_response_code(404); $titre = 'Introuvable'; include 'inc/header.php'; echo '<section class="page-hero"><div class="container-xl"><h1>Véhicule introuvable</h1><a class="btn btn-gold mt-3" href="voitures.php">Retour à la collection</a></div></section>'; include 'inc/footer.php'; exit; }
$titre = $v['marque'] . ' ' . $v['modele']; $actif = 'voitures';
$desc = mb_substr($v['description'] ?? '', 0, 155);
$sim = db()->prepare(SQL_VOITURE . " WHERE v.id_marque = ? AND v.id_voiture <> ? AND v.statut <> 'Vendue' ORDER BY RAND() LIMIT 3");
$sim->execute([$v['id_marque'], $v['id_voiture']]); $similaires = $sim->fetchAll();
$dispo = $v['statut'] === 'Disponible';
$specs = ['Année' => $v['annee'], 'Kilométrage' => $v['kilometrage'] > 0 ? number_format($v['kilometrage'], 0, ',', ' ') . ' km' : 'Neuf',
  'Carburant' => $v['carburant'], 'Boîte de vitesses' => $v['transmission'], 'Puissance' => $v['puissance_ch'] ? $v['puissance_ch'] . ' ch' : null,
  'Couleur' => $v['couleur'], 'État' => $v['etat'], 'Pays d\'origine' => $v['pays_origine']];
include __DIR__ . '/inc/header.php';
?>
<section class="page-hero pb-4"><div class="container-xl">
  <a href="voitures.php" class="small text-muted-2">&larr; Retour à la collection</a>
  <span class="eyebrow mt-4" style="color:var(--gold-2)"><?= e($v['marque']) ?></span><h1 class="mb-0"><?= e($v['modele']) ?></h1>
</div></section>
<section class="block pt-5"><div class="container-xl"><div class="row g-5">
  <div class="col-lg-7">
    <img class="img-fluid w-100" src="<?= e(img_voiture($v['image'])) ?>" alt="<?= e($titre) ?>">
    <?php if ($v['description']): ?><h3 class="mt-5">Présentation</h3><div class="rule"></div><p class="text-muted"><?= nl2br(e($v['description'])) ?></p><?php endif; ?>
  </div>
  <div class="col-lg-5">
    <div class="big-price"><?= money($v['prix']) ?></div>
    <p class="small text-muted mb-4"><?= $dispo ? 'Disponible' : e($v['statut']) ?></p>
    <div class="d-grid gap-2 mb-4">
      <?php if ($dispo): ?><a class="btn btn-gold" href="essai.php?voiture=<?= $v['id_voiture'] ?>">Demander un essai</a><?php endif; ?>
      <a class="btn btn-line" href="contact.php?objet=<?= urlencode('Renseignement : ' . $titre) ?>">Poser une question</a>
      <a class="btn btn-line" href="tel:<?= e(preg_replace('/\s+/', '', SITE_TEL)) ?>"><?= icon('phone', 16) ?> Appeler</a>
    </div>
    <div class="d-flex gap-2 mb-4">
      <button class="cmp-btn w-auto px-3 gap-2" style="display:inline-flex;align-items:center;width:auto" data-id="<?= $v['id_voiture'] ?>"><?= icon('compare', 16) ?> <small>Comparer</small></button>
      <button class="fav-btn w-auto px-3 gap-2" style="display:inline-flex;align-items:center;width:auto" data-id="<?= $v['id_voiture'] ?>"><?= icon('heart', 16) ?> <small>Favori</small></button>
    </div>
    <table class="spec-table mb-5"><?php foreach ($specs as $k => $val) if ($val): ?><tr><th><?= e($k) ?></th><td><?= e($val) ?></td></tr><?php endif; ?></table>

    <?php if ($dispo): ?>
    <div class="panel" id="simulateur">
      <h3 class="mb-3">Simulateur de financement</h3>
      <div class="row g-3">
        <div class="col-6"><label class="form-label" for="s-ap">Apport (<?= DEVISE ?>)</label><input class="form-control" id="s-ap" type="number" min="0" step="500" value="<?= round($v['prix'] * .2, -2) ?>"></div>
        <div class="col-6"><label class="form-label" for="s-du">Durée (mois)</label><select class="form-select" id="s-du"><?php foreach ([24,36,48,60,72,84] as $m): ?><option <?= $m === 60 ? 'selected' : '' ?>><?= $m ?></option><?php endforeach; ?></select></div>
        <div class="col-12"><label class="form-label" for="s-tx">Taux annuel (%)</label><input class="form-control" id="s-tx" type="number" min="0" max="25" step="0.1" value="5.5"></div>
      </div>
      <div class="d-flex justify-content-between align-items-end mt-4 pt-3 border-top">
        <span class="small text-muted">Mensualité estimée</span><span class="price" id="s-res">—</span>
      </div>
      <p class="small text-muted mt-2 mb-0">Simulation indicative, non contractuelle.</p>
    </div>
    <script>
    (()=>{const P=<?= (float)$v['prix'] ?>,$=id=>document.getElementById(id);
      const calc=()=>{const c=Math.max(0,P-(+$('s-ap').value||0)),n=+$('s-du').value,t=(+$('s-tx').value||0)/1200;
        const m=t?c*t/(1-Math.pow(1+t,-n)):c/n;$('s-res').textContent=new Intl.NumberFormat('fr-FR',{maximumFractionDigits:0}).format(m)+' <?= DEVISE ?> / mois';};
      ['s-ap','s-du','s-tx'].forEach(i=>$(i).addEventListener('input',calc));calc();})();
    </script>
    <?php endif; ?>
  </div>
</div></div></section>
<?php if ($similaires): ?>
<section class="block bg-paper"><div class="container-xl"><h2 class="mb-5">Dans la même marque</h2>
  <div class="row g-4"><?php foreach ($similaires as $x): ?><div class="col-md-4"><?= carte_voiture($x) ?></div><?php endforeach; ?></div></div></section>
<?php endif; ?>
<?php include __DIR__ . '/inc/footer.php'; ?>
