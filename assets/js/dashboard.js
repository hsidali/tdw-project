// The dashboard: asks the server for the figures (JSON) and draws them with
// Chart.js, with the tools of charts.js.
$(function () {
    var $form = $('#dashboard-form');
    if (!$form.length) {
        return;
    }

    var C = ChartCards.COLORS;
    var write = ChartCards.write, values = ChartCards.values, draw = ChartCards.draw, ranking = ChartCards.ranking, named = ChartCards.named, chosen = ChartCards.chosen;

    // key: its name in the JSON.
    var EVENTS = [
        { key: 'intentions', label: 'Intentions', color: C.VIOLET },
        { key: 'submitted', label: 'Soumis', color: C.AMBER },
        { key: 'accepted', label: 'Acceptés', color: C.GREEN },
        { key: 'refused', label: 'Refusés', color: C.RED }
    ];
    // Where projects stand: each project is in exactly one, so they stack.
    var STANDING = [
        { key: 'accepted', label: 'Acceptés', color: C.GREEN },
        { key: 'refused', label: 'Refusés', color: C.RED },
        { key: 'pending', label: 'En attente', color: C.AMBER },
        { key: 'drafts', label: 'Jamais soumis', color: C.GREY }
    ];
    var RATES = [
        { key: 'conversion_rate', label: 'Taux de conversion', color: C.VIOLET },
        { key: 'acceptance_rate', label: 'Taux d\'acceptation', color: C.GREEN }
    ];
    var ALL = EVENTS.concat([{ key: 'pending', label: 'En attente' }, { key: 'drafts', label: 'Jamais soumis' }], RATES);
    var MEASURES = { states: STANDING, intentions: [EVENTS[0]], submitted: [EVENTS[1]] };
    var PARTNERS = [{ key: 'partners', label: 'Partenaires', color: C.TEAL }];
    var STATES = [
        { key: 'draft', label: 'Brouillon', color: C.GREY },
        { key: 'preparation', label: 'En préparation', color: C.SLATE },
        { key: 'submitted', label: 'Soumis', color: C.AMBER },
        { key: 'evaluation', label: 'En évaluation', color: C.BLUE },
        { key: 'accepted', label: 'Accepté', color: C.GREEN },
        { key: 'refused', label: 'Refusé', color: C.RED }
    ];
    var STAGES = [
        { key: 'intention', label: 'Intention', color: C.VIOLET },
        { key: 'draft', label: 'Brouillon', color: C.GREY },
        { key: 'preparation', label: 'Préparation', color: C.SLATE },
        { key: 'submitted', label: 'Soumis', color: C.AMBER },
        { key: 'decided', label: 'Décidé' }
    ];
    var shown = null; // the last answers of the server

    // Whether the form has chosen a year, and not this one: it is drawn paler.
    function paler(year) {
        var only = $form.find('[name="year"]').val();
        return only !== '' && only !== year;
    }

    // The same colour for every year, paler for those not chosen (#rrggbb, then its opacity).
    function byYear(color, rows) {
        return rows.map(function (row) { return color + (paler(row.label) ? '55' : 'ff'); });
    }

    // Beside each count, a small bar for each of the last six years.
    function smallYears(rows) {
        var last = rows.slice(-6);
        $('[data-years]').each(function () {
            var key = $(this).data('years'), most = Math.max.apply(null, values(last, key).concat(1));
            $(this).empty().append(last.map(function (row) {
                return $('<i>').css({ height: 100 * row[key] / most + '%', opacity: paler(row.label) ? 0.3 : 1 });
            })).attr('title', last.map(function (row) { return row.label + ' : ' + row[key]; }).join(', '));
        });
    }

    function years(rows) {
        draw('chart-years', {
            type: 'bar',
            data: {
                labels: values(rows, 'label'),
                datasets: EVENTS.map(function (one) {
                    return {
                        label: one.label, data: values(rows, one.key), borderRadius: 5, maxBarThickness: 34, categoryPercentage: 0.8, barPercentage: 0.9,
                        backgroundColor: byYear(one.color, rows)
                    };
                })
            },
            options: {
                layout: { padding: { top: 22 } },
                interaction: { mode: 'index', intersect: false },
                scales: { x: { grid: { display: false } }, y: { display: false, beginAtZero: true } },
                plugins: { legend: { labels: { generateLabels: function (chart) {
                    // The bars may be paler: the legend shows the full colours.
                    return Chart.defaults.plugins.legend.labels.generateLabels(chart).map(function (item) {
                        item.fillStyle = item.strokeStyle = EVENTS[item.datasetIndex].color;
                        return item;
                    });
                } } } }
            },
            plugins: [{
                id: 'barNumbers', // each number above its bar
                afterDatasetsDraw: function (chart) {
                    chart.data.datasets.forEach(function (dataset, i) {
                        chart.getDatasetMeta(i).data.forEach(function (bar, row) {
                            if (chart.isDatasetVisible(i)) {
                                write(chart, dataset.data[row].toLocaleString('fr-FR'), bar.x, bar.y - 10, C.INK, 'center');
                            }
                        });
                    });
                }
            }]
        }, ALL.slice(0, 6), rows);
    }

    // The two rates above this chart are its legend.
    function trend(rows) {
        draw('chart-trend', {
            type: 'line',
            data: {
                labels: values(rows, 'label'),
                datasets: RATES.map(function (rate) {
                    return {
                        label: rate.label, data: values(rows, rate.key),
                        borderColor: rate.color, backgroundColor: rate.color, borderWidth: 3, clip: false,
                        pointRadius: rows.map(function (row) { return paler(row.label) ? 5 : 7; }), pointHoverRadius: 8, pointBorderColor: C.CARD, pointBorderWidth: 2.5
                    };
                })
            },
            options: {
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { grid: { display: false }, offset: true },
                    y: { min: 0, max: 100, border: { display: false }, ticks: { stepSize: 50, callback: function (value) { return value + ' %'; } } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: function (item) { return item.dataset.label + ' : ' + ChartCards.text(item.raw, 'x_rate'); } } }
                }
            }
        }, RATES, rows);
    }

    // ---- The pipeline ------------------------------------------------------
    // The line of the project pages: one stop per stage, as large as the number
    // that reached it. After "Soumis" it forks to two ends, accepted and refused.
    // Chart.js draws the rails, as lines; the stops are drawn over them.

    // A piece of the line through these points [x, y], in a pale colour.
    function rail(points, color) {
        return {
            data: points.map(function (point) { return { x: point[0], y: point[1] }; }),
            borderColor: color + '80', borderWidth: 6, pointRadius: 0, cubicInterpolationMode: 'monotone'
        };
    }

    function pipeline(counts, accepted) {
        var refused = counts.decided - accepted;
        var most = Math.max.apply(null, STAGES.map(function (stage) { return counts[stage.key]; }));
        var before = STAGES.slice(0, 4); // the stages before the fork, at x = 0, 1, 2 and 3

        function drawStops(chart) {
            var ctx = chart.ctx, X = chart.scales.x, Y = chart.scales.y, phone = chart.width < 500;
            var largest = Math.min(68, 0.44 * (X.getPixelForValue(1) - X.getPixelForValue(0)));
            var family = 'px ' + Chart.defaults.font.family, name = '500 ' + (phone ? 11.5 : 15) + family;

            // The area of a stop, not its width, follows its number.
            function radius(count) {
                return Math.max(phone ? 13 : 18, largest * Math.sqrt(count / most));
            }

            function stop(x, y, count, color) {
                var r = radius(count);
                ctx.save();
                ctx.beginPath();
                ctx.arc(x, y, r, 0, 2 * Math.PI);
                ctx.fillStyle = C.CARD; // hides the rail
                ctx.fill();
                ctx.fillStyle = color + '30';
                ctx.fill();
                ctx.lineWidth = phone ? 3 : 5;
                ctx.strokeStyle = color;
                ctx.stroke();
                ctx.restore();
                write(chart, count.toLocaleString('fr-FR'), x, y + 1, C.INK, 'center', '600 ' + Math.max(phone ? 13 : 17, 0.6 * r) + family);
            }

            var middle = Y.getPixelForValue(0);
            before.forEach(function (stage, i) {
                stop(X.getPixelForValue(i), middle, counts[stage.key], stage.color);
                write(chart, stage.label, X.getPixelForValue(i), middle + largest + (phone ? 18 : 26), C.INK, 'center', name);
            });
            // side: 1 above the middle, -1 below. The name is beyond the stop.
            [[1, accepted, 'Acceptés', C.GREEN], [-1, refused, 'Refusés', C.RED]].forEach(function (end) {
                var side = end[0], count = end[1], x = X.getPixelForValue(4), y = Y.getPixelForValue(side);
                stop(x, y, count, end[3]);
                write(chart, end[2], x, y - side * (radius(count) + (phone ? 13 : 17)), C.INK, 'center', name);
            });
        }

        draw('chart-pipeline', {
            type: 'line',
            data: { datasets: [
                rail([[0, 0], [1, 0]], before[0].color),
                rail([[1, 0], [2, 0]], before[1].color),
                rail([[2, 0], [3, 0]], before[2].color),
                rail([[3, 0], [3.2, 0], [3.72, 1], [4, 1]], C.GREEN),
                rail([[3, 0], [3.2, 0], [3.72, -1], [4, -1]], C.RED)
            ] },
            options: {
                events: [], // nothing to point at: every number is written
                scales: { x: { type: 'linear', min: -0.45, max: 4.45, display: false }, y: { min: -2.2, max: 2.2, display: false } },
                plugins: { legend: { display: false } }
            },
            plugins: [{ id: 'stops', afterDatasetsDraw: drawStops }]
        }, [{ key: 'count', label: 'Nombre' }], named(STAGES, counts).concat([
            { label: 'dont acceptés', count: accepted }, { label: 'dont refusés', count: refused }
        ]), 340);
    }

    function breakdown() {
        ranking('chart-breakdown', shown.breakdowns[chosen('chart-breakdown', 'group')], MEASURES[chosen('chart-breakdown', 'measure')], ALL);
    }

    function partners() {
        ranking('chart-partners', shown.partners[chosen('chart-partners', 'group')], PARTNERS, PARTNERS);
    }

    // The function that draws each card again, for its buttons.
    var REDRAW = {
        'chart-pipeline': function () { pipeline(shown.figures.funnel, shown.figures.states.accepted); },
        'chart-states': function () { ChartCards.shares('chart-states', STATES, shown.figures.states, ['projet', 'projets']); },
        'chart-years': function () { years(shown.breakdowns.years); },
        'chart-trend': function () { trend(shown.breakdowns.years); },
        'chart-breakdown': breakdown,
        'chart-partners': partners
    };

    function show(answers) {
        shown = answers;
        ChartCards.figures(shown.figures);
        smallYears(shown.breakdowns.years);
    }

    ChartCards.start($form, ['figures', 'breakdowns', 'partners'], show, REDRAW);
});
