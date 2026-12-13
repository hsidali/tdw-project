// Search-as-you-type on the project's partners page: each time the name or
// the country changes, the server is asked (Ajax) for matching partners and
// answers a JSON list. Clicking a match chooses it (its id goes in the hidden
// field). Typing again forgets the choice.
$(function () {
    var $form = $('#partner-add');
    if (!$form.length) {
        return;
    }
    var $q = $form.find('input[name="q"]');
    var $id = $form.find('input[name="partner_id"]');
    var $country = $form.find('select[name="country_id"]');
    var $list = $('#partner-matches');
    var $note = $('#partner-chosen');

    function search() {
        $id.val('');
        $.getJSON($form.data('url'), { q: $q.val(), country_id: $country.val() }, function (matches) {
            $list.empty();
            $.each(matches, function (_, m) {
                var $item = $('<button type="button" class="list-group-item list-group-item-action"></button>')
                    .text(m.name + ' (' + m.city + ', ' + m.country + ')')
                    .on('click', function () {
                        $id.val(m.id);
                        $q.val(m.name);
                        $note.text('Partenaire choisi : ' + m.name + '.');
                        $list.empty();
                    });
                $list.append($('<li class="list-group-item p-0"></li>').append($item));
            });
            if ($q.val() !== '') {
                $note.text(matches.length ? 'Choisissez un partenaire dans la liste.' : 'Aucun partenaire trouvé : créez-le ci-dessous.');
            }
        });
    }
    $q.on('input', search);
    $country.on('change', function () { if ($q.val() !== '') { search(); } });
});
