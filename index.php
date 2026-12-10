<?php
require __DIR__ . '/config.php'; require __DIR__ . '/inc/carte.php';
$titre = null; $actif = 'accueil';
$vedettes = db()->query(SQL_VOITURE . " WHERE v.en_vedette = 1 AND v.statut <> 'Vendue' ORDER BY v.prix DESC LIMIT 6")->fetchAll();
$marques  = db()->query("SELECT nom FROM marque ORDER BY nom")->fetchAll(PDO::FETCH_COLUMN);
$nb = (int)db()->query("SELECT COUNT(*) FROM voiture WHERE statut <> 'Vendue'")->fetchColumn();
$nbm = count($marques);
/* Contenu éditable de l'accueil (table contenu_accueil) : repli sur les textes par défaut si absent */
try { $ca = db()->query('SELECT * FROM contenu_accueil WHERE id = 1')->fetch() ?: []; } catch (PDOException $e) { $ca = []; }
function cms_img(?string $f, string $defaut): string {
    if (!$f) return $defaut;
    if (preg_match('#^https?://#i', $f)) return $f;
    $chemin = str_contains($f, '/') ? $f : 'uploads/' . $f;
    return is_file(__DIR__ . '/' . $chemin) ? $chemin : $defaut;     // fichier absent -> image par défaut
}
function cms_titre(string $t): string {                               // seul <span> est autorisé (mise en valeur en or)
    return preg_replace('#<span[^>]*>#i', '<span>', strip_tags($t, '<span>'));
}
$heroImg = cms_img($ca['image_hero'] ?? null, 'assets/img/hero.jpg');
$showImg = cms_img($ca['image_showroom'] ?? null, 'assets/img/showroom.jpg');
include __DIR__ . '/inc/header.php';
?>
<section class="hero" style="background-image:linear-gradient(180deg,rgba(17,19,24,.55) 0%,rgba(17,19,24,.25) 40%,rgba(17,19,24,.9) 100%),url('<?= e($heroImg) ?>')">
  <div class="container-xl"><div class="inner">
    <span class="eyebrow" style="color:var(--gold-2)">Depuis 2009</span>
    <h1><?= !empty($ca['titre_principal']) ? cms_titre($ca['titre_principal']) : 'L\'automobile d\'exception, sélectionnée pour vous.' ?></h1>
    <div class="rule"></div>
    <p class="lead mb-4">Voitures neuves et reconditionnées importées du monde entier. Essayez-la au siège, nous vous la livrons à domicile.</p>
    <div class="d-flex flex-wrap gap-3">
      <a href="voitures.php" class="btn btn-gold">Découvrir la collection</a>
      <a href="essai.php" class="btn btn-line-light">Réserver un essai</a>
    </div>
  </div></div>
</section>

