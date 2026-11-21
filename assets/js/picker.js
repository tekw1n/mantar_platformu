(function () {
  'use strict';
  var el = document.getElementById('picker');
  var lat = document.getElementById('decimal_latitude');
  var lon = document.getElementById('decimal_longitude');
  if (!el || !lat || !lon) return;

  var map = L.map(el).setView([39.7767, 30.5206], 6);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
  }).addTo(map);
  var marker = null;

  function place(la, lo) {
    if (marker) marker.setLatLng([la, lo]); else marker = L.marker([la, lo]).addTo(map);
  }

  map.on('click', function (e) {
    // Server accepts max 6 decimals; wrap() keeps longitude inside -180..180.
    var ll = e.latlng.wrap();
    lat.value = ll.lat.toFixed(6);
    lon.value = ll.lng.toFixed(6);
    place(ll.lat, ll.lng);
  });

  // Re-show a previously submitted position (after a validation error).
  var la = parseFloat(lat.value.replace(',', '.')), lo = parseFloat(lon.value.replace(',', '.'));
  if (isFinite(la) && isFinite(lo)) { place(la, lo); map.setView([la, lo], 12); }
})();
