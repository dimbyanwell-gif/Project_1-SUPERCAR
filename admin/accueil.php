<?php
$titre = 'Page d\'accueil'; $page = 'accueil';
require __DIR__ . '/_header.php'; admin_guard('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $t = preg_replace('#<span[^>]*>#i', '<span>', strip_tags(trim($_POST['titre_principal']), '<span>'));   // seul <span> est conservé
        $cur = db()->query('SELECT image_hero, image_showroom FROM contenu_accueil WHERE id = 1')->fetch() ?: ['image_hero' => null, 'image_showroom' => null];
        $hero = upload_image($_FILES['image_hero'] ?? []) ?? $cur['image_hero'];
        $show = upload_image($_FILES['image_showroom'] ?? []) ?? $cur['image_showroom'];
        db()->prepare('INSERT INTO contenu_accueil (id, titre_principal, image_hero, section_titre, section_description, section_mission, image_showroom)
            VALUES (1,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE titre_principal=VALUES(titre_principal), image_hero=VALUES(image_hero), section_titre=VALUES(section_titre),
            section_description=VALUES(section_description), section_mission=VALUES(section_mission), image_showroom=VALUES(image_showroom)')
          ->execute([$t, $hero, trim($_POST['section_titre']), trim($_POST['section_description']), trim($_POST['section_mission']), $show]);
        flash('success', 'Page d\'accueil mise à jour.');
    } catch (RuntimeException $e) { flash('danger', $e->getMessage()); }
    catch (PDOException $e) { flash('danger', 'Erreur d\'enregistrement (table contenu_accueil présente ?).'); }
    redirect('accueil.php');
}
$c = db()->query('SELECT * FROM contenu_accueil WHERE id = 1')->fetch() ?: ['titre_principal' => '', 'section_titre' => '', 'section_description' => '', 'section_mission' => '', 'image_hero' => '', 'image_showroom' => ''];
?>
<form method="post" enctype="multipart/form-data" class="card-a" style="max-width:860px"><?= csrf_field() ?>
  <h2>Bandeau principal</h2>
  <div class="mb-3"><label class="form-label">Titre (la balise &lt;span&gt;…&lt;/span&gt; met un passage en valeur)</label><input class="form-control" name="titre_principal" value="<?= e($c['titre_principal']) ?>" maxlength="250"></div>
  <div class="mb-4"><label class="form-label">Image du bandeau</label><input class="form-control" type="file" name="image_hero" accept="image/jpeg,image/png,image/webp"></div>
  <h2>Section « À propos »</h2>
  <div class="mb-3"><label class="form-label">Titre</label><input class="form-control" name="section_titre" value="<?= e($c['section_titre']) ?>" maxlength="250"></div>
  <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="section_description" rows="4"><?= e($c['section_description']) ?></textarea></div>
  <div class="mb-3"><label class="form-label">Mission</label><textarea class="form-control" name="section_mission" rows="3"><?= e($c['section_mission']) ?></textarea></div>
  <div class="mb-4"><label class="form-label">Image du showroom</label><input class="form-control" type="file" name="image_showroom" accept="image/jpeg,image/png,image/webp"></div>
  <button class="btn btn-gold">Enregistrer</button> <a class="btn btn-line" href="../index.php" target="_blank" rel="noopener">Voir le site</a>
</form>
<?php require __DIR__ . '/_footer.php'; ?>
