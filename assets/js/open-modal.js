// A pop-up carrying data-open is shown as soon as the page loads: the server
// uses it to bring a pop-up back with its error after a refused submission.
$(function () {
    $('.modal[data-open]').each(function () {
        new bootstrap.Modal(this).show();
    });
});
