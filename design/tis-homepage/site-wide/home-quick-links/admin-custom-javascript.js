/* T.I.S. home page: the only script on the page. 1) greeting with today's Gregorian and Hijri date (Riyadh time);
   2) Pause / Play button for the silent showreel (videos that play for more than 5 seconds need a way to stop them). */
(function () {
  var run = function () {
    setTimeout(function () {
(function () {
  var d = document, reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var g = d.querySelector('.tis-greet-line');
  if (g) {
    g.innerHTML = '<b></b><span></span><span></span>';
    var G = g.children;
    var tick = function () {
      var n = new Date(), h;
      try { h = +new Intl.DateTimeFormat('en-GB', { hour: 'numeric', hour12: false, timeZone: 'Asia/Riyadh' }).format(n); } catch (e) { h = n.getHours(); }
      G[0].textContent = h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening';
      G[1].textContent = n.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Riyadh' });
      try { G[2].textContent = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Riyadh' }).format(n); } catch (e) {}
    };
    tick(); setInterval(tick, 60000);
  }
  var start = function () {
    if (d.querySelector('.tis-vbtn')) return;
    var v = d.querySelector('.tis-reel video'), place = d.querySelector('.tis-hero-text');
    if (!v || !place) return;
    v.muted = true; v.volume = 0;
    var b = d.createElement('button');
    b.type = 'button'; b.className = 'tis-vbtn'; b.innerHTML = '<i aria-hidden="true"></i><span></span>';
    place.appendChild(b);
    var set = function () { var on = !v.paused; b.classList.toggle('tis-off', !on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); b.lastChild.textContent = on ? 'Pause video' : 'Play video'; };
    var play = function () { v.muted = true; var p = v.play(); if (p && p.catch) p.catch(function () {}); };
    v.addEventListener('play', set); v.addEventListener('pause', set);
    v.addEventListener('volumechange', function () { if (!v.muted) v.muted = true; });
    b.addEventListener('click', function () { if (v.paused) play(); else v.pause(); });
    if (reduce) v.pause(); else play();
    set();
  };
  if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', start); else start();
})();
    }, 0);
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
})();
