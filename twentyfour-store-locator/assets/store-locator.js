(function () {
  'use strict';
  function escapeHtml(value) {
    return String(value || '').replace(/[&<>"']/g, function (c) {
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]);
    });
  }
  function directionsUrl(store) {
    var destination = (store.lat && store.lng) ? store.lat + ',' + store.lng : (store.address || store.name);
    return 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(destination);
  }
  function validCoords(store) {
    var lat = parseFloat(store.lat), lng = parseFloat(store.lng);
    return Number.isFinite(lat) && Number.isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;
  }
  function initLocator(root, config) {
    var list = root.querySelector('.v24sl-results');
    var search = root.querySelector('.v24sl-search');
    var locate = root.querySelector('.v24sl-locate');
    var count = root.querySelector('.v24sl-count');
    var mapEl = root.querySelector('.v24sl-map');
    var loading = root.querySelector('.v24sl-map-loading');
    var stores = (config.stores || []).slice();
    var map = null, infoWindow = null, markers = [], userMarker = null;
    var activeId = null;

    function cardHtml(store) {
      var html = '<article class="v24sl-store" data-store-id="' + store.id + '" tabindex="0" role="button" aria-label="Show ' + escapeHtml(store.name) + ' on map">';
      html += '<h3 class="v24sl-store-name">' + escapeHtml(store.name);
      if (store.featured) html += '<span class="v24sl-featured">FEATURED</span>';
      html += '</h3>';
      if (store.address) html += '<p class="v24sl-store-detail">' + escapeHtml(store.address) + '</p>';
      if (store.phone) html += '<p class="v24sl-store-detail"><a href="tel:' + escapeHtml(store.phone.replace(/[^\d+]/g,'')) + '">' + escapeHtml(store.phone) + '</a></p>';
      if (store.email) html += '<p class="v24sl-store-detail"><a href="mailto:' + escapeHtml(store.email) + '">' + escapeHtml(store.email) + '</a></p>';
      if (store.website) html += '<p class="v24sl-store-detail"><a href="' + escapeHtml(store.website) + '" target="_blank" rel="noopener">Visit website ↗</a></p>';
      html += '<a class="v24sl-directions" href="' + directionsUrl(store) + '" target="_blank" rel="noopener">GET DIRECTIONS ↗</a></article>';
      return html;
    }
    function render(query) {
      var q = (query || '').trim().toLowerCase();
      var filtered = stores.filter(function (s) {
        return [s.name, s.address, s.phone, s.email].join(' ').toLowerCase().indexOf(q) !== -1;
      }).sort(function (a, b) {
        return String(a.name || '').localeCompare(String(b.name || ''), undefined, {
          sensitivity: 'base',
          numeric: true
        });
      });
      list.innerHTML = filtered.length ? filtered.map(cardHtml).join('') :
        '<p class="v24sl-empty">' + escapeHtml(q ? config.strings.noResults : config.strings.noStores) + '</p>';
      count.textContent = filtered.length + (filtered.length === 1 ? ' STORE' : ' STORES');
      list.querySelectorAll('.v24sl-store').forEach(function (card) {
        card.addEventListener('click', function (event) {
          if (event.target.closest('a')) return;
          selectStore(Number(card.getAttribute('data-store-id')), true);
        });
        card.addEventListener('keydown', function (event) {
          if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); selectStore(Number(card.getAttribute('data-store-id')), true); }
        });
      });
      markers.forEach(function (item) {
        item.marker.setVisible(filtered.some(function (s) { return Number(s.id) === Number(item.id); }));
      });
    }
    function selectStore(id, scroll) {
      var store = stores.find(function (s) { return Number(s.id) === Number(id); });
      if (!store) return;
      activeId = id;
      root.querySelectorAll('.v24sl-store').forEach(function (card) {
        var active = Number(card.getAttribute('data-store-id')) === Number(id);
        card.classList.toggle('is-active', active);
        if (active && scroll) card.scrollIntoView({behavior:'smooth', block:'nearest'});
      });
      var item = markers.find(function (m) { return Number(m.id) === Number(id); });
      if (map && item) {
        map.panTo(item.marker.getPosition());
        map.setZoom(Math.max(map.getZoom(), 14));
        infoWindow.setContent(infoHtml(store));
        infoWindow.open({map:map, anchor:item.marker});
      }
    }
    function infoHtml(s) {
      var html = '<div class="v24sl-info"><strong>' + escapeHtml(s.name) + '</strong>';
      if (s.address) html += '<p>' + escapeHtml(s.address) + '</p>';
      if (s.phone) html += '<p>' + escapeHtml(s.phone) + '</p>';
      if (s.email) html += '<p>' + escapeHtml(s.email) + '</p>';
      if (s.website) html += '<p><a href="' + escapeHtml(s.website) + '" target="_blank" rel="noopener">VISIT WEBSITE ↗</a></p>';
      html += '<a href="' + directionsUrl(s) + '" target="_blank" rel="noopener">GET DIRECTIONS ↗</a></div>';
      return html;
    }
    function showMapError(message) {
      loading.textContent = message;
      loading.classList.remove('is-hidden');
    }
    
