// The free text of the "Autre" failure cause is shown only while that cause
// is ticked, and disabled otherwise so that nothing is posted for it.
// Without JavaScript the text field stays visible.
$(function () {
    $('.cause-choice').has('input[name="other_text"]').each(function () {
        var $choice = $(this);
        var $box = $choice.find('input[name="causes[]"]');
        var $text = $choice.find('input[name="other_text"]');
        function update() {
            $text.toggleClass('d-none', !$box.prop('checked')).prop('disabled', !$box.prop('checked'));
        }
        $box.on('change', update);
        update();
    });
});
