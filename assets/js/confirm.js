// A form with data-confirm="message" asks first, in the pop-up of
// ConfirmModalView. When it also has data-confirm-field="name" and
// data-confirm-value="x", it asks only if that field has that value.
// A form with an empty required field posts without asking: the server
// answers with its error, so nobody confirms an incomplete form.
// Without JavaScript the form simply posts.
$(function () {
    var $modal = $('#confirm-modal');
    if (!$modal.length) {
        return;
    }
    var modal = new bootstrap.Modal($modal[0]);
    var pending = null;

    $(document).on('submit', 'form[data-confirm]', function (event) {
        var field = $(this).data('confirm-field');
        var incomplete = $(this).find('[required]').filter(function () { return $.trim(this.value) === ''; }).length > 0;
        if (incomplete || (field && $(this).find('[name="' + field + '"]').val() !== String($(this).data('confirm-value')))) {
            return;
        }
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
