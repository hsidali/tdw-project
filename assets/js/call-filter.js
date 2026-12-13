// Shows only the calls of the chosen program in a form. A call <option>
// carries data-program; the <select name="call_id"> is filtered by the
// <select name="program_id"> of the same form. Without a program, every
// call is shown. The server checks the match again, this is only a help.
$(function () {
    var $program = $('select[name="program_id"]');
    var $call = $('select[name="call_id"]');
    if (!$program.length || !$call.length) {
        return;
    }
    function filter() {
        var program = $program.val();
        $call.find('option').each(function () {
            var show = this.value === '' || program === '' || $(this).data('program') === Number(program);
            $(this).prop('hidden', !show).prop('disabled', !show);
        });
        if ($call.find('option:selected').prop('disabled')) {
            $call.val('');
        }
    }
    $program.on('change', filter);
    filter();
});
