<?php
function carte_voiture(array $v): string {
    $tag = $v['statut'] === 'Vendue' ? '<span class="tag sold">Vendue</span>'
         : ($v['statut'] === 'Réservée' ? '<span class="tag res">Réservée</span>' : '<span class="tag">' . e($v['etat']) . '</span>');
    $km = $v['kilometrage'] > 0 ? number_format($v['kilometrage'], 0, ',', ' ') . ' km' : 'Neuf';
    return '<article class="car-card"><a class="ph" href="' . asset('voiture.php?id=' . $v['id_voiture']) . '">'
      . '<img loading="lazy" src="' . e(img_voiture($v['image'])) . '" alt="' . e($v['marque'] . ' ' . $v['modele']) . '">' . $tag . '</a>'
      . '<div class="body"><span class="marque">' . e($v['marque']) . '</span>'
      . '<h3><a href="' . asset('voiture.php?id=' . $v['id_voiture']) . '" class="text-reset">' . e($v['modele']) . '</a></h3>'
      . '<div class="specs-inline"><span>' . icon('calendar', 15) . e($v['annee']) . '</span><span>' . icon('gauge', 15) . $km . '</span><span>' . icon('fuel', 15) . e($v['carburant']) . '</span></div>'
      . '<div class="foot"><span class="price">' . money($v['prix']) . '</span><span class="d-flex gap-2">'
      . '<button class="cmp-btn" data-id="' . $v['id_voiture'] . '" aria-label="Comparer" title="Comparer">' . icon('compare', 17) . '</button>'
      . '<button class="fav-btn" data-id="' . $v['id_voiture'] . '" aria-label="Favori" title="Favori">' . icon('heart', 17) . '</button></span></div>'
      . '</div></article>';
}
const SQL_VOITURE = 'SELECT v.*, m.nom AS marque FROM voiture v JOIN marque m ON m.id_marque = v.id_marque';
