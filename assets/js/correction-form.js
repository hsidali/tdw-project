// The correction form shows only the dates and the causes that go with the
// chosen state. The others are hidden, and disabled so that nothing is posted
// for them. Without JavaScript they all stay visible: the server ignores
// those the state has no use for.
$(function () {
    var $form = $('#correction-form');
    if (!$form.length) {
        return;
    }
    var $status = $form.find('#status');
    function update() {
        $form.find('[data-states]').each(function () {
            var shown = $(this).data('states').split(' ').indexOf($status.val()) !== -1;
            $(this).toggleClass('d-none', !shown).prop('disabled', !shown);
        });
    }
    $status.on('change', update);
    update();
});
