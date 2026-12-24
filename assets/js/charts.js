// What the pages of charts (dashboard.js, analysis.js, partner-analysis.js) share: loading the JSON
// when the form changes, and drawing the chart cards (ChartCardView) with
// Chart.js. A page calls ChartCards.start(...) with the functions that draw it.
var ChartCards = (function ($) {
    // The colours of style.css, in the theme shown: one per thing counted, the same as the pills.
    var style = getComputedStyle(document.documentElement);
    function color(name) {
        return style.getPropertyValue('--' + name).trim();
    }
    var COLORS = {
        VIOLET: color('violet'), LILAC: color('lilac'), AMBER: color('amber'), GREEN: color('green'), RED: color('red'), BLUE: color('blue'),
        GREY: color('grey'), SLATE: color('slate'), TEAL: color('teal'), INK: color('ink'), MUTED: color('ink-2'), CARD: color('card')
    };
    var INK = COLORS.INK, MUTED = COLORS.MUTED, CARD = COLORS.CARD;
    var LONGEST = 10; // rows drawn; the table keeps them all
    var charts = {};

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 12.5;
    Chart.defaults.color = MUTED;
    Chart.defaults.borderColor = color('line');
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.plugins.legend.position = 'bottom';
    $.extend(Chart.defaults.plugins.legend.labels, { usePointStyle: true, pointStyle: 'circle', boxWidth: 7, boxHeight: 7, padding: 16 });
    $.extend(Chart.defaults.plugins.tooltip, { backgroundColor: INK, titleColor: CARD, bodyColor: CARD, padding: 10, cornerRadius: 8, usePointStyle: true, boxPadding: 5 });
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        Chart.defaults.animation = false;
    }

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
            $card.find('.chart-box').css('min-height', height);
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
                        borderColor: CARD, borderWidth: { right: 2 }, borderSkipped: false, maxBarThickness: 22,
                        borderRadius: { topRight: 5, bottomRight: 5 }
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

    // {draft: 2, ...} as rows of the table, in the order of the list.
    function named(list, counts) {
        return list.map(function (one) { return { label: one.label, count: counts[one.key] }; });
    }

    // A ring of the counts named in list, their total in the middle, and the
    // list beside it. unit: the thing counted, one and several.
    function shares(id, list, counts, unit) {
        var total = list.reduce(function (sum, one) { return sum + counts[one.key]; }, 0);
        var share = function (count) { return Math.round(100 * count / total) + ' %'; };
        draw(id, {
            type: 'doughnut',
            data: {
                labels: values(list, 'label'),
                datasets: [{
                    data: list.map(function (one) { return counts[one.key]; }),
                    backgroundColor: values(list, 'color'), borderColor: CARD, borderWidth: 3, borderRadius: 6, hoverOffset: 6
                }]
            },
            options: {
                cutout: '62%',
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
                    write(chart, total.toLocaleString('fr-FR'), x, y - 9, INK, 'center', '600 40px ' + Chart.defaults.font.family);
                    write(chart, unit[total > 1 ? 1 : 0], x, y + 20, MUTED, 'center', '14px ' + Chart.defaults.font.family);
                }
            }]
        }, [{ key: 'count', label: unit[1].charAt(0).toUpperCase() + unit[1].slice(1) }], named(list, counts));

        $('#' + id + ' .chart-legend').empty().append(total === 0 ? [] : list.map(function (one) {
            return $('<li>').append(
                $('<span class="dot">').css('background', one.color), $('<span>').text(one.label),
                $('<span class="count">').text(counts[one.key]), $('<span class="share">').text(share(counts[one.key]))
            );
        }));
    }

    function chosen(card, name) {
        return $('#' + card + ' [data-switch="' + name + '"] [aria-pressed="true"]').val();
    }

    function press($button) {
        $button.attr('aria-pressed', 'true').siblings().attr('aria-pressed', 'false');
    }

    // Writes each number in its card (StatCardView, RateCardView).
    function figures(numbers) {
        $('[data-figure]').each(function () {
            var key = $(this).data('figure');
            $(this).text(text(numbers[key], key));
        });
    }

    // Without an institution list (a manager) or with one chosen, comparing institutions or regions says nothing.
    function hideNational($form) {
        var $institution = $form.find('[name="institution"]');
        var national = $institution.length > 0 && $institution.val() === '';
        $('[data-national-only]').prop('hidden', !national).filter('[aria-pressed="true"][hidden]').each(function () {
            press($(this).siblings(':not([hidden])').first());
        });
    }

    // Asks for the parts of the page and gives them to show(answers), again at
    // each change of the form. The address bar follows, so reloading or sharing
    // the address shows the same page. parts: names of the data-*-url of the
    // form; redraw: card id => the function that draws it from the last answers.
    function start($form, parts, show, redraw) {
        var pending = [];
        var ready = false;

        function load() {
            pending.forEach(function (request) { request.abort(); });
            var choice = $form.find('select, input[type="date"]').serialize();
            pending = parts.map(function (part) {
                return $.getJSON($form.data(part + '-url') + '&' + choice);
            });
            $.when.apply($, pending)
                .done(function () {
                    // One list (data, status, xhr) per part, in order; there are always several parts.
                    var given = arguments, answers = {};
                    parts.forEach(function (part, i) { answers[part] = given[i][0]; });
                    $('#chart-error').prop('hidden', true);
                    ready = true;
                    hideNational($form);
                    show(answers);
                    $.each(redraw, function (id, draws) { draws(); });
                })
                .fail(function (xhr, status) {
                    if (status === 'parsererror') {
                        // A page instead of JSON means the session ended: reloading leads to the login page.
                        window.location.reload();
                    } else if (status !== 'abort') {
                        $('#chart-error').prop('hidden', false);
                    }
                });
        }

        function apply() {
            window.history.replaceState(null, '', 'index.php?' + $form.serialize());
            load();
        }

        function redrawCardOf(button) {
            if (ready) {
                redraw[$(button).closest('.chart-card').attr('id')]();
            }
        }

        $form.on('submit', function (event) {
            event.preventDefault();
            apply();
        });
        $form.on('change', 'select, input[type="date"]', apply);
        $('.chart-switch').on('click', 'button', function () {
            press($(this));
            redrawCardOf(this);
        });
        $('.chart-toggle').on('click', function () {
            $(this).attr('aria-pressed', $(this).attr('aria-pressed') === 'true' ? 'false' : 'true');
            redrawCardOf(this);
        });
        load();
    }

    return {
        COLORS: COLORS, start: start, figures: figures, text: text, write: write, values: values,
        draw: draw, ranking: ranking, named: named, shares: shares, chosen: chosen
    };
}(jQuery));
