// A form with data-confirm="message" asks first, in the pop-up of
// ConfirmModalView. When it also has data-confirm-field="name" and
// data-confirm-value="x y", it asks only if that field, or the button
// pressed, has one of these values.
// A form with an empty required field, or a list of causes with none ticked,
// posts without asking: the server answers with its error, so nobody confirms
// an incomplete form. Without JavaScript the form simply posts.
$(function () {
    var $modal = $('#confirm-modal');
    if (!$modal.length) {
        return;
    }
    var modal = new bootstrap.Modal($modal[0]);
    var pending = null;
    var pressed = null;

    function incomplete($form) {
        var $causes = $form.find('[name="causes[]"]:visible');
        return $form.find('[required]:enabled').filter(function () { return $.trim(this.value) === ''; }).length > 0
            || ($causes.length > 0 && !$causes.is(':checked'));
    }
    function asks($form, button) {
        var field = $form.data('confirm-field');
        if (!field) {
            return true;
        }
        var value = button && button.name === field ? button.value : $form.find('[name="' + field + '"]').val();
        return String($form.data('confirm-value')).split(' ').indexOf(value) !== -1;
    }

    $(document).on('submit', 'form[data-confirm]', function (event) {
        var button = event.originalEvent ? event.originalEvent.submitter : null;
        if (incomplete($(this)) || !asks($(this), button)) {
            return;
        }
        event.preventDefault();
        pending = this;
        pressed = button;
        $('#confirm-message').text($(this).data('confirm'));
        modal.show();
    });
    $('#confirm-yes').on('click', function () {
        if (!pending) {
            return;
        }
        if (pressed && pressed.name) {
            // submit() leaves out the button that was pressed: its value goes in a hidden field.
            $('<input type="hidden">').attr('name', pressed.name).val(pressed.value).appendTo(pending);
        }
        pending.submit(); // the form's own method, which skips the handler above
    });
});
