// Shows only the calls of the chosen program in a form. A call <option>
// carries data-program; the <select name="call_id"> is filtered by the
// <select name="program_id"> of the same form. Without a program, every
// call is shown. The server checks the match again, this is only a help.
document.addEventListener('DOMContentLoaded', function () {
    var program = document.querySelector('select[name="program_id"]');
    var call = document.querySelector('select[name="call_id"]');
    if (!program || !call) {
        return;
    }
    function filter() {
        Array.prototype.forEach.call(call.options, function (option) {
            var wanted = option.getAttribute('data-program');
            var show = option.value === '' || program.value === '' || wanted === program.value;
            option.hidden = !show;
            option.disabled = !show;
        });
        if (call.selectedOptions.length && call.selectedOptions[0].disabled) {
            call.value = '';
        }
    }
    program.addEventListener('change', filter);
    filter();
});
