// The dashboard: asks the server for the figures (JSON) and draws them with
// Chart.js. Changing the institution or the year asks again; the address bar
// follows, so reloading or sharing the address shows the same dashboard.
$(function () {
    var $form = $('#dashboard-form');
    if (!$form.length) {
        return;
    }

    // Colours checked for colour-blind readers in this order; one colour always means one thing.
    var SERIES = [
        { key: 'intentions', label: 'Intentions', color: '#257de0' },
        { key: 'submitted', label: 'Soumis', color: '#f47230' },
        { key: 'accepted', label: 'Acceptés', color: '#00b894' },
        { key: 'refused', label: 'Refusés', color: '#ec4647' },
        { key: 'drafts', label: 'Jamais soumis', color: '#f2a600' }
    ];
    var RATES = [
        { key: 'conversion_rate', label: 'Taux de conversion', color: '#257de0' },
        { key: 'acceptance_rate', label: 'Taux d\'acceptation', color: '#00b894' }
    ];
    // Shown in the tables only.
    var MORE = [{ key: 'pending', label: 'En attente' }];
    var PARTNERS = [{ key: 'partners', label: 'Partenaires', color: '#0b5d3b' }];
    var STATES = [
        { key: 'draft', label: 'Brouillon', color: '#f2a600' },
        { key: 'preparation', label: 'En préparation', color: '#6a4ce2' },
        { key: 'submitted', label: 'Soumis', color: '#f47230' },
        { key: 'evaluation', label: 'En évaluation', color: '#257de0' },
        { key: 'accepted', label: 'Accepté', color: '#00b894' },
        { key: 'refused', label: 'Refusé', color: '#ec4647' }
    ];
    var STAGES = [
        { key: 'intention', label: 'Intention' },
        { key: 'draft', label: 'Brouillon' },
        { key: 'preparation', label: 'Préparation' },
        { key: 'submitted', label: 'Soumis' },
        { key: 'decided', label: 'Décidé' }
    ];

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.color = '#4f5b6b';
    Chart.defaults.borderColor = '#e6eaee';
    Chart.defaults.maintainAspectRatio = false;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        Chart.defaults.animation = false;
    }

    var charts = {};
    var pending = [];

    function isRate(key) {
        return /_rate$/.test(key);
    }

    // A missing rate is a dash: there was nothing to divide by.
    function text(value, key) {
        if (value === null) {
            return '—';
        }
        return value.toLocaleString('fr-FR') + (isRate(key) ? ' %' : '');
    }

    // Draws a chart in its card, or says that there is nothing to draw, and
    // writes the numbers of the table under it.
    // table: {columns: [{key, label}], rows: [{label: ..., key: value}]}
    function draw(id, config, table, height) {
        var $card = $('#' + id);
        var empty = !table.rows.some(function (row) {
            return table.columns.some(function (column) { return row[column.key]; });
        });
        if (charts[id]) {
            charts[id].destroy();
            delete charts[id];
        }
        $card.find('.chart-empty').prop('hidden', !empty);
        $card.find('.chart-box, .chart-numbers').prop('hidden', empty);
        if (empty) {
            return;
        }
        $card.find('.chart-box').css('height', height || 300);
        charts[id] = new Chart($card.find('canvas')[0], config);

        var $head = $('<tr>').append($('<th scope="col">'));
        table.columns.forEach(function (column) {
            $head.append($('<th scope="col">').text(column.label));
        });
        var $body = $('<tbody>');
        table.rows.forEach(function (row) {
            var $row = $('<tr>').append($('<th scope="row">').text(row.label));
            table.columns.forEach(function (column) {
                $row.append($('<td>').text(text(row[column.key], column.key)));
            });
            $body.append($row);
        });
        $card.find('.chart-numbers > div').empty().append($('<table class="table table-sm mb-0">').append($('<thead>').append($head), $body));
    }

    // Bars side by side, one colour per series; lying down when the labels are long.
    function bars(id, rows, series, horizontal, more) {
        var value = { beginAtZero: true, ticks: { precision: 0 } };
        var label = { grid: { display: false } };
        draw(id, {
            type: 'bar',
            data: {
                labels: rows.map(function (row) { return row.label; }),
                datasets: series.map(function (one) {
                    return {
                        label: one.label,
                        data: rows.map(function (row) { return row[one.key]; }),
                        backgroundColor: one.color, borderColor: '#fff', borderWidth: 1, borderRadius: 4, maxBarThickness: 24
                    };
                })
            },
            options: {
                indexAxis: horizontal ? 'y' : 'x',
                interaction: { mode: 'index', axis: horizontal ? 'y' : 'x', intersect: false },
                scales: horizontal ? { x: value, y: label } : { x: label, y: value },
                plugins: { legend: { display: series.length > 1, position: 'bottom' } }
            }
        }, { columns: series.concat(more || []), rows: rows }, horizontal ? 80 + rows.length * (series.length > 1 ? 84 : 32) : 300);
    }

    function trend(rows) {
        draw('chart-trend', {
            type: 'line',
            data: {
                labels: rows.map(function (row) { return row.label; }),
                datasets: RATES.map(function (rate) {
                    return {
                        label: rate.label,
                        data: rows.map(function (row) { return row[rate.key]; }),
                        borderColor: rate.color, backgroundColor: rate.color, borderWidth: 2, clip: false,
                        pointRadius: 5, pointHoverRadius: 7, pointBorderColor: '#fff', pointBorderWidth: 2
                    };
                })
            },
            options: {
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { grid: { display: false }, offset: true },
                    y: { min: 0, max: 100, ticks: { callback: function (value) { return value + ' %'; } } }
                },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: function (item) { return item.dataset.label + ' : ' + text(item.raw, 'x_rate'); } } }
                }
            }
        }, { columns: RATES, rows: rows });
    }

    // {draft: 2, ...} as rows for the table, in the order of the list.
    function named(list, counts) {
        return list.map(function (one) { return { label: one.label, count: counts[one.key] }; });
    }

    function states(counts) {
        var total = STATES.reduce(function (sum, state) { return sum + counts[state.key]; }, 0);
        var present = STATES.filter(function (state) { return counts[state.key] > 0; });
        draw('chart-states', {
            type: 'pie',
            data: {
                labels: present.map(function (state) { return state.label + ' (' + counts[state.key] + ')'; }),
                datasets: [{
                    data: present.map(function (state) { return counts[state.key]; }),
                    backgroundColor: present.map(function (state) { return state.color; }),
                    borderColor: '#fff', borderWidth: 2
                }]
            },
            options: {
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: function (item) { return Math.round(100 * item.raw / total) + ' % des projets'; } } }
                }
            }
        }, { columns: [{ key: 'count', label: 'Projets' }], rows: named(STATES, counts) });
    }

    // Each stage is a bar centred on the same axis, from -half to +half.
    function funnel(counts) {
        draw('chart-funnel', {
            type: 'bar',
            data: {
                labels: STAGES.map(function (stage) { return stage.label + ' : ' + counts[stage.key]; }),
                datasets: [{
                    data: STAGES.map(function (stage) { return [-counts[stage.key] / 2, counts[stage.key] / 2]; }),
                    backgroundColor: '#0b5d3b', borderRadius: 4, borderSkipped: false, barPercentage: 0.95, categoryPercentage: 0.95
                }]
            },
            options: {
                indexAxis: 'y',
                scales: { x: { display: false }, y: { grid: { display: false }, border: { display: false } } },
                plugins: { legend: { display: false }, tooltip: { enabled: false } } // the label already gives the number
            }
        }, { columns: [{ key: 'count', label: 'Nombre' }], rows: named(STAGES, counts) });
    }

    function show(figures, breakdowns, partners) {
        // Without an institution list (a manager) or with one chosen, comparing institutions or regions says nothing.
        var $institution = $form.find('[name="institution"]');
        var national = $institution.length > 0 && $institution.val() === '';
        $('[data-national-only]').prop('hidden', !national);

        $('#dashboard-cards [data-figure]').each(function () {
            var key = $(this).data('figure');
            $(this).text(text(figures[key], key));
        });
        funnel(figures.funnel);
        states(figures.states);
        bars('chart-years', breakdowns.years, SERIES, false, MORE);
        trend(breakdowns.years);
        bars('chart-programs', breakdowns.programs, SERIES, true, MORE.concat(RATES));
        if (national) {
            bars('chart-institutions', breakdowns.institutions, SERIES, true, MORE.concat(RATES));
            bars('chart-regions', breakdowns.regions, SERIES, false, MORE.concat(RATES));
            bars('chart-partner-regions', partners.regions, PARTNERS, false);
        }
        bars('chart-partner-countries', partners.countries, PARTNERS, true);
    }

    function load() {
        pending.forEach(function (request) { request.abort(); });
        var choice = $form.find('select').serialize();
        pending = ['figures', 'breakdowns', 'partners'].map(function (part) {
            return $.getJSON($form.data(part + '-url') + '&' + choice);
        });
        $.when.apply($, pending)
            .done(function (figures, breakdowns, partners) {
                $('#dashboard-error').prop('hidden', true);
                show(figures[0], breakdowns[0], partners[0]);
            })
            .fail(function (xhr, status) {
                if (status === 'parsererror') {
                    // A page instead of JSON means the session ended: reloading leads to the login page.
                    window.location.reload();
                } else if (status !== 'abort') {
                    $('#dashboard-error').prop('hidden', false);
                }
            });
    }

    $form.on('submit', function (event) { event.preventDefault(); });
    $form.on('change', 'select', function () {
        window.history.replaceState(null, '', 'index.php?' + $form.serialize());
        load();
    });
    load();
});
