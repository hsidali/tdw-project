// The charts of the failure and help-need analysis: ranked causes, causes
// compared by program or institution, help needs. Drawn with charts.js.
$(function () {
    var $form = $('#analysis-form');
    if (!$form.length) {
        return;
    }
    var C = ChartCards.COLORS;
    var CONTEXTS = { abandonment: C.VIOLET, non_submission: C.SLATE, refusal: C.RED };
    var INTENTIONS = [
        { key: 'abandonment', label: 'Abandonnées, avec cause', color: C.VIOLET },
        { key: 'archived_without_reason', label: 'Archivées sans motif', color: '#b9a8f2' }
    ];
    var STATUSES = [
        { key: 'open', label: 'Ouverte', color: C.AMBER },
        { key: 'contacted', label: 'Contactée', color: C.BLUE },
        { key: 'closed', label: 'Clôturée', color: C.GREY }
    ];
    var TOTAL = { key: 'total', label: 'Total' };
    // One colour per cause, in the order of the list: a filter never changes it.
    // The order keeps neighbours apart for colour-blind readers. "Other", and
    // any cause past the last colour, share the grey.
    var CAUSE_COLORS = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17', '#6a4ce2', '#ec4647'];
    var shown = null;

    function causeRanking(context) {
        var count = [{ key: 'count', label: 'Cas', color: CONTEXTS[context] }];
        ChartCards.ranking('chart-' + context, shown.causes.rankings[context], count, count);
    }

    function comparison() {
        var causes = shown.comparisons.causes;
        var groups = shown.comparisons[ChartCards.chosen('chart-comparison', 'group')][ChartCards.chosen('chart-comparison', 'context')];
        var coloured = causes.filter(function (cause, i) { return !cause.is_other && i < CAUSE_COLORS.length; });
        var rest = causes.filter(function (cause) { return coloured.indexOf(cause) === -1; });

        // Each group as one flat row: a number per cause (c1, c2...), and the grey ones together.
        var rows = groups.map(function (group) {
            var row = { label: group.label, total: group.total, rest: 0 };
            causes.forEach(function (cause) { row['c' + cause.id] = group.causes[cause.id] || 0; });
            rest.forEach(function (cause) { row.rest += row['c' + cause.id]; });
            return row;
        });
        var series = coloured.map(function (cause, i) { return { key: 'c' + cause.id, label: cause.label, color: CAUSE_COLORS[i] }; })
            .concat([{ key: 'rest', label: 'Autres causes', color: C.GREY }])
            .filter(function (one) { return rows.some(function (row) { return row[one.key] > 0; }); });
        var columns = causes.map(function (cause) { return { key: 'c' + cause.id, label: cause.label }; }).concat([TOTAL]);
        ChartCards.ranking('chart-comparison', rows, series, columns);
    }

    ChartCards.start($form, ['causes', 'comparisons', 'needs'], function (answers) {
        shown = answers;
        ChartCards.figures(shown.causes.cases);
    }, {
        'chart-abandonment': function () { causeRanking('abandonment'); },
        'chart-non_submission': function () { causeRanking('non_submission'); },
        'chart-refusal': function () { causeRanking('refusal'); },
        'chart-intentions': function () { ChartCards.shares('chart-intentions', INTENTIONS, shown.causes.cases, ['intention', 'intentions']); },
        'chart-comparison': comparison,
        'chart-needs': function () { ChartCards.ranking('chart-needs', shown.needs.needs, STATUSES, STATUSES.concat([TOTAL])); }
    });
});