function initMap() {
  if (!window.google || !google.maps) {
    showMapError('Google Maps could not be loaded. Check your API key and enabled APIs.');
    return;
  }

  // FIXED DEFAULT MAP VIEW: SOUTHERN AFRICA
  var defaultCenter = {
    lat: -28.8,
    lng: 25.5
  };

  map = new google.maps.Map(mapEl, {
    center: defaultCenter,
    zoom: 5,

    mapTypeControl: false,
    streetViewControl: false,
    fullscreenControl: true,
    clickableIcons: false,
    gestureHandling: 'greedy',

    styles: [
      {
        featureType: 'poi',
        elementType: 'labels',
        stylers: [{ visibility: 'off' }]
      },
      {
        featureType: 'transit',
        elementType: 'labels',
        stylers: [{ visibility: 'off' }]
      }
    ]
  });

  infoWindow = new google.maps.InfoWindow();

  // Keep Google Maps fitted to its responsive Avada column dimensions.
  if (window.ResizeObserver) {
    var mapResizeObserver = new ResizeObserver(function () {
      if (!map) return;
      var currentCenter = map.getCenter();
      google.maps.event.trigger(map, 'resize');
      if (currentCenter) map.setCenter(currentCenter);
    });
    mapResizeObserver.observe(root);
  }

  // ADD ALL STORE MARKERS WITHOUT CHANGING THE DEFAULT MAP VIEW
  var located = stores.filter(validCoords);

  located.forEach(function (s) {
    var marker = new google.maps.Marker({
      position: {
        lat: parseFloat(s.lat),
        lng: parseFloat(s.lng)
      },
      map: map,
      title: s.name,
      icon: {
        url: config.markerIcon,
        scaledSize: new google.maps.Size(36, 24),
        anchor: new google.maps.Point(18, 12)
      }
    });

    marker.addListener('click', function () {
      selectStore(s.id, true);
    });

    markers.push({
      id: s.id,
      marker: marker
    });
  });

  // DO NOT AUTOMATICALLY ZOOM TO STORE MARKERS.
  // THE MAP WILL ALWAYS START AT THE DEFAULT SOUTH AFRICA VIEW.

  loading.classList.add('is-hidden');

  if (stores.length && !located.length) {
    showMapError('Add latitude and longitude to each store to show its cap marker on the map.');
  } else if (!stores.length) {
    showMapError(config.strings.noStores);
  }
}

    function loadGoogleMaps() {
      if (!config.apiKey) { showMapError(config.strings.mapMissing); return; }
      if (window.google && window.google.maps) { initMap(); return; }
      window.v24slMapsReady = window.v24slMapsReady || [];
      window.v24slMapsReady.push(initMap);
      if (window.v24slMapsLoading) return;
      window.v24slMapsLoading = true;
      window.v24slMapsCallback = function () {
        window.v24slMapsLoading = false;
        (window.v24slMapsReady || []).forEach(function (callback) { callback(); });
        window.v24slMapsReady = [];
      };
      var script = document.createElement('script');
      script.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(config.apiKey) + '&callback=v24slMapsCallback';
      script.async = true; script.defer = true;
      script.onerror = function () { window.v24slMapsLoading = false; showMapError('Google Maps failed to load. Check your API key, key restrictions and Maps JavaScript API settings.'); };
      document.head.appendChild(script);
    }

    search.addEventListener('input', function () { render(search.value); });
    locate.addEventListener('click', function () {
      if (!navigator.geolocation) { alert(config.strings.locationError); return; }
      locate.disabled = true;
      navigator.geolocation.getCurrentPosition(function (position) {
        var here = {lat:position.coords.latitude,lng:position.coords.longitude};
        stores.forEach(function (s) {
          if (validCoords(s)) {
            var lat = parseFloat(s.lat), lng = parseFloat(s.lng);
            s._distance = Math.acos(Math.max(-1, Math.min(1,
              Math.sin(here.lat*Math.PI/180)*Math.sin(lat*Math.PI/180) +
              Math.cos(here.lat*Math.PI/180)*Math.cos(lat*Math.PI/180)*Math.cos((lng-here.lng)*Math.PI/180)
            ))) * 6371;
          } else { s._distance = Infinity; }
        });
        // Keep the store list alphabetical; location is used to centre the map.
        render(search.value);
        if (map) {
          map.panTo(here); map.setZoom(10);
          if (userMarker) userMarker.setMap(null);
          userMarker = new google.maps.Marker({position:here,map:map,title:'Your location',icon:{path:google.maps.SymbolPath.CIRCLE,scale:7,fillColor:'#111111',fillOpacity:1,strokeColor:'#ffffff',strokeWeight:2}});
        }
        locate.disabled = false;
      }, function () { alert(config.strings.locationError); locate.disabled = false; }, {enableHighAccuracy:true,timeout:10000});
    });
    render('');
    loadGoogleMaps();
  }

  function start() {
    if (!window.v24slConfig) return;
    document.querySelectorAll('.v24sl').forEach(function (root) {
      if (root.getAttribute('data-v24sl-ready')) return;
      root.setAttribute('data-v24sl-ready', '1');
      initLocator(root, window.v24slConfig);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();