// A list with filters (projects, help requests, feedback, partners, audit log): a filter, the search box or a page link asks the
// server (Ajax) for the results alone and puts them in place. The address bar
// follows, so reloading or sharing the address shows the same table.
$(function () {
    var $form = $('#table-filters');
    if (!$form.length) {
        return;
    }
    var $results = $('#table-results');
    var pending = null;
    var typing = null;

    // address: a full page address, such as index.php?controller=table&action=index&page=2
    function load(address) {
        if (pending) {
            pending.abort();
        }
        var query = address.split('?')[1].replace(/(^|&)(controller|action)=[^&]*/g, '');
        pending = $.get($form.data('results-url') + query)
            .done(function (html) {
                // A whole page instead of results means the session ended.
                if (html.indexOf('<!DOCTYPE') !== -1) {
                    window.location.reload();
                    return;
                }
                $results.html(html);
                window.history.replaceState(null, '', address);
            })
            .fail(function (xhr, status) {
                if (status !== 'abort') {
                    window.location.assign(address);
                }
            });
    }

    // A change of filter starts again from the first page.
    function apply() {
        clearTimeout(typing);
        load('index.php?' + $form.serialize());
    }

    $form.on('submit', function (event) {
        event.preventDefault();
        apply();
    });
    $form.on('change', 'select, input[type="date"], input[type="checkbox"]', apply);
    $form.on('input', 'input[name="q"]', function () {
        clearTimeout(typing);
        typing = setTimeout(apply, 300);
    });
    $results.on('click', 'a.page-link', function (event) {
        event.preventDefault();
        load($(this).attr('href'));
    });
});
