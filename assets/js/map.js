(function () {
  'use strict';
  var el = document.getElementById('map');
  var status = document.getElementById('map-status');
  var form = document.getElementById('map-filters');
  var api = el.dataset.api;
  var edibility = JSON.parse(el.dataset.edibility);
  var side = document.getElementById('map-side');
  var search = document.getElementById('f-search');
  var taxonSelect = document.getElementById('f-taxon');
  var features = [];
  var lastTaxon = null;
  var request = 0;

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

  function latLng(f) {
    // GeoJSON is [lon, lat]; Leaflet wants (lat, lon).
    var c = f.geometry.coordinates;
    return [c[1], c[0]];
  }

  function groupBy(list, key) {
    var groups = new Map();
    list.forEach(function (f) {
      var k = key(f.properties);
      if (!groups.has(k)) groups.set(k, []);
      groups.get(k).push(f);
    });
    return Array.from(groups).sort(function (a, b) { return b[1].length - a[1].length || a[0].localeCompare(b[0], 'tr'); });
  }

  function row(name, items, onClick) {
    var li = document.createElement('li');
    var box = li.appendChild(document.createElement(onClick ? 'button' : 'div'));
    box.className = 'map-side__row';
    if (onClick) {
      box.type = 'button';
      box.addEventListener('click', onClick);
    }
    var verified = items.filter(function (f) { return f.properties.status === 'verified'; }).length;
    box.appendChild(text('span', 'map-side__name', name));
    box.appendChild(text('span', 'map-side__count', items.length + ' gözlem · ' + verified + ' onaylı'));
    return li;
  }

  function showTaxon(id) {
    taxonSelect.value = id;
    return load();
  }

  // No species filter: what is inside the visible area. Species filter: where that species was seen.
  function renderSide() {
    var species = taxonSelect.value !== '';
    var list = document.createElement('ul');
    list.className = 'map-side__list';
    side.textContent = '';
    side.appendChild(text('h2', 'map-side__title', species ? 'Bu türün görüldüğü yerler' : 'Bu alandaki türler'));

    if (species) {
      var all = text('button', 'btn btn--ghost btn--sm', 'Tüm türler');
      all.type = 'button';
      all.addEventListener('click', function () { showTaxon(''); });
      side.appendChild(all);
      // shortcut: groups by free-text locality_name, not province; store the province on save if that gets noisy.
      groupBy(features, function (p) { return p.locality_name || 'Yer adı girilmemiş'; }).slice(0, 10).forEach(function (g) {
        list.appendChild(row(g[0], g[1], function () { map.fitBounds(L.latLngBounds(g[1].map(latLng)), { maxZoom: 13 }); }));
      });
    } else {
      var bounds = map.getBounds();
      var visible = features.filter(function (f) { return bounds.contains(latLng(f)); });
      groupBy(visible, function (p) { return p.scientific_name || 'Tür belirtilmemiş'; }).forEach(function (g) {
        var known = g[1].find(function (f) { return f.properties.taxon_id; });
        list.appendChild(row(g[0], g[1], known && function () { showTaxon(known.properties.taxon_id); }));
      });
    }

    if (!list.children.length) side.appendChild(text('p', 'map-side__note', 'Bu alanda gözlem yok.'));
    // Filters do not refit the map, so offer a way to matches that are off screen.
    if (!species && !list.children.length && features.length) {
      side.appendChild(text('p', 'map-side__note', features.length + ' gözlem görünür alanın dışında.'));
      var fit = text('button', 'btn btn--ghost btn--sm', 'Hepsini göster');
      fit.type = 'button';
      fit.addEventListener('click', function () { map.fitBounds(cluster.getBounds(), { maxZoom: 12, padding: [30, 30] }); });
      side.appendChild(fit);
    }
    side.appendChild(list);
    side.appendChild(text('p', 'map-side__note', 'Sayılara doğrulanmamış tayinler de dahildir.'));
  }

  function load() {
    var qs = new URLSearchParams(new FormData(form));
    // Drop empty filters.
    Array.from(qs.keys()).forEach(function (k) { if (qs.get(k) === '') qs.delete(k); });
    status.textContent = 'Yükleniyor…';
    var current = ++request;
    var taxon = taxonSelect.value;
    return fetch(api + '?' + qs.toString(), { headers: { Accept: 'application/geo+json' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (fc) {
        if (current !== request) return; // a newer filter change won
        features = fc.features;
        cluster.clearLayers();
        features.forEach(function (f) {
          cluster.addLayer(L.marker(latLng(f), { icon: pin(f.properties.status), alt: f.properties.scientific_name || 'Gözlem' })
            .bindPopup(function () { return popup(f.properties); }));
        });
        status.textContent = features.length + ' gözlem gösteriliyor.';
        // Refit only when the species changes, so month/status filters keep the searched area.
        if (features.length && taxon !== lastTaxon) map.fitBounds(cluster.getBounds(), { maxZoom: 12, padding: [30, 30] });
        lastTaxon = taxon;
        renderSide();
      })
      .catch(function () { if (current === request) status.textContent = 'Gözlemler yüklenemedi.'; });
  }

  // Dotless ı is folded to i so scientific names with a capital I still match.
  // Spaces are dropped: "kuzu göbeği" and "Kuzugöbeği" are the same name.
  function fold(s) { return s.toLocaleLowerCase('tr').replace(/ı/g, 'i').replace(/\s+/g, ''); }

  function findTaxa(query) {
    var options = Array.from(document.querySelectorAll('#map-taxa option'));
    var names = function (o) { return [fold(o.value), fold(o.dataset.common)]; };
    var exact = options.filter(function (o) { return names(o).indexOf(query) !== -1; });
    return exact.length ? exact : options.filter(function (o) {
      return names(o).some(function (n) { return n.indexOf(query) === 0; });
    });
  }

  // Called on submit only: Nominatim's usage policy forbids search-as-you-type.
  function findPlace(query) {
    var button = form.querySelector('[type="submit"]');
    var qs = new URLSearchParams({ format: 'jsonv2', limit: '5', countrycodes: 'tr', 'accept-language': 'tr', q: query });
    button.disabled = true;
    status.textContent = 'Aranıyor…';
    fetch('https://nominatim.openstreetmap.org/search?' + qs.toString())
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (places) {
        if (!places.length) {
          status.textContent = 'Yer veya tür bulunamadı.';
          return;
        }
        // A city name should cover the whole province (the forests), not only the town centre.
        var place = places.find(function (p) { return p.addresstype === 'province'; }) || places[0];
        var b = place.boundingbox.map(Number); // [south, north, west, east]
        map.fitBounds([[b[0], b[2]], [b[1], b[3]]]);
        var found = function () { status.textContent = place.display_name; };
        if (taxonSelect.value === '') return found();
        // A place search looks at every species there.
        lastTaxon = ''; // keep load() from refitting over the found place
        return showTaxon('').then(found);
      })
      .catch(function () { status.textContent = 'Yer araması şu an yapılamadı.'; })
      .finally(function () { button.disabled = false; });
  }

  form.addEventListener('change', function (e) { if (e.target !== search) load(); });
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var query = search.value.trim();
    if (!query) return;
    var found = findTaxa(fold(query));
    if (found.length === 1) showTaxon(found[0].dataset.id);
    else if (found.length) status.textContent = 'Birden fazla tür eşleşti: ' + found.map(function (o) { return o.value; }).join(', ');
    else findPlace(query);
  });
  document.getElementById('map-locate').addEventListener('click', function () {
    map.locate({ setView: true, maxZoom: 12 }); // position stays in the browser
  });
  map.on('locationfound', function () { status.textContent = features.length + ' gözlem gösteriliyor.'; });
  map.on('locationerror', function () { status.textContent = 'Konum alınamadı.'; });
  map.on('moveend', function () { if (taxonSelect.value === '') renderSide(); });
  load();
})();
