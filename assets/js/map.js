// The world map of collaborations, drawn with Leaflet on OpenStreetMap: one
// bubble per continent; a click on one shows its countries; a click on a
// country opens its pop-up and shows the partners that have coordinates.
$(function () {
    var WORLD = { center: [25, 10], zoom: 2 };
    var CLOSEST = 6; // zoom when a country opens, unless its partners are far apart
    var UNITS = { partners: ['partenaire', 'partenaires'], projects: ['projet', 'projets'] };

    var $map = $('#map');
    var still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var map = L.map($map[0], {
        minZoom: WORLD.zoom, worldCopyJump: true, zoomControl: false,
        zoomAnimation: !still, fadeAnimation: !still, markerZoomAnimation: !still
    }).setView(WORLD.center, WORLD.zoom);
    L.control.zoom({ zoomInTitle: 'Zoomer', zoomOutTitle: 'Dézoomer' }).addTo(map);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    var bubbles = L.layerGroup().addTo(map); // continents and countries
    var pins = L.layerGroup().addTo(map);    // partners of the open country
    var places = null;    // the last answer of the server
    var continent = null; // code of the one whose countries are shown
    var withAlgeria = false; // what the shown bubbles count
    var zooming = false;
    var placesRequest = null;
    var popupRequest = null;

    function countedUnit() {
        return $('[data-switch="count"] [aria-pressed="true"]').val();
    }

    function count(number, unit) {
        return number.toLocaleString('fr-FR') + ' ' + UNITS[unit][number > 1 ? 1 : 0];
    }

    // A request that fails: the session ended (a page instead of JSON), or a real error.
    function failed(xhr, status) {
        if (status === 'parsererror') {
            window.location.reload();
        } else if (status !== 'abort') {
            $('#map-error').prop('hidden', false);
        }
    }

    // Leaflet ignores a move asked during a zoom animation: wait for its end.
    function whenStill(act) {
        if (zooming) {
            map.once('zoomend', act);
        } else {
            act();
        }
    }

    // ---- Markers ----------------------------------------------------------

    // A click, or Enter once the marker is reached with the keyboard.
    function onChosen(marker, act) {
        return marker.on('click', function () { whenStill(act); }).on('keypress', function (event) {
            if (event.originalEvent.key === 'Enter') {
                whenStill(act);
            }
        });
    }

    function bubble(place, kind, act) {
        var number = place[countedUnit()];
        var size = Math.round(Math.min(72, 38 + 6 * Math.sqrt(number)));
        var $icon = $('<div>').append(
            $('<span class="map-count">').css({ width: size, height: size }).text(number.toLocaleString('fr-FR')),
            $('<span class="map-name">').text(place.name)
        );
        onChosen(L.marker([place.lat, place.lng], {
            title: place.name + ' : ' + count(number, countedUnit()),
            icon: L.divIcon({ className: 'map-bubble map-' + kind, html: $icon[0], iconSize: [size, size] })
        }), act).addTo(bubbles);
    }

    // The bubbles of the current level. The other continents stay, to go from one to the next.
    function drawBubbles() {
        bubbles.clearLayers();
        places.continents.forEach(function (place) {
            if (place.code !== continent) {
                bubble(place, 'continent', function () { openContinent(place); });
            }
        });
        places.countries.forEach(function (place) {
            if (place.continent === continent) {
                bubble(place, 'country', function () { openCountry(place); });
            }
        });
        $('#map-world').prop('hidden', continent === null);
        $('#map-empty').prop('hidden', places.continents.length > 0);
    }

    // The current level with no country open, and none about to open.
    function draw() {
        if (popupRequest) {
            popupRequest.abort();
        }
        map.closePopup();
        pins.clearLayers();
        drawBubbles();
    }

    // ---- Levels -----------------------------------------------------------

    function openContinent(place) {
        continent = place.code;
        draw();
        map.setView([place.lat, place.lng], place.zoom);
    }

    function closeContinent() {
        if (continent !== null) {
            continent = null;
            draw();
        }
    }

    function showWorld() {
        closeContinent();
        map.setView(WORLD.center, WORLD.zoom);
    }

    function openCountry(place) {
        ask('country', place.id, function (found) {
            var located = found.partners.filter(function (partner) { return partner.lat !== null && partner.lng !== null; });
            pins.clearLayers();
            located.forEach(pin);
            var bounds = L.latLngBounds([[place.lat, place.lng]].concat(located.map(function (partner) { return [partner.lat, partner.lng]; })));
            // Room is kept for the pop-up: the map moves down to show it, and would push a partner out of sight.
            // Never as far out as the world, which would close the continent.
            var zoom = Math.max(WORLD.zoom + 1, Math.min(CLOSEST, map.getBoundsZoom(bounds, false, L.point(80, 320))));
            map.setView(bounds.getCenter(), zoom, { animate: false });
            // Above the northernmost marker, so that it hides none of them.
            popup({ lat: bounds.getNorth(), lng: place.lng }, found, 18);
        });
    }

    function pin(partner) {
        var marker = onChosen(L.marker([partner.lat, partner.lng], {
            title: partner.name, zIndexOffset: 1000, // above the bubble of its country
            icon: L.divIcon({ className: 'map-pin', html: '', iconSize: [18, 18] })
        }), function () {
            ask('partner', partner.id, function (found) { popup(partner, found, 6); });
        }).addTo(pins);
        // An empty button: screen readers need its name.
        marker.getElement().setAttribute('aria-label', partner.name);
    }

    // ---- Pop-ups ----------------------------------------------------------

    // One question at a time: the last marker clicked wins.
    function ask(what, id, show) {
        if (popupRequest) {
            popupRequest.abort();
        }
        popupRequest = $.getJSON($map.data(what + '-url'), { id: id }).done(function (found) {
            $('#map-error').prop('hidden', true);
            whenStill(function () { show(found); });
        }).fail(failed);
    }

    function list(title, rows, item) {
        if (rows.length === 0) {
            return [];
        }
        return [
            $('<h3>').text(title + ' (' + rows.length.toLocaleString('fr-FR') + ')'),
            $('<ul>').append(rows.map(function (row) { return $('<li>').append(item(row)); }))
        ];
    }

    function linked(row, text, note) {
        return [$('<a>').attr('href', row.url).text(text), $('<span class="map-note">').text(' (' + note + ')')];
    }

    // place: the lat and lng the pop-up points at.
    // above: pixels left free under it, to keep the marker readable.
    function popup(place, found, above) {
        var $content = $('<div>').append(
            $('<h2>').text(found.name),
            list('Partenaires', found.partners, function (row) { return linked(row, row.name, row.city + ', ' + count(row.projects, 'projects')); }),
            list('Établissements algériens', found.institutions, function (row) { return document.createTextNode(row.name + ', ' + count(row.projects, 'projects')); }),
            list('Projets', found.projects, function (row) { return linked(row, row.title, row.institution); })
        );
        L.popup({ className: 'map-popup', offset: [0, -above], minWidth: 220, maxWidth: 300, maxHeight: 280 })
            .setLatLng([place.lat, place.lng]).setContent($content[0]).openOn(map);
    }

    // ---- Controls ---------------------------------------------------------

    function load() {
        if (placesRequest) {
            placesRequest.abort();
        }
        var asked = $('#algeria').prop('checked');
        placesRequest = $.getJSON($map.data('places-url'), { algeria: asked ? 1 : 0 }).done(function (answer) {
            $('#map-error').prop('hidden', true);
            places = answer;
            withAlgeria = asked;
            draw();
            // Without Algeria, the open continent may have nothing left to show.
            if (continent !== null && !places.continents.some(function (place) { return place.code === continent; })) {
                whenStill(showWorld);
            }
        }).fail(function (xhr, status) {
            if (status !== 'abort') {
                $('#algeria').prop('checked', withAlgeria);
            }
            failed(xhr, status);
        });
    }

    $('[data-switch="count"]').on('click', 'button', function () {
        $(this).attr('aria-pressed', 'true').siblings().attr('aria-pressed', 'false');
        if (places) {
            drawBubbles();
        }
    });
    $('#algeria').on('change', load);
    $('#map-world').on('click', function () { whenStill(showWorld); });
    // Zooming all the way out is another way back to the continents.
    map.on('zoomstart', function () { zooming = true; });
    map.on('zoomend', function () {
        zooming = false;
        if (map.getZoom() <= WORLD.zoom) {
            closeContinent();
        }
    });
    load();
});
