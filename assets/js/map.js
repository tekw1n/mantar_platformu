(function () {
  'use strict';
  var el = document.getElementById('map');
  var status = document.getElementById('map-status');
  var form = document.getElementById('map-filters');
  var api = el.dataset.api;
  var edibility = JSON.parse(el.dataset.edibility);

  // Eskişehir
  var map = L.map(el).setView([39.7767, 30.5206], 7);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
  }).addTo(map);
  var cluster = L.markerClusterGroup();
  map.addLayer(cluster);

  function text(tag, cls, value) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    n.textContent = value;
    return n;
  }

  // Popup is built with DOM + textContent: API strings are never parsed as HTML.
  function popup(p) {
    var box = document.createElement('div');
    box.className = 'popup';
    if (p.photo_url) {
      var img = document.createElement('img');
      img.className = 'popup__img';
      img.src = p.photo_url;
      img.alt = 'Şapka üstü fotoğrafı';
      img.loading = 'lazy';
      box.appendChild(img);
    }
    var name = text('strong', 'popup__name', p.scientific_name || 'Tür belirtilmemiş');
    box.appendChild(name);
    if (p.common_name_tr) box.appendChild(text('div', '', p.common_name_tr));

    var verified = p.status === 'verified';
    box.appendChild(text('span', 'badge ' + (verified ? 'badge--verified' : 'badge--unverified'),
      verified ? 'Uzman onaylı' : 'Doğrulanmamış'));
    if (!verified) box.appendChild(text('div', 'popup__warn', 'Tür tayini uzman onayından geçmedi; yenilebilirlik için kullanmayın.'));
    if (p.edibility) {
      box.appendChild(text('div', '', 'Yenilebilirlik: ' + (edibility[p.edibility] || p.edibility)));
      if (p.edibility === 'edible') box.appendChild(text('div', 'popup__warn', 'Ölümcül benzer türler için tür sayfasına bakın.'));
    }
    if (p.locality_name) box.appendChild(text('div', '', p.locality_name));
    box.appendChild(text('div', 'popup__id', 'occurrenceID: ' + p.occurrence_id));
    if (p.taxon_url) {
      var a = text('a', '', 'Tür sayfası');
      a.href = p.taxon_url;
      box.appendChild(a);
    }
    return box;
  }

  function pin(status) {
    var verified = status === 'verified';
    return L.divIcon({
      className: '',
      html: '<span class="pin pin--' + status + '" aria-hidden="true">' + (verified ? '✓' : '?') + '</span>',
      iconSize: [28, 28],
      iconAnchor: [14, 14],
      popupAnchor: [0, -14]
    });
  }

  function load() {
    var qs = new URLSearchParams(new FormData(form));
    // Drop empty filters.
    Array.from(qs.keys()).forEach(function (k) { if (qs.get(k) === '') qs.delete(k); });
    status.textContent = 'Yükleniyor…';
    fetch(api + '?' + qs.toString(), { headers: { Accept: 'application/geo+json' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (fc) {
        cluster.clearLayers();
        fc.features.forEach(function (f) {
          // GeoJSON is [lon, lat]; Leaflet wants (lat, lon).
          var c = f.geometry.coordinates;
          cluster.addLayer(L.marker([c[1], c[0]], { icon: pin(f.properties.status), alt: f.properties.scientific_name || 'Gözlem' })
            .bindPopup(function () { return popup(f.properties); }));
        });
        status.textContent = fc.features.length + ' gözlem gösteriliyor.';
        if (fc.features.length) map.fitBounds(cluster.getBounds(), { maxZoom: 12, padding: [30, 30] });
      })
      .catch(function () { status.textContent = 'Gözlemler yüklenemedi.'; });
  }

  form.addEventListener('change', load);
  form.addEventListener('submit', function (e) { e.preventDefault(); });
  load();
})();
