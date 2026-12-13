// A form with data-confirm="message" asks first, in the pop-up of
// ConfirmModalView. Without JavaScript the form simply posts.
$(function () {
    var $modal = $('#confirm-modal');
    if (!$modal.length) {
        return;
    }
    var modal = new bootstrap.Modal($modal[0]);
    var pending = null;

    $(document).on('submit', 'form[data-confirm]', function (event) {
        event.preventDefault();
        pending = this;
        $('#confirm-message').text($(this).data('confirm'));
        modal.show();
    });
    $('#confirm-yes').on('click', function () {
        if (pending) {
            pending.submit(); // the form's own method, which skips the handler above
        }
    });
});
