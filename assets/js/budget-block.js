// Shows the budget block of the project form only when the chosen program
// asks for a budget estimate. Each time the program changes, the server is
// asked (Ajax) and answers {"budget": true|false}. The server ignores a
// budget sent for any other program, this is only a help.
$(function () {
    var $block = $('#budget-block');
    var $program = $('select[name="program_id"]');
    if (!$block.length || !$program.length) {
        return;
    }
    $program.on('change', function () {
        $.getJSON($block.data('url'), { program_id: $program.val() }, function (answer) {
            $block.toggleClass('d-none', !answer.budget);
        });
    });
});
