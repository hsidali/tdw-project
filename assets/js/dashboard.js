// The dashboard: asks the server for the figures (JSON) and draws them with
// Chart.js. Changing the institution or the year asks again; the address bar
// follows, so reloading or sharing the address shows the same dashboard.
$(function () {
    var $form = $('#dashboard-form');
    if (!$form.length) {
        return;
    }

    // One colour per thing counted, checked for colour-blind readers (same values in style.css, .tone-*).
    var VIOLET = '#6a4ce2', AMBER = '#e89f12', GREEN = '#10a37f', RED = '#c93a3a', BLUE = '#3b82d6', GREY = '#b3bdc9', SLATE = '#76839a';
    var BRAND = '#0b5d3b', INK = '#1b2430', MUTED = '#4f5b6b';

    // key: its name in the JSON.
    var EVENTS = [
        { key: 'intentions', label: 'Intentions', color: VIOLET },
        { key: 'submitted', label: 'Soumis', color: AMBER },
        { key: 'accepted', label: 'Acceptés', color: GREEN },
        { key: 'refused', label: 'Refusés', color: RED }
    ];
    // Where projects stand: each project is in exactly one, so they stack.
    var STANDING = [
        { key: 'accepted', label: 'Acceptés', color: GREEN },
        { key: 'refused', label: 'Refusés', color: RED },
        { key: 'pending', label: 'En attente', color: AMBER },
        { key: 'drafts', label: 'Jamais soumis', color: GREY }
    ];
    var RATES = [
        { key: 'conversion_rate', label: 'Taux de conversion', color: VIOLET },
        { key: 'acceptance_rate', label: 'Taux d\'acceptation', color: GREEN }
    ];
    var ALL = EVENTS.concat([{ key: 'pending', label: 'En attente' }, { key: 'drafts', label: 'Jamais soumis' }], RATES);
    var MEASURES = { states: STANDING, intentions: [EVENTS[0]], submitted: [EVENTS[1]] };
    var PARTNERS = [{ key: 'partners', label: 'Partenaires', color: BRAND }];
    var STATES = [
        { key: 'draft', label: 'Brouillon', color: GREY },
        { key: 'preparation', label: 'En préparation', color: SLATE },
        { key: 'submitted', label: 'Soumis', color: AMBER },
        { key: 'evaluation', label: 'En évaluation', color: BLUE },
        { key: 'accepted', label: 'Accepté', color: GREEN },
        { key: 'refused', label: 'Refusé', color: RED }
    ];
    var STAGES = [
        { key: 'intention', label: 'Intention', color: VIOLET },
        { key: 'draft', label: 'Brouillon', color: '#7fb09a' },
        { key: 'preparation', label: 'Préparation', color: '#4c8f72' },
        { key: 'submitted', label: 'Soumis', color: '#25734f' },
        { key: 'decided', label: 'Décidé', color: BRAND }
    ];
    var LONGEST = 10; // rows drawn; the table keeps them all

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 12.5;
    Chart.defaults.color = MUTED;
    Chart.defaults.borderColor = '#edf0f3';
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.plugins.legend.position = 'bottom';
    $.extend(Chart.defaults.plugins.legend.labels, { usePointStyle: true, pointStyle: 'circle', boxWidth: 7, boxHeight: 7, padding: 16 });
    $.extend(Chart.defaults.plugins.tooltip, { backgroundColor: INK, padding: 10, cornerRadius: 8, usePointStyle: true, boxPadding: 5 });
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        Chart.defaults.animation = false;
    }

    var charts = {};
    var pending = [];
    var shown = null; // the last answers of the server

    // A missing rate is a dash: there was nothing to divide by.
    function text(value, key) {
        if (value === null) {
            return '—';
        }
        return value.toLocaleString('fr-FR') + (/_rate$/.test(key) ? ' %' : '');
    }

    function write(chart, words, x, y, color, align, font) {
        var ctx = chart.ctx;
        ctx.save();
        ctx.font = font || '600 12.5px ' + Chart.defaults.font.family;
        ctx.fillStyle = color;
        ctx.textAlign = align;
        ctx.textBaseline = 'middle';
        ctx.fillText(words, x, y);
        ctx.restore();
    }

    // The total of each row, written at the end of its bar.
    var rowTotals = {
        id: 'rowTotals',
        afterDatasetsDraw: function (chart) {
            chart.data.labels.forEach(function (label, row) {
                var total = 0, end = chart.scales.x.getPixelForValue(0);
                chart.data.datasets.forEach(function (dataset, i) {
                    if (chart.isDatasetVisible(i)) {
                        total += dataset.data[row];
                        end = Math.max(end, chart.getDatasetMeta(i).data[row].x);
                    }
                });
                write(chart, total.toLocaleString('fr-FR'), end + 8, chart.scales.y.getPixelForValue(row), INK, 'left');
            });
        }
    };

    // Draws a chart in its card, or says that there is nothing to draw, and
    // writes the numbers in the table that the "Tableau" button shows.
    function draw(id, config, columns, rows, height) {
        var $card = $('#' + id);
        var empty = !rows.some(function (row) {
            return columns.some(function (column) { return row[column.key]; });
        });
        var asTable = $card.find('.chart-toggle').attr('aria-pressed') === 'true';
        if (charts[id]) {
            charts[id].destroy();
            delete charts[id];
        }
        $card.find('.chart-empty').prop('hidden', !empty);
        $card.find('.chart-toggle').prop('hidden', empty);
        $card.find('.chart-area').toggleClass('d-none', empty || asTable);
        $card.find('.chart-table').prop('hidden', empty || !asTable);
        if (empty) {
            return;
        }
        if (height) {
            $card.find('.chart-box').css('height', height);
        }
        if (!asTable) {
            charts[id] = new Chart($card.find('canvas')[0], config);
        }

        var $head = $('<tr>').append($('<td>'));
        columns.forEach(function (column) {
            $head.append($('<th scope="col">').text(column.label));
        });
        var $body = $('<tbody>');
        rows.forEach(function (row) {
            var $row = $('<tr>').append($('<th scope="row">').text(row.label));
            columns.forEach(function (column) {
                $row.append($('<td>').text(text(row[column.key], column.key)));
            });
            $body.append($row);
        });
        $card.find('.chart-table').empty().append($('<table class="table table-sm table-hover mb-0">').append($('<thead>').append($head), $body));
    }

    function values(rows, key) {
        return rows.map(function (row) { return row[key]; });
    }

    // One lying bar per row, cut into the series, its total at the end.
    function ranking(id, rows, series, columns) {
        var total = function (row) {
            return series.reduce(function (sum, one) { return sum + row[one.key]; }, 0);
        };
        var top = rows.filter(total).sort(function (a, b) { return total(b) - total(a); }).slice(0, LONGEST);
        draw(id, {
            type: 'bar',
            data: {
                labels: values(top, 'label'),
                datasets: series.map(function (one) {
                    return {
                        label: one.label, data: values(top, one.key), backgroundColor: one.color,
                        borderColor: '#fff', borderWidth: { right: 2 }, borderSkipped: false, borderRadius: 4, maxBarThickness: 20
                    };
                })
            },
            options: {
                indexAxis: 'y',
                layout: { padding: { right: 36 } },
                interaction: { mode: 'index', axis: 'y', intersect: false },
                scales: {
                    x: { stacked: true, display: false, beginAtZero: true },
                    y: { stacked: true, grid: { display: false }, border: { display: false }, ticks: { color: INK } }
                },
                plugins: { legend: { display: series.length > 1 } }
            },
            plugins: [rowTotals]
        }, columns, series.length && top.length ? rows : [], Math.max(180, top.length * 34 + (series.length > 1 ? 50 : 10)));
    }

    function years(rows) {
        draw('chart-years', {
            type: 'bar',
            data: {
                labels: values(rows, 'label'),
                datasets: EVENTS.map(function (one) {
                    return { label: one.label, data: values(rows, one.key), backgroundColor: one.color, borderRadius: 4, maxBarThickness: 18, categoryPercentage: 0.7, barPercentage: 0.88 };
                })
            },
            options: {
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, border: { display: false }, ticks: { precision: 0, maxTicksLimit: 5 } }
                }
            }
        }, ALL.slice(0, 6), rows);
    }

    function trend(rows) {
        draw('chart-trend', {
            type: 'line',
            data: {
                labels: values(rows, 'label'),
                datasets: RATES.map(function (rate) {
                    return {
                        label: rate.label, data: values(rows, rate.key),
                        borderColor: rate.color, pointBackgroundColor: rate.color, backgroundColor: rate.color,
                        borderWidth: 2.5, clip: false, cubicInterpolationMode: 'monotone',
                        pointRadius: 5, pointHoverRadius: 7, pointBorderColor: '#fff', pointBorderWidth: 2
                    };
                })
            },
            options: {
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { grid: { display: false }, offset: true },
                    y: { min: 0, max: 100, border: { display: false }, ticks: { stepSize: 25, callback: function (value) { return value + ' %'; } } }
                },
                plugins: {
                    // The points have a white ring: the legend shows the line's own colour.
                    legend: { labels: { generateLabels: function (chart) {
                        return Chart.defaults.plugins.legend.labels.generateLabels(chart).map(function (item) {
                            item.fillStyle = item.strokeStyle = RATES[item.datasetIndex].color;
                            return item;
                        });
                    } } },
                    tooltip: { callbacks: { label: function (item) { return item.dataset.label + ' : ' + text(item.raw, 'x_rate'); } } }
                }
            }
        }, RATES, rows);
    }

    // {draft: 2, ...} as rows of the table, in the order of the list.
    function named(list, counts) {
        return list.map(function (one) { return { label: one.label, count: counts[one.key] }; });
    }

    function states(counts) {
        var total = STATES.reduce(function (sum, state) { return sum + counts[state.key]; }, 0);
        var share = function (count) { return Math.round(100 * count / total) + ' %'; };
        draw('chart-states', {
            type: 'doughnut',
            data: {
                labels: values(STATES, 'label'),
                datasets: [{
                    data: STATES.map(function (state) { return counts[state.key]; }),
                    backgroundColor: values(STATES, 'color'), borderColor: '#fff', borderWidth: 2, borderRadius: 4, hoverOffset: 4
                }]
            },
            options: {
                cutout: '68%',
                layout: { padding: 6 },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: function (item) { return item.raw + ' (' + share(item.raw) + ')'; } } }
                }
            },
            plugins: [{
                id: 'total',
                beforeDatasetsDraw: function (chart) {
                    var x = (chart.chartArea.left + chart.chartArea.right) / 2, y = (chart.chartArea.top + chart.chartArea.bottom) / 2;
                    write(chart, total.toLocaleString('fr-FR'), x, y - 8, INK, 'center', '800 30px ' + Chart.defaults.font.family);
                    write(chart, total > 1 ? 'projets' : 'projet', x, y + 17, MUTED, 'center', '13px ' + Chart.defaults.font.family);
                }
            }]
        }, [{ key: 'count', label: 'Projets' }], named(STATES, counts));

        $('#chart-states .chart-legend').empty().append(total === 0 ? [] : STATES.map(function (state) {
            return $('<li>').append(
                $('<span class="dot">').css('background', state.color), $('<span>').text(state.label),
                $('<span class="count">').text(counts[state.key]), $('<span class="share">').text(share(counts[state.key]))
            );
        }));
    }

    // Each stage is a bar centred on the same axis, from -half to +half, its number in the middle.
    function funnel(counts) {
        draw('chart-funnel', {
            type: 'bar',
            data: {
                labels: values(STAGES, 'label'),
                datasets: [{
                    data: STAGES.map(function (stage) { return [-counts[stage.key] / 2, counts[stage.key] / 2]; }),
                    backgroundColor: values(STAGES, 'color'), borderRadius: 8, borderSkipped: false, barPercentage: 0.9, categoryPercentage: 0.94
                }]
            },
            options: {
                indexAxis: 'y',
                scales: { x: { display: false }, y: { grid: { display: false }, border: { display: false }, ticks: { color: INK } } },
                plugins: { legend: { display: false }, tooltip: { enabled: false } }
            },
            plugins: [{
                id: 'stageNumbers',
                afterDatasetsDraw: function (chart) {
                    chart.getDatasetMeta(0).data.forEach(function (bar, i) {
                        var half = Math.abs(bar.width) / 2, middle = chart.scales.x.getPixelForValue(0), inside = half > 22;
                        // Too narrow for its number, or too light for white: the number is dark.
                        write(chart, counts[STAGES[i].key].toLocaleString('fr-FR'), inside ? middle : middle + half + 8, bar.y,
                            inside && STAGES[i].key !== 'draft' ? '#fff' : INK, inside ? 'center' : 'left', '700 15px ' + Chart.defaults.font.family);
                    });
                }
            }]
        }, [{ key: 'count', label: 'Nombre' }], named(STAGES, counts));
    }

    function chosen(card, name) {
        return $('#' + card + ' [data-switch="' + name + '"] [aria-pressed="true"]').val();
    }

    function press($button) {
        $button.attr('aria-pressed', 'true').siblings().attr('aria-pressed', 'false');
    }

    function breakdown() {
        ranking('chart-breakdown', shown.breakdowns[chosen('chart-breakdown', 'group')], MEASURES[chosen('chart-breakdown', 'measure')], ALL);
    }

    function partners() {
        ranking('chart-partners', shown.partners[chosen('chart-partners', 'group')], PARTNERS, PARTNERS);
    }

    // The function that draws each card again, for its buttons.
    var REDRAW = {
        'chart-funnel': function () { funnel(shown.figures.funnel); },
        'chart-states': function () { states(shown.figures.states); },
        'chart-years': function () { years(shown.breakdowns.years); },
        'chart-trend': function () { trend(shown.breakdowns.years); },
        'chart-breakdown': breakdown,
        'chart-partners': partners
    };

    function show() {
        // Without an institution list (a manager) or with one chosen, comparing institutions or regions says nothing.
        var $institution = $form.find('[name="institution"]');
        var national = $institution.length > 0 && $institution.val() === '';
        $('[data-national-only]').prop('hidden', !national).filter('[aria-pressed="true"][hidden]').each(function () {
            press($(this).siblings(':not([hidden])').first());
        });

        $('[data-figure]').each(function () {
            var key = $(this).data('figure');
            $(this).text(text(shown.figures[key], key));
        });
        $('[data-rate-bar]').each(function () {
            $(this).css('width', (shown.figures[$(this).data('rate-bar')] || 0) + '%');
        });
        $.each(REDRAW, function (id, redraw) { redraw(); });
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
                shown = { figures: figures[0], breakdowns: breakdowns[0], partners: partners[0] };
                show();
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
    $('.chart-switch').on('click', 'button', function () {
        press($(this));
        if (shown) {
            REDRAW[$(this).closest('.chart-card').attr('id')]();
        }
    });
    $('.chart-toggle').on('click', function () {
        $(this).attr('aria-pressed', $(this).attr('aria-pressed') === 'true' ? 'false' : 'true');
        if (shown) {
            REDRAW[$(this).closest('.chart-card').attr('id')]();
        }
    });
    load();
});
