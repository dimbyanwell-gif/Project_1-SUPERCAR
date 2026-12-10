</main>
<footer class="site-footer">
  <div class="container-xl">
    <div class="row g-5">
      <div class="col-lg-4">
        <div class="brand mb-3">SUPER<span>CAR</span></div>
        <p class="text-muted-2">Concessionnaire de voitures neuves et reconditionnées, importées du monde entier depuis 2009.</p>
      </div>
      <div class="col-6 col-lg-2">
        <h6>Explorer</h6>
        <ul class="list-unstyled">
          <li><a href="<?= asset('voitures.php') ?>">Collection</a></li>
          <li><a href="<?= asset('essai.php') ?>">Demande d'essai</a></li>
          <li><a href="<?= asset('services.php') ?>">Services</a></li>
          <li><a href="<?= asset('comparer.php') ?>">Comparateur</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-3">
        <h6>Contact</h6>
        <ul class="list-unstyled text-muted-2">
          <li><?= e(SITE_ADRESSE) ?></li>
          <li><a href="tel:<?= e(preg_replace('/\s+/', '', SITE_TEL)) ?>"><?= e(SITE_TEL) ?></a></li>
          <li><a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a></li>
        </ul>
      </div>
      <div class="col-lg-3">
        <h6>Lettre d'information</h6>
        <form class="newsletter" method="post" action="<?= asset('newsletter.php') ?>">
          <?= csrf_field() ?>
          <input type="email" name="email" placeholder="Votre e-mail" required aria-label="E-mail">
          <button type="submit">S'abonner</button>
        </form>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> SuperCar. Tous droits réservés.</span>
      <a href="<?= asset('admin/login.php') ?>">Accès équipe</a>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>window.SC_BASE = <?= json_encode($base) ?>;</script>
<script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
