// The decision form asks for failure causes only when the decision is
// "Refusé". The causes are hidden, and disabled so that none is posted, for
// any other choice. The server refuses causes on an acceptance anyway.
$(function () {
    var $outcome = $('#outcome');
    var $causes = $('#refusal-causes');
    if (!$outcome.length || !$causes.length) {
        return;
    }
    function update() {
        var refused = $outcome.val() === 'refused';
        $causes.toggleClass('d-none', !refused).prop('disabled', !refused);
    }
    $outcome.on('change', update);
    update();
});