<div class="container-xl">
  <form class="finder row g-3 align-items-end" action="voitures.php" method="get">
    <div class="col-md-4"><label class="form-label" for="f-m">Marque</label>
      <select class="form-select" id="f-m" name="marque"><option value="">Toutes les marques</option>
        <?php foreach ($marques as $m): ?><option><?= e($m) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label" for="f-c">Carburant</label>
      <select class="form-select" id="f-c" name="carburant"><option value="">Tous</option>
        <?php foreach (['Essence','Diesel','Hybride','Électrique'] as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label" for="f-p">Budget maximum</label>
      <select class="form-select" id="f-p" name="prix_max"><option value="">Sans limite</option>
        <?php foreach ([30000,50000,100000,200000] as $p): ?><option value="<?= $p ?>"><?= money($p) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><button class="btn btn-dark-s w-100" type="submit">Rechercher</button></div>
  </form>
</div>

<section class="block">
  <div class="container-xl">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-5">
      <div><span class="eyebrow">Sélection</span><h2 class="mb-0">Les pièces maîtresses</h2></div>
      <a href="voitures.php" class="btn btn-line btn-sm">Voir toute la collection</a>
    </div>
    <div class="row g-4">
      <?php foreach ($vedettes as $v): ?><div class="col-md-6 col-xl-4"><?= carte_voiture($v) ?></div><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="block bg-ink">
  <div class="container-xl">
    <div class="row g-5 align-items-center">
      <div class="col-lg-5">
        <span class="eyebrow">La maison</span>
        <h2><?= e($ca['section_titre'] ?? 'Un savoir-faire de plus de quinze ans.') ?></h2>
        <div class="rule"></div>
        <p><?= nl2br(e($ca['section_description'] ?? 'Spécialiste de la vente de voitures neuves et reconditionnées, SuperCar sélectionne des véhicules dans le monde entier : Japon, Singapour, Afrique du Sud, États-Unis, Chine, Allemagne, France.')) ?></p>
        <?php if (!empty($ca['section_mission'])): ?><p class="text-muted-2"><?= nl2br(e($ca['section_mission'])) ?></p><?php endif; ?>
        <div class="row mt-5 g-4">
          <div class="col-4"><div class="stat-n">2009</div><div class="stat-l">Fondation</div></div>
          <div class="col-4"><div class="stat-n"><?= $nb ?></div><div class="stat-l">Véhicules</div></div>
          <div class="col-4"><div class="stat-n">4</div><div class="stat-l">Entrepôts</div></div>
        </div>
      </div>
      <div class="col-lg-6 offset-lg-1"><img class="img-fluid" src="<?= e($showImg) ?>" alt="Showroom SuperCar" loading="lazy" style="max-height:560px;width:100%;object-fit:cover"></div>
    </div>
  </div>
</section>

<section class="block">
  <div class="container-xl">
    <div class="text-center mb-5"><span class="eyebrow">Votre parcours</span><h2>Trois étapes, sans détour</h2></div>
    <div class="row g-4 text-center">
      <?php foreach ([['01','Choisir','Parcourez la collection, comparez les modèles et filtrez selon vos critères.'],
                      ['02','Essayer','Réservez un créneau en ligne : la voiture d\'essai vous attend au siège social.'],
                      ['03','Être livré','Satisfait ? Un véhicule identique vous est livré à domicile depuis nos entrepôts.']] as [$n,$t,$d]): ?>
        <div class="col-md-4"><div class="step-no"><?= $n ?></div><h3 class="mt-2"><?= $t ?></h3><p class="text-muted mx-auto" style="max-width:300px"><?= $d ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="block bg-paper">
  <div class="container-xl"><div class="row g-5">
    <div class="col-lg-4"><span class="eyebrow">Questions fréquentes</span><h2>Bon à savoir</h2></div>
    <div class="col-lg-8">
      <div class="accordion accordion-flush" id="faq">
        <?php foreach ([
          ['Comment se déroule un essai ?','Choisissez un véhicule et un créneau depuis la page « Demande d\'essai ». Notre équipe confirme votre rendez-vous, puis vous essayez le modèle au siège social.'],
          ['Où sont stockés les véhicules ?','Nos véhicules sont répartis sur quatre entrepôts. Après l\'essai, nous vous livrons un véhicule identique depuis l\'un d\'eux.'],
          ['Proposez-vous des véhicules reconditionnés ?','Oui, la collection mêle voitures neuves et reconditionnées. L\'état de chaque véhicule est indiqué sur sa fiche.'],
          ['Puis-je comparer plusieurs modèles ?','Oui : ajoutez jusqu\'à trois véhicules au comparateur depuis la collection pour afficher leurs caractéristiques côte à côte.']] as $i => [$q, $a]): ?>
        <div class="accordion-item"><h3 class="accordion-header"><button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#q<?= $i ?>"><?= e($q) ?></button></h3>
          <div id="q<?= $i ?>" class="accordion-collapse collapse" data-bs-parent="#faq"><div class="accordion-body text-muted"><?= e($a) ?></div></div></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div></div>
</section>
<?php include __DIR__ . '/inc/footer.php'; ?>
