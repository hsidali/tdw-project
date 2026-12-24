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
    // A stream from left to right, as thick at each stage as the number that
    // reached it. After "Soumis" it parts in two: the accepted, the refused.
    // Chart.js draws it as lines: two for each piece, its bottom and its top,
    // with the space between them filled.

    var FLAT = 0.25; // the stream stays level this far on each side of a stage

    // stops: the stages this piece goes through, each { x, top, bottom }.
    function piece(stops, color) {
        return ['bottom', 'top'].map(function (side) {
            var points = [];
            stops.forEach(function (stop) {
                points.push({ x: stop.x - FLAT, y: stop[side] }, { x: stop.x + FLAT, y: stop[side] });
            });
            return {
                data: points, backgroundColor: color, borderWidth: 0, pointRadius: 0, cubicInterpolationMode: 'monotone',
                fill: side === 'top' ? '-1' : false // down to the line before it, the bottom
            };
        });
    }

    // A number in a pill of the colour of the card, like a stop on a line. half: half its height.
    function pill(chart, number, x, y, half) {
        var ctx = chart.ctx, words = number.toLocaleString('fr-FR'), font = '600 ' + half + 'px ' + Chart.defaults.font.family;
        ctx.save();
        ctx.font = font;
        var width = Math.max(2 * half, ctx.measureText(words).width + half);
        ctx.fillStyle = C.CARD;
        ctx.beginPath();
        ctx.roundRect(x - width / 2, y - half, width, 2 * half, half);
        ctx.fill();
        ctx.restore();
        write(chart, words, x, y + 1, C.INK, 'center', font);
    }

    function pipeline(counts, accepted) {
        var most = Math.max.apply(null, STAGES.map(function (stage) { return counts[stage.key]; }));
        var refused = counts.decided - accepted, gap = most * 0.12; // on each side of the middle, between the two branches
        var stops = STAGES.map(function (stage, x) { return { x: x, top: counts[stage.key] / 2, bottom: -counts[stage.key] / 2 }; });
        var submitted = stops[3];
        // Where the submitted part: in proportion to the decisions.
        var cut = submitted.top - counts.submitted * (counts.decided ? accepted / counts.decided : 0.5);
        var up = { x: 4, top: gap + accepted, bottom: gap }, down = { x: 4, top: -gap, bottom: -gap - refused };
        var edge = Math.max(most / 2, up.top, -down.bottom);

        // The first piece is drawn last, over the others.
        var pieces = [
            piece([submitted], STAGES[3].color),
            piece([{ x: 3, top: submitted.top, bottom: cut }, up], C.GREEN),
            piece([{ x: 3, top: cut, bottom: submitted.bottom }, down], C.RED),
            piece([stops[2], submitted], STAGES[2].color),
            piece([stops[1], stops[2]], STAGES[1].color),
            piece([stops[0], stops[1]], STAGES[0].color)
        ];
        draw('chart-pipeline', {
            type: 'line',
            data: { datasets: [].concat.apply([], pieces) },
            options: {
                events: [], // nothing to point at: every number is written
                layout: { padding: { top: 40, bottom: 20 } },
                scales: { x: { type: 'linear', min: -0.4, max: 4.4, display: false }, y: { min: -edge, max: edge, display: false } },
                plugins: { legend: { display: false } }
            },
            plugins: [{
                id: 'stops',
                afterDatasetsDraw: function (chart) {
                    var phone = chart.width < 500, half = phone ? 13 : 17;
                    var font = (phone ? '11.5px ' : '14px ') + Chart.defaults.font.family;
                    var x = function (stage) { return chart.scales.x.getPixelForValue(stage); };
                    var y = function (value) { return chart.scales.y.getPixelForValue(value); };
                    STAGES.forEach(function (stage, i) {
                        write(chart, stage.label, x(i), 12, C.INK, 'center', '600 ' + font);
                        if (stage.key !== 'decided') {
                            pill(chart, counts[stage.key], x(i), y(0), half);
                        }
                    });
                    var middleUp = y((up.top + up.bottom) / 2), middleDown = y((down.top + down.bottom) / 2);
                    pill(chart, accepted, x(4), middleUp, half);
                    pill(chart, refused, x(4), middleDown, half);
                    // Outside the branch, or outside the pill when the branch is thinner.
                    write(chart, 'Acceptés', x(4), Math.min(y(up.top), middleUp - half) - 11, C.MUTED, 'center', font);
                    write(chart, 'Refusés', x(4), Math.max(y(down.bottom), middleDown + half) + 11, C.MUTED, 'center', font);
                }
            }]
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
