// The tabs of the analysis carry the filters written by the server. The
// filters change by Ajax afterwards: a tab then takes those of the address bar.
$(function () {
    $('#analysis-tabs').on('click', 'a', function () {
        var filters = new URLSearchParams(window.location.search);
        var target = new URLSearchParams(this.search);
        filters.delete('page');
        filters.set('controller', target.get('controller'));
        filters.set('action', target.get('action'));
        this.search = filters.toString();
    });
});
