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
    var PARTNERS = [{ key: 'partners', label: 'Partenaires', color: C.BRAND }];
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
        { key: 'draft', label: 'Brouillon', color: '#8cc4a8' },
        { key: 'preparation', label: 'Préparation', color: '#4f9f79' },
        { key: 'submitted', label: 'Soumis', color: '#1f855a' },
        { key: 'decided', label: 'Décidé', color: '#0a6a42' }
    ];
    var shown = null; // the last answers of the server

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
                        pointRadius: 5, pointHoverRadius: 7, pointBorderColor: C.CARD, pointBorderWidth: 2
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
                    tooltip: { callbacks: { label: function (item) { return item.dataset.label + ' : ' + ChartCards.text(item.raw, 'x_rate'); } } }
                }
            }
        }, RATES, rows);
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
                scales: { x: { display: false }, y: { grid: { display: false }, border: { display: false }, ticks: { color: C.INK } } },
                plugins: { legend: { display: false }, tooltip: { enabled: false } }
            },
            plugins: [{
                id: 'stageNumbers',
                afterDatasetsDraw: function (chart) {
                    chart.getDatasetMeta(0).data.forEach(function (bar, i) {
                        var half = Math.abs(bar.width) / 2, middle = chart.scales.x.getPixelForValue(0), inside = half > 22;
                        // Too narrow for its number, or too light for white: the number is dark.
                        write(chart, counts[STAGES[i].key].toLocaleString('fr-FR'), inside ? middle : middle + half + 8, bar.y,
                            inside ? (STAGES[i].key === 'draft' ? '#0f1720' : '#fff') : C.INK, inside ? 'center' : 'left', '600 15px ' + Chart.defaults.font.family);
                    });
                }
            }]
        }, [{ key: 'count', label: 'Nombre' }], named(STAGES, counts));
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
        'chart-states': function () { ChartCards.shares('chart-states', STATES, shown.figures.states, ['projet', 'projets']); },
        'chart-years': function () { years(shown.breakdowns.years); },
        'chart-trend': function () { trend(shown.breakdowns.years); },
        'chart-breakdown': breakdown,
        'chart-partners': partners
    };

    function show(answers) {
        shown = answers;
        ChartCards.figures(shown.figures);
        $('[data-rate-bar]').each(function () {
            $(this).css('width', (shown.figures[$(this).data('rate-bar')] || 0) + '%');
        });
    }

    ChartCards.start($form, ['figures', 'breakdowns', 'partners'], show, REDRAW);
});
