(() => {
  const B = window.SC_BASE || '';
  /* En-tête : devient opaque au défilement (sur les pages à hero) */
  const h = document.getElementById('siteHeader');
  if (!document.querySelector('.hero')) h.classList.add('always');
  const onScroll = () => h.classList.toggle('solid', scrollY > 40);
  addEventListener('scroll', onScroll, {passive:true}); onScroll();

  /* Recherche rapide (Ajax) — pensée pour le vendeur en rendez-vous, sur smartphone */
  const qs = document.getElementById('quickSearch'), inp = document.getElementById('qsInput'), res = document.getElementById('qsResults');
  document.getElementById('searchToggle').addEventListener('click', () => { qs.hidden = !qs.hidden; if (!qs.hidden) inp.focus(); });
  let t;
  inp.addEventListener('input', () => {
    clearTimeout(t);
    const q = inp.value.trim();
    if (q.length < 2) { res.innerHTML = ''; return; }
    t = setTimeout(async () => {
      try {
        const r = await fetch(B + 'api/recherche.php?q=' + encodeURIComponent(q));
        const d = await r.json();
        res.innerHTML = d.length ? d.map(v => `<a href="${B}voiture.php?id=${v.id}"><img src="${/^https?:/i.test(v.image) ? v.image : B + v.image}" alt=""><span><strong>${v.marque} ${v.modele}</strong><br><small>${v.annee || ''} · ${v.carburant} · ${v.prix}</small></span></a>`).join('')
                                 : '<div class="p-3 text-muted">Aucun résultat.</div>';
      } catch (e) { res.innerHTML = ''; }
    }, 250);
  });

  /* Favoris & comparateur (stockés dans le navigateur) */
  const get = k => { try { return JSON.parse(localStorage.getItem(k)) || []; } catch { return []; } };
  const set = (k, v) => localStorage.setItem(k, JSON.stringify(v));
  const cnt = document.getElementById('cmpCount');
  const refresh = () => {
    const f = get('sc_fav'), c = get('sc_cmp');
    document.querySelectorAll('.fav-btn').forEach(b => b.classList.toggle('on', f.includes(+b.dataset.id)));
    document.querySelectorAll('.cmp-btn').forEach(b => b.classList.toggle('on', c.includes(+b.dataset.id)));
    cnt.hidden = !c.length; cnt.textContent = c.length;
  };
  document.addEventListener('click', e => {
    const b = e.target.closest('.fav-btn,.cmp-btn'); if (!b) return;
    e.preventDefault();
    const key = b.classList.contains('fav-btn') ? 'sc_fav' : 'sc_cmp', id = +b.dataset.id;
    let a = get(key);
    if (a.includes(id)) a = a.filter(x => x !== id);
    else { if (key === 'sc_cmp' && a.length >= 3) { alert('Vous pouvez comparer 3 véhicules au maximum.'); return; } a.push(id); }
    set(key, a); refresh();
  });
  refresh();
  const lnk = document.querySelector('a[href$="comparer.php"]');
  lnk && lnk.addEventListener('click', e => { const c = get('sc_cmp'); if (c.length) { e.preventDefault(); location.href = lnk.getAttribute('href') + '?ids=' + c.join(','); } });
})();
