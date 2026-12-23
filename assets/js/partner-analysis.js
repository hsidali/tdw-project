// The cards and charts of the partner analysis, drawn with charts.js. The
// ranking under them follows the same form through table-filters.js.
$(function () {
    var C = ChartCards.COLORS;
    // The server counts all, submitted and accepted, each inside the one
    // before. A bar is cut into parts that do not overlap; the table keeps the counts.
    var PARTS = [
        { key: 'accepted', label: 'Projet accepté', color: C.GREEN },
        { key: 'not_accepted', label: 'Soumis, non accepté', color: C.AMBER },
        { key: 'unsubmitted', label: 'Non soumis', color: C.GREY }
    ];
    var COUNTS = [
        { key: 'total', label: 'Toutes' },
        { key: 'submitted', label: 'Soumises' },
        { key: 'accepted', label: 'Acceptées' }
    ];
    var shown = null;

    function places(name) {
        var rows = shown.places[name].map(function (row) {
            return $.extend({ not_accepted: row.submitted - row.accepted, unsubmitted: row.total - row.submitted }, row);
        });
        ChartCards.ranking('chart-' + name, rows, PARTS, COUNTS);
    }

    ChartCards.start($('#table-filters'), ['figures', 'places'], function (answers) {
        shown = answers;
        ChartCards.figures(shown.figures);
    }, {
        'chart-continents': function () { places('continents'); },
        'chart-countries': function () { places('countries'); }
    });
});
