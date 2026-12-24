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
  var month = document.getElementById('f-month');
  var season = form.elements.namedItem('season');
  var list = document.getElementById('map-suggest');
  var taxa = JSON.parse(el.dataset.taxa);
  var features = [];
  var lastTaxon = ''; // the map opens on the whole country; a species in the address refits it
  var request = 0;

  var map = L.map(el).fitBounds([[36.2, 27], [41.8, 43.5]]); // Türkiye; a little inside the border, or a desktop opens one zoom step too far out
  var layers = {
    osm: L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }),
    topo: L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      maxNativeZoom: 17,
      attribution: 'Harita verisi &copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>, SRTM | &copy; <a href="https://opentopomap.org">OpenTopoMap</a> (CC-BY-SA)'
    })
  };
  var layer = 'osm';
  layers.osm.addTo(map);
  L.control.layers({ Standart: layers.osm, Topografik: layers.topo }).addTo(map);
  map.on('baselayerchange', function (e) {
    layer = e.layer === layers.topo ? 'topo' : 'osm';
    writeUrl();
  });
  // One neutral look for every count: the plugin's own small clusters are green, and green here means expert-verified.
  var cluster = L.markerClusterGroup({
    iconCreateFunction: function (c) {
      return L.divIcon({ className: '', html: '<span class="map-cluster">' + c.getChildCount() + '</span>', iconSize: [40, 40] });
    }
  });
  map.addLayer(cluster);
  // Province markers stand on the province centre, so they must not merge into a count next to real positions.
  var provinces = L.layerGroup().addTo(map);

  function text(tag, cls, value) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    n.textContent = value;
    return n;
  }

  var STATUS = {
    verified: { mark: '✓', label: 'Uzman onaylı' },
    unverified: { mark: '?', label: 'Doğrulanmamış' },
    gbif: { mark: 'G', label: 'GBIF kaydı' },
    province: { mark: 'İl', label: 'İl düzeyinde kayıt' }
  };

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
    box.appendChild(text('span', 'badge ' + (verified ? 'badge--verified' : 'badge--unverified'), STATUS[p.status].label));
    if (p.status === 'gbif') box.appendChild(text('div', '', 'Platform uzmanı onaylamadı.'));
    if (p.status === 'province') box.appendChild(text('div', '', 'İşaret il merkezindedir, bulunduğu yer değildir.'));
    if (p.species_unconfirmed) box.appendChild(text('div', '', 'Tür doğrulanmadı: kaynak bilimsel ad vermiyor.'));
    if (!verified) box.appendChild(text('div', 'popup__warn', 'Tür tayini uzman onayından geçmedi; yenilebilirlik için kullanmayın.'));
    if (p.edibility) {
      box.appendChild(text('div', '', 'Yenilebilirlik: ' + (edibility[p.edibility] || p.edibility)));
      if (p.edibility === 'edible') box.appendChild(text('div', 'popup__warn', 'Ölümcül benzer türler için tür sayfasına bakın.'));
    }
    if (p.locality_name) box.appendChild(text('div', '', p.locality_name));
    if (p.status === 'gbif') {
      box.appendChild(text('div', '', p.event_date.split('-').reverse().join('.') + ' · Gözlemci: ' + p.recorded_by));
      box.appendChild(text('div', 'popup__id', (p.uncertainty_m === null ? 'Konum belirsizliği bilinmiyor' : 'Konum belirsizliği ±' + p.uncertainty_m + ' m') + ' · ' + p.license));
    }
    if (p.seasons) box.appendChild(text('div', '', 'Mevsim: ' + p.seasons));
    if (p.source_name) box.appendChild(text('div', '', 'Kaynak: ' + p.source_name));
    if (p.source_url) {
      var source = text('a', '', p.status === 'gbif' ? 'GBIF kaydını aç' : 'Kaynağı aç');
      source.href = p.source_url;
      box.appendChild(source);
    }
    if (p.occurrence_id) box.appendChild(text('div', 'popup__id', 'occurrenceID: ' + p.occurrence_id));
    if (p.taxon_url) {
      var a = text('a', '', 'Tür sayfası');
      a.href = p.taxon_url;
      box.appendChild(a);
    }
    return box;
  }

  function pin(status) {
    return L.divIcon({
      className: '',
      html: '<span class="pin pin--' + status + '" aria-hidden="true">' + STATUS[status].mark + '</span>',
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
    var species = taxonSelect.value !== ''; // then the row is a place, not a species
    var li = document.createElement('li');
    var box = li.appendChild(document.createElement(onClick ? 'button' : 'div'));
    box.className = 'map-side__row';
    if (onClick) {
      box.type = 'button';
      box.addEventListener('click', onClick);
    }
    var verified = items.filter(function (f) { return f.properties.status === 'verified'; }).length;
    box.appendChild(text('span', 'map-side__name', name));
    box.appendChild(text('span', 'map-side__count', items.length + ' kayıt · ' + verified + ' onaylı'));
    if (items.some(function (f) { return f.properties.species_unconfirmed; })) box.appendChild(text('span', 'map-side__note', (species ? items[0].properties.scientific_name + ', t' : 'T') + 'ür doğrulanmadı'));
    return li;
  }

  function showTaxon(id) {
    taxonSelect.value = id;
    return load();
  }

  function fitAll(list, maxZoom) {
    map.fitBounds(L.latLngBounds(list.map(latLng)), { maxZoom: maxZoom, padding: [30, 30] });
  }

  // No species filter: what is inside the visible area. Species filter: where that species is recorded.
  function renderSide() {
    var species = taxonSelect.value !== '';
    var list = document.createElement('ul');
    list.className = 'map-side__list';
    side.textContent = '';
    side.appendChild(text('h2', 'map-side__title', species ? 'Bu türün kayıtlı olduğu yerler' : 'Bu alandaki türler'));

    if (species) {
      var all = text('button', 'btn btn--ghost btn--sm', 'Tüm türler');
      all.type = 'button';
      all.addEventListener('click', function () { showTaxon(''); });
      side.appendChild(all);
      // shortcut: groups by free-text locality_name, not province; store the province on save if that gets noisy.
      groupBy(features, function (p) { return p.locality_name || 'Yer adı girilmemiş'; }).forEach(function (g) {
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

    if (!list.children.length) side.appendChild(text('p', 'map-side__note', species ? 'Bu tür için kayıt yok.' : 'Bu alanda kayıt yok.'));
    // Filters do not refit the map, so offer a way to matches that are off screen.
    if (!species && !list.children.length && features.length) {
      side.appendChild(text('p', 'map-side__note', features.length + ' kayıt görünür alanın dışında.'));
      var fit = text('button', 'btn btn--ghost btn--sm', 'Hepsini göster');
      fit.type = 'button';
      fit.addEventListener('click', function () { fitAll(features, 12); });
      side.appendChild(fit);
    }
    side.appendChild(list);
    side.appendChild(text('p', 'map-side__note', 'Sayılara doğrulanmamış tayinler, GBIF ve il kayıtları da dahildir.'));
  }

  function filterQuery() {
    var qs = new URLSearchParams(new FormData(form));
    // Drop empty filters.
    Array.from(qs.keys()).forEach(function (k) { if (qs.get(k) === '') qs.delete(k); });
    return qs;
  }

  // Filters go in the query string, the view in the hash (#zoom/lat/lng/layer).
  function writeUrl() {
    var c = map.getCenter();
    var qs = filterQuery().toString();
    history.replaceState(null, '', location.pathname + (qs ? '?' + qs : '') +
      '#' + map.getZoom() + '/' + c.lat.toFixed(4) + '/' + c.lng.toFixed(4) + '/' + layer);
  }

  // The URL is user input: only known option values and in-range numbers are applied.
  function readUrl() {
    new URLSearchParams(location.search).forEach(function (value, key) {
      var field = form.elements.namedItem(key);
      if (field && field.options && Array.from(field.options).some(function (o) { return o.value === value; })) field.value = value;
    });
    if (season.value) month.value = '';
    var part = location.hash.slice(1).split('/');
    var z = Number(part[0]), lat = Number(part[1]), lng = Number(part[2]);
    if (part.length !== 4 || !(z >= 1 && z <= 19 && Math.abs(lat) <= 90 && Math.abs(lng) <= 180)) return;
    if (part[3] === 'topo') {
      map.removeLayer(layers.osm);
      layers.topo.addTo(map);
      layer = 'topo';
    }
    map.setView([lat, lng], z, { animate: false });
    lastTaxon = taxonSelect.value; // the shared view wins over the first refit
  }

  function load() {
    var qs = filterQuery();
    writeUrl();
    status.textContent = 'Yükleniyor…';
    var current = ++request;
    var taxon = taxonSelect.value;
    return fetch(api + '?' + qs.toString(), { headers: { Accept: 'application/geo+json' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (fc) {
        if (current !== request) return; // a newer filter change won
        features = fc.features;
        cluster.clearLayers();
        provinces.clearLayers();
        features.forEach(function (f) {
          var province = f.properties.status === 'province';
          // On a phone the pins crowd together; province pins go under the counts.
          (province ? provinces : cluster).addLayer(L.marker(latLng(f), { icon: pin(f.properties.status), zIndexOffset: province ? -1000 : 0, title: (f.properties.scientific_name || 'Tür belirtilmemiş') + ', ' + STATUS[f.properties.status].label })
            .bindPopup(function () { return popup(f.properties); }));
        });
        status.textContent = features.length + ' kayıt gösteriliyor.';
        // Refit only when the species changes, so month/status filters keep the searched area.
        if (features.length && taxon !== lastTaxon) fitAll(features, 12);
        lastTaxon = taxon;
        renderSide();
      })
      .catch(function () { if (current === request) status.textContent = 'Kayıtlar yüklenemedi.'; });
  }

  // Dotless ı is folded to i so scientific names with a capital I still match.
  // Spaces are dropped: "kuzu göbeği" and "Kuzugöbeği" are the same name.
  function fold(s) { return s.toLocaleLowerCase('tr').replace(/ı/g, 'i').replace(/\s+/g, ''); }

  // Suggestions: species from the page, places from Photon.
  var options = [];
  var optionsFor = '';
  var active = -1;
  var timer = 0;
  var controller = null;
  var PLACE_KIND = { province: 'İl', city: 'Şehir', town: 'İlçe / kasaba', village: 'Köy', hamlet: 'Mezra', suburb: 'Mahalle', neighbourhood: 'Mahalle', locality: 'Mevki', peak: 'Tepe', water: 'Göl / su', wood: 'Orman', forest: 'Orman', valley: 'Vadi' };

  function cancelPlaces() {
    clearTimeout(timer);
    if (controller) controller.abort();
  }

  function closeList() {
    list.hidden = true;
    active = -1;
    search.setAttribute('aria-expanded', 'false');
    search.removeAttribute('aria-activedescendant');
  }

  function setActive(i) {
    var nodes = list.querySelectorAll('[role="option"]');
    if (!nodes.length) return;
    active = (i + nodes.length) % nodes.length;
    nodes.forEach(function (n, k) { n.setAttribute('aria-selected', String(k === active)); });
    search.setAttribute('aria-activedescendant', nodes[active].id);
    nodes[active].scrollIntoView({ block: 'nearest' });
  }

  function pick(option) {
    cancelPlaces();
    search.value = option.label;
    options = [];
    closeList();
    option.run();
  }

  function renderList() {
    list.textContent = '';
    active = -1;
    search.removeAttribute('aria-activedescendant');
    var group = '';
    options.forEach(function (option, i) {
      if (option.group !== group) {
        group = option.group;
        var head = text('li', 'map-suggest__head', group);
        head.setAttribute('role', 'presentation');
        list.appendChild(head);
      }
      var li = text('li', 'map-suggest__option', '');
      li.id = 'map-suggest-' + i;
      li.setAttribute('role', 'option');
      li.setAttribute('aria-selected', 'false');
      li.appendChild(text('span', 'map-suggest__label', option.label));
      if (option.sub) li.appendChild(text('span', 'map-suggest__sub', option.sub));
      li.addEventListener('click', function () { pick(option); });
      list.appendChild(li);
    });
    var open = options.length > 0 && document.activeElement === search;
    list.hidden = !open;
    search.setAttribute('aria-expanded', String(open));
  }

  function taxonOptions(query) {
    var q = fold(query);
    if (!q) return [];
    // 0: name starts with the query, 1: a later word does (3+ letters), 2: no match.
    var starts = function (n) { return fold(n).indexOf(q) === 0; };
    var rank = function (t) {
      if (starts(t.sci) || starts(t.tr)) return 0;
      return q.length >= 3 && (t.sci + ' ' + t.tr).split(/\s+/).some(starts) ? 1 : 2;
    };
    return taxa.filter(function (t) { return rank(t) < 2; })
      .sort(function (a, b) { return rank(a) - rank(b); })
      .slice(0, 5)
      .map(function (t) {
        return { group: 'Türler', label: t.sci, sub: t.tr, run: function () { showTaxon(String(t.id)); } };
      });
  }

  function goToPlace(feature, name) {
    var e = feature.properties.extent; // [minLon, maxLat, maxLon, minLat]
    var c = feature.geometry.coordinates;
    if (e) map.fitBounds([[e[3], e[0]], [e[1], e[2]]]);
    else map.setView([c[1], c[0]], 13);
    var shown = function () { status.textContent = name; };
    if (taxonSelect.value === '') return shown();
    // A place search looks at every species there.
    lastTaxon = ''; // keep load() from refitting over the found place
    showTaxon('').then(shown);
  }

  function placeOption(feature) {
    var p = feature.properties;
    var kind = PLACE_KIND[p.type === 'state' ? 'province' : p.osm_value] || '';
    var sub = [kind, p.county, p.state].filter(function (v, i, all) { return v && v !== p.name && all.indexOf(v) === i; }).join(' · ');
    return { group: 'Yerler', label: p.name, sub: sub, run: function () { goToPlace(feature, p.name + (sub ? ' (' + sub + ')' : '')); } };
  }

  // Photon is a public fair-use service: debounced, 3+ letters. Self-host or ship a gazetteer if traffic grows.
  // Resolves false when the lookup failed.
  function findPlaces(query) {
    cancelPlaces();
    controller = new AbortController();
    var qs = new URLSearchParams({ q: query, limit: '10', bbox: '25.6,35.8,44.9,42.2' });
    ['place', 'natural', 'landuse:forest'].forEach(function (tag) { qs.append('osm_tag', tag); });
    return fetch('https://photon.komoot.io/api/?' + qs.toString(), { signal: controller.signal })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (fc) {
        if (search.value.trim() !== query) return true;
        var places = fc.features.filter(function (f) { return f.properties.countrycode === 'TR' && f.properties.name; });
        options = taxonOptions(query).concat(places.slice(0, 6).map(placeOption));
        optionsFor = query;
        renderList();
        return true;
      })
      .catch(function (e) {
        if (e.name !== 'AbortError') status.textContent = 'Yer önerileri şu an alınamadı.';
        return e.name === 'AbortError';
      });
  }

  search.addEventListener('input', function () {
    var query = search.value.trim();
    cancelPlaces();
    options = taxonOptions(query);
    optionsFor = query;
    renderList();
    if (query.length >= 3) timer = setTimeout(function () { findPlaces(query); }, 300);
  });
  search.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      if (!list.hidden) e.preventDefault(); // keep the typed text; a second Escape clears it
      closeList();
    } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      if (list.hidden) renderList();
      setActive(e.key === 'ArrowDown' ? active + 1 : (active < 0 ? -1 : active - 1));
    }
  });
  search.addEventListener('blur', closeList);
  list.addEventListener('mousedown', function (e) { e.preventDefault(); }); // keep focus until the click lands

  form.addEventListener('change', function (e) {
    if (e.target === search) return;
    // A month and a season would contradict each other, so the last one chosen wins.
    if (e.target === season && season.value) month.value = '';
    if (e.target === month && month.value) season.value = '';
    load();
  });
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var query = search.value.trim();
    if (!query) return;
    if (optionsFor === query && options.length) return pick(options[active < 0 ? 0 : active]);
    if (query.length < 3) { status.textContent = 'En az 3 harf yazın.'; return; }
    status.textContent = 'Aranıyor…';
    findPlaces(query).then(function (ok) {
      if (!ok || search.value.trim() !== query) return;
      if (options.length) pick(options[0]);
      else status.textContent = 'Yer veya tür bulunamadı.';
    });
  });
  document.getElementById('map-locate').addEventListener('click', function () {
    map.locate({ setView: true, maxZoom: 12 }); // position stays in the browser
  });
  map.on('locationfound', function () { status.textContent = features.length + ' kayıt gösteriliyor.'; });
  map.on('locationerror', function () { status.textContent = 'Konum alınamadı.'; });
  map.on('moveend', function () {
    writeUrl();
    if (taxonSelect.value === '') renderSide();
  });
  readUrl();
  load();
})();
