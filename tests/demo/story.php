<?php
/**
 * The demo story: ten holders of six institutions, from January 2024 to
 * December 2026. The people and their projects are invented; the institutions,
 * the programs and the partners are real. build.php turns it into the demo
 * data of sql/seed.sql.
 */
declare(strict_types=1);

use Tests\Demo\DemoStory;

return function (DemoStory $s, PDO $db): void {
    // -----------------------------------------------------------------
    // Accounts
    // -----------------------------------------------------------------
    foreach ([['h.saidi', 'Hakim Saïdi', 2], ['d.merabet', 'Djamila Merabet', 7], ['z.belhadj', 'Zohra Belhadj', 12]] as [$username, $name, $institution]) {
        $s->request('2024-01-09', 'admin', 'account/new', ['role' => 'manager', 'institution_id' => (string) $institution, 'username' => $username,
            'email' => "$username@tdw.local", 'full_name' => $name, 'password' => DemoStory::PASSWORD]);
    }
    // Where the manager validates the accounts, the approval comes the next day.
    foreach ([
        ['2024-01-15', 'l.cherif', 'Lina Chérif', 1, 'manager'],
        ['2024-01-16', 'y.hamidi', 'Yacine Hamidi', 2, 'h.saidi'],
        ['2024-01-21', 's.mansouri', 'Sofiane Mansouri', 7, 'd.merabet'],
        ['2024-01-22', 'f.ouali', 'Farida Ouali', 12, 'z.belhadj'],
        ['2024-09-15', 'i.zerrouki', 'Imène Zerrouki', 7, 'd.merabet'],
        ['2024-09-17', 'k.bensalem', 'Khaled Bensalem', 8, null],
        ['2024-10-06', 'm.tahri', 'Mourad Tahri', 12, 'z.belhadj'],
        ['2025-01-12', 'r.belkacem', 'Rania Belkacem', 2, 'h.saidi'],
        ['2025-01-14', 'n.slimani', 'Nassim Slimani', 11, null],
        ['2025-03-09', 't.guerfi', 'Tarek Guerfi', 7, 'd.merabet'],
    ] as [$day, $username, $name, $institution, $manager]) {
        $s->signUp($day, $username, $name, $institution);
        if ($manager !== null) {
            $s->moderate((new DateTimeImmutable($day))->modify('+1 day')->format('Y-m-d'), $manager, 'manager/approve', $username);
        }
    }
    $s->moderate('2026-02-15', 'd.merabet', 'manager/suspend', 't.guerfi');
    $s->signUp('2025-10-12', 'w.kaci', 'Walid Kaci', 1);
    $s->moderate('2025-10-13', 'manager', 'manager/reject', 'w.kaci', ['reason' => "Vous êtes étudiant : seuls les enseignants et les personnels de l'école déclarent des projets."]);
    $s->signUp('2026-03-10', 'a.rahal', 'Assia Rahal', 14, confirms: false); // deleted at the next sign-up
    $s->signUp('2026-12-20', 'h.larbi', 'Hichem Larbi', 1); // waits for the manager: approved during the demo
    $s->on('2026-12-02', fn() => $s->send(null, 'POST', 'auth/login', [], ['username' => 'user', 'password' => 'User'], mustSucceed: false));
    $s->on('2026-12-13', fn() => $s->send(null, 'POST', 'auth/login', [], ['username' => 't.guerfi', 'password' => DemoStory::PASSWORD], mustSucceed: false));

    // -----------------------------------------------------------------
    // The calls of the past years, and a duplicate deleted by the admin
    // -----------------------------------------------------------------
    foreach ([
        ['2024-01-10', 'KA171', 'Erasmus+ KA171 : appel 2024', 2024, '2023-11-28', '2024-02-20', '2024-07-31', "Projets de mobilité de crédits démarrant à l'automne 2024."],
        ['2024-01-10', 'PHC Tassili', 'PHC Tassili : appel 2024', 2024, '2023-10-02', '2024-03-31', '2024-07-01', 'Projets de coopération algéro-française sur trois ans.'],
        ['2024-01-10', 'PRFU', 'PRFU : campagne 2024', 2024, '2024-01-15', '2024-06-30', '2024-10-31', 'Campagne annuelle 2024.'],
        ['2024-11-20', 'KA171', 'Erasmus+ KA171 : appel 2025', 2025, '2024-11-19', '2025-02-19', '2025-07-31', "Projets de mobilité de crédits démarrant à l'automne 2025."],
        ['2024-11-20', 'PHC Tassili', 'PHC Tassili : appel 2025', 2025, '2024-10-01', '2025-03-31', '2025-07-01', 'Projets de coopération algéro-française sur trois ans.'],
        ['2025-01-15', 'PRFU', 'PRFU : campagne 2025', 2025, '2025-01-15', '2025-06-30', '2025-10-31', 'Campagne annuelle 2025.'],
        ['2025-01-15', 'HE', 'Horizon Europe : climat et énergie 2025', 2025, '2025-05-06', '2025-09-16', '2026-02-28', 'Appels du cluster 5 ouverts aux équipes algériennes en consortium.'],
        ['2025-11-18', 'EMJM', 'Erasmus Mundus : masters conjoints 2026', 2026, '2025-11-13', '2026-02-12', '2026-07-15', 'Nouveaux masters conjoints et mesures de conception.'],
    ] as [$day, $program, $title, $year, $opens, $deadline, $results, $description]) {
        $s->on($day, fn() => $s->request($day, 'admin', 'reference/new', ['program_id' => (string) $db->query('SELECT `id` FROM `funding_program` WHERE `acronym` = ' . $db->quote($program))->fetchColumn(),
            'title' => $title, 'year' => (string) $year, 'opens_at' => $opens, 'deadline' => $deadline, 'results_expected_at' => $results, 'description' => $description], ['table' => 'call']));
    }
    $s->request('2026-12-08', 'h.saidi', 'call/new', ['program_id' => '6', 'title' => 'PNR : hydrogène vert, appel complémentaire', 'year' => '2027', 'opens_at' => '2026-12-01', 'deadline' => '2027-03-15']);
    $db->exec('UPDATE `call` SET `deleted_at` = NULL, `deleted_by` = NULL WHERE `id` = 11');
    $s->on('2026-12-01', function () use ($s, $db): void {
        $s->request('2026-12-01', 'admin', 'reference/delete', [], ['table' => 'call', 'id' => '11']);
    });

    // -----------------------------------------------------------------
    // Intentions
    // -----------------------------------------------------------------
    $s->intention('Corpus et traduction du tamazight', 'user', '2024-02-05', ['idea' => "Réunir des textes en tamazight et leurs traductions pour entraîner un premier traducteur automatique.", 'scope' => 'national', 'type' => 'Recherche'], [
        ['2024-02-06', 'help', ['finding_call', "Quel programme national finance la constitution d'un corpus de textes ?", ['manager', 'contacted', 'Rendez-vous pris avec le vice-rectorat chargé de la recherche.'], ['manager', 'closed', 'Orienté vers la campagne PRFU 2024.']]],
    ]);
    $s->intention("Cellules solaires adaptées à la chaleur et au sable", 'y.hamidi', '2024-02-07', ['idea' => 'Trouver une équipe française pour tester de nouvelles cellules solaires dans les conditions du Sud algérien.', 'scope' => 'international', 'type' => 'Recherche', 'program' => 'PHC Tassili']);
    $s->intention('Produire du bioéthanol avec les dattes non vendues', 's.mansouri', '2024-03-03', ['idea' => 'Une part importante de la récolte de dattes est déclassée : elle pourrait servir à produire du bioéthanol.', 'scope' => 'national', 'type' => 'Recherche']);
    $s->intention('Jeu sérieux pour apprendre la langue des signes algérienne', 'l.cherif', '2024-04-14', ['idea' => "Un jeu sur téléphone pour apprendre les bases de la langue des signes algérienne, avec une association de personnes sourdes.", 'type' => 'Formation'], [
        ['2024-04-16', 'help', ['finding_partners', "Je cherche une équipe qui a déjà filmé la langue des signes algérienne.", ['manager', 'contacted', "Deux associations d'Alger ont été contactées."]]],
        ['2024-10-20', 'abandon', [['partners', 'budget'], '', "Aucune équipe de linguistes n'a pu s'engager."]],
        ['2025-01-19', 'archive', []],
    ]);
    $s->intention("Laboratoire commun d'intelligence artificielle", 'user', '2024-05-12', ['idea' => "Partager des serveurs de calcul entre les écoles supérieures d'Alger.", 'type' => 'Coopération'], [['2025-03-16', 'archive', []]]);
    $s->intention('Toitures solaires partagées à Bab Ezzouar', 'y.hamidi', '2024-09-22', ['idea' => "Équiper les toits du campus de panneaux solaires dont l'électricité serait partagée avec le quartier.", 'scope' => 'national'], [
        ['2025-02-16', 'abandon', [['budget', 'other'], "Pas de cadre légal pour revendre l'électricité produite", "L'installation coûte trop cher sans revente."]],
    ]);
    $s->intention('Échanges en photonique avec les universités suédoises', 'k.bensalem', '2024-10-08', ['idea' => "Envoyer nos doctorants dans les laboratoires d'optique suédois et accueillir leurs enseignants à Sétif.", 'scope' => 'international', 'type' => 'Mobilité', 'program' => 'KA171'], [
        ['2024-10-09', 'help', ['finding_partners', "Comment approcher les bureaux des relations internationales des universités suédoises ?"]],
    ]);
    $s->intention('Caméra infrarouge à bas coût pour les agriculteurs', 'k.bensalem', '2024-11-17', ['idea' => 'Une caméra simple qui repère les fuites des réseaux de goutte-à-goutte.', 'type' => 'Recherche'], [['2025-06-22', 'archive', []]]);
    $s->intention('Prévoir la demande en électricité pendant les canicules', 'l.cherif', '2024-12-04', ['idea' => 'Utiliser les données de consommation et la météo pour prévoir les pics de demande.', 'scope' => 'international', 'type' => 'Recherche']);
    $s->intention('Mieux partager la nappe du Sahara septentrional', 'n.slimani', '2025-01-20', ['idea' => "Mesurer les prélèvements d'eau autour de Ouargla et proposer des règles de partage aux agriculteurs.", 'scope' => 'national', 'type' => 'Recherche', 'program' => 'PRFU']);
    $s->intention('Plastiques sur les plages oranaises', 'f.ouali', '2025-02-03', ['idea' => "Compter les microplastiques des plages d'Oran et comprendre d'où ils viennent.", 'scope' => 'international', 'type' => 'Recherche'], [
        ['2025-02-04', 'help', ['finding_partners', "Il me faut un coordinateur européen qui connaît Horizon Europe.", ['z.belhadj', 'contacted', "L'Université de Lisbonne, partenaire de la mobilité 2024, est intéressée."], ['z.belhadj', 'closed', 'Lisbonne accepte de coordonner le consortium.']]],
    ]);
    $s->intention('Composter les déchets des marchés de gros', 's.mansouri', '2025-02-23', ['idea' => 'Transformer en compost les déchets du marché de gros de Constantine.', 'scope' => 'national'], [
        ['2025-08-24', 'abandon', [['deadlines', 'partners'], '', "La commune n'a pas répondu à temps pour la campagne."]],
    ]);
    $s->intention("École d'été de plongée scientifique", 'f.ouali', '2025-04-13', ['idea' => 'Former chaque été vingt étudiants de Master à la plongée scientifique.', 'type' => 'Formation'], [
        ['2025-11-16', 'abandon', [['partners', 'eligibility'], '', 'Aucun centre de plongée agréé pour encadrer des étudiants.']],
    ]);
    $s->intention("Collection nationale de bactéries d'intérêt médical", 'r.belkacem', '2025-05-11', ['idea' => 'Conserver et partager les souches isolées dans les hôpitaux.', 'scope' => 'national', 'type' => 'Recherche'], [['2026-01-18', 'archive', []]]);
    $s->intention('Suivre les virus transmis par les moustiques', 'r.belkacem', '2025-09-28', ['idea' => 'Repérer tôt la dengue et le virus du Nil occidental en analysant les moustiques capturés.', 'scope' => 'international', 'type' => 'Recherche', 'program' => 'HE']);
    $s->intention('Stations de recharge solaires pour tracteurs électriques', 'm.tahri', '2025-10-12', ['idea' => 'Recharger de petits tracteurs électriques loin du réseau.', 'scope' => 'national'], [
        ['2026-05-10', 'abandon', [['partners', 'eligibility'], '', "L'industriel pressenti ne peut pas être bénéficiaire du programme."]],
    ]);
    $s->intention('Briques en terre et palmes pour les ksour', 'n.slimani', '2025-11-09', ['idea' => 'Des briques isolantes à base de terre crue et de fibres de palmier pour restaurer les ksour.', 'type' => 'Recherche'], [['2026-08-30', 'archive', []]]);
    $s->intention('Covoiturage entre universités', 'user', '2026-01-18', ['idea' => 'Une application de covoiturage réservée aux étudiants et aux personnels des établissements.', 'scope' => 'national'], [
        ['2026-06-07', 'abandon', [['other', 'partners'], 'Une entreprise propose déjà ce service', 'Le besoin est couvert depuis le printemps.']],
    ]);
    $s->intention("Exposition itinérante sur l'archéologie de l'Est algérien", 'i.zerrouki', '2026-03-15', ['idea' => 'Une exposition qui voyage entre les universités, avec des objets reproduits en trois dimensions.', 'type' => 'Coopération'], [
        ['2026-09-20', 'abandon', [['budget', 'partners'], '', 'Le transport et les assurances dépassent tous les plafonds.']],
    ]);
    $s->intention("Prévenir les baigneurs de l'arrivée des méduses", 'f.ouali', '2026-05-17', ['idea' => 'Les pêcheurs voient les méduses avant tout le monde : leurs observations pourraient alerter les communes.', 'scope' => 'national', 'type' => 'Coopération']);
    $s->intention('Former des spécialistes des données de santé', 'user', '2026-10-11', ['idea' => 'Un Master commun avec des universités européennes, entre informatique et médecine.', 'scope' => 'international', 'type' => 'Formation', 'program' => 'EMJM'], [
        ['2026-10-12', 'help', ['writing_application', "Je n'ai jamais rédigé de dossier Erasmus Mundus : par quoi commencer ?", ['manager', 'contacted', 'Mise en contact avec une équipe qui a déposé un dossier en 2026.']]],
    ]);
    $s->intention('Réutiliser les eaux grises des résidences universitaires', 'y.hamidi', '2026-10-25', ['idea' => 'Filtrer les eaux des douches pour arroser les espaces verts des résidences.', 'scope' => 'national', 'type' => 'Recherche'], [
        ['2026-10-26', 'help', ['budget', 'Comment estimer le coût d\'une installation pilote ?']],
    ]);
    $s->intention('Numériser les plans anciens de Constantine', 'i.zerrouki', '2026-11-08', ['idea' => 'Rassembler et mettre en ligne les plans de la vieille ville conservés dans plusieurs services.', 'type' => 'Coopération'], [
        ['2026-11-09', 'help', ['finding_call', "Existe-t-il un appel ouvert pour le patrimoine ?", ['d.merabet', 'contacted', 'Recherche en cours auprès du ministère de la Culture.']]],
    ]);
    $s->intention('Refroidir les serres sans électricité', 'm.tahri', '2026-11-22', ['idea' => "Des serres refroidies par l'évaporation de l'eau et le vent.", 'scope' => 'national', 'type' => 'Recherche', 'program' => 'PNR']);
    $s->intention('Observatoire des compétences numériques des étudiants', 'user', '2026-12-02', ['idea' => "Mesurer chaque année les compétences numériques des étudiants, pour adapter les cours de première année.", 'scope' => 'national'], [
        ['2026-12-03', 'help', ['finding_call', "Je ne sais pas si cette idée relève du PRFU ou d'un autre programme."]],
    ]);

    // -----------------------------------------------------------------
    // Projects: École nationale Supérieure d'Informatique (ESI)
    // -----------------------------------------------------------------
    $s->project("Traduction automatique du tamazight vers l'arabe et le français", 'user', '2024-03-12', 'draft', ['intention' => 'Corpus et traduction du tamazight',
        'summary' => 'Constituer un corpus aligné de 200 000 phrases et entraîner un modèle de traduction ouvert.', 'scope' => 'national', 'type' => 'Recherche', 'call' => 'PRFU : campagne 2024',
        'estimated_budget' => '3200000', 'currency' => 'DZD', 'start_date' => '2025-01-01', 'end_date' => '2028-12-31', 'team_note' => 'Trois enseignants-chercheurs et deux doctorants.'],
        ['CERIST (centre de recherche en information scientifique et technique)' => 'partner'], [
        ['2024-04-08', 'declare', 'preparation'],
        ['2024-06-16', 'document', ['application', 'dossier-prfu-2024.pdf', "Dossier de candidature. Traduction automatique du tamazight vers l'arabe et le français."]],
        ['2024-06-18', 'declare', 'submitted'],
        ['2024-07-15', 'declare', 'evaluation'],
        ['2024-10-29', 'accepted', 'Un corpus utile à toute la communauté, avec une équipe expérimentée.'],
        ['2024-11-05', 'document', ['decision_letter', 'decision-prfu-2024.pdf', 'Lettre de décision : le projet est retenu dans la campagne PRFU 2024.']],
    ]);
    $s->project('Mobilité en génie logiciel avec Madrid', 'l.cherif', '2024-02-04', 'preparation', ['summary' => "Échanges d'étudiants de Master et d'enseignants en génie logiciel.", 'scope' => 'international', 'type' => 'Mobilité', 'call' => 'Erasmus+ KA171 : appel 2024'],
        ['Universidad Politécnica de Madrid' => 'coordinator'], [
        ['2024-02-18', 'declare', 'submitted'],
        ['2024-07-25', 'refused', [['evaluation_criteria', 'eligibility'], 'La sélection des étudiants et la reconnaissance des crédits ne sont pas décrites.']],
        ['2024-08-04', 'recommendation', 'Joindre la grille de sélection et un modèle de contrat pédagogique.'],
    ]);
    $s->project("Mobilité d'étudiants en informatique avec Milan", 'user', '2024-12-08', 'preparation', ['summary' => 'Vingt mobilités de Master et six mobilités d\'enseignants sur deux ans.', 'scope' => 'international', 'type' => 'Mobilité', 'call' => 'Erasmus+ KA171 : appel 2025'],
        ['Politecnico di Milano' => 'coordinator'], [
        ['2025-02-16', 'declare', 'submitted'],
        ['2025-03-20', 'declare', 'evaluation'],
        ['2025-07-22', 'refused', [['evaluation_criteria', 'partners'], "Un seul établissement d'accueil : l'impact reste limité."]],
        ['2025-07-27', 'recommendation', "Associer un deuxième établissement européen et préciser l'accueil des étudiants."],
        ['2025-07-28', 'document', ['evaluation_report', 'rapport-evaluation-ka171-2025.pdf', "Rapport d'évaluation : 64 points sur 100. Seuil de financement : 70 points."]],
    ]);
    $s->project('Stages en cybersécurité à Toronto', 'user', '2025-03-11', 'draft', ['summary' => 'Des stages de recherche de quatre mois pour les étudiants de dernière année.', 'scope' => 'international', 'type' => 'Mobilité', 'other_call_name' => 'Bourses de stage Algérie-Canada'],
        ['University of Toronto' => 'partner'], [
        ['2025-03-12', 'help', ['budget', "Comment chiffrer le coût de la vie à Toronto pour quatre mois ?", ['manager', 'closed', 'Barème des bourses du ministère transmis.']]],
        ['2025-09-14', 'archive', [['deadlines', 'partners']]],
    ]);
    $s->project('Prévision de la consommation électrique par apprentissage profond', 'l.cherif', '2025-05-18', 'draft', ['intention' => 'Prévoir la demande en électricité pendant les canicules',
        'summary' => 'Prévoir les pics de consommation à trois jours, dans quatre villes de climats différents.', 'scope' => 'international', 'type' => 'Recherche', 'call' => 'Horizon Europe : climat et énergie 2025',
        'estimated_budget' => '480000', 'currency' => 'EUR', 'start_date' => '2026-09-01', 'end_date' => '2029-08-31'],
        ['Lund University' => 'coordinator', 'Technische Universität München' => 'partner', 'Tsinghua University' => 'partner', 'Massachusetts Institute of Technology' => 'partner'], [
        ['2025-06-15', 'declare', 'preparation'],
        ['2025-09-11', 'document', ['partner_letter', 'lettre-lund.pdf', "Lettre d'engagement de Lund University, coordinateur du consortium."]],
        ['2025-09-14', 'declare', 'submitted'],
        ['2025-10-26', 'declare', 'evaluation'],
        ['2026-02-26', 'accepted', 'Consortium équilibré et données rares sur les climats chauds.'],
    ]);
    $s->project("Mobilité d'étudiants et d'enseignants avec Milan et Lisbonne", 'user', '2025-12-02', 'preparation', ['summary' => "Nouvelle version du projet refusé en 2025, avec deux établissements d'accueil.", 'scope' => 'international', 'type' => 'Mobilité', 'call' => 'Erasmus+ KA171 : appel 2026'],
        ['Politecnico di Milano' => 'coordinator', 'Universidade de Lisboa' => 'partner'], [
        ['2026-02-10', 'declare', 'submitted'],
        ['2026-02-11', 'cancel', "Déclaré par erreur : le dossier n'était pas encore envoyé par le Politecnico di Milano."],
        ['2026-02-22', 'declare', 'submitted'],
        ['2026-04-01', 'declare', 'evaluation'],
        ['2026-07-20', 'accepted', 'Les remarques de 2025 ont toutes été prises en compte.'],
        ['2026-07-22', 'document', ['decision_letter', 'convention-ka171-2026.pdf', 'Lettre de décision : 24 mobilités financées sur 36 mois.']],
    ]);
    $s->project("Échanges d'enseignants avec Istanbul", 'l.cherif', '2026-01-11', 'preparation', ['summary' => "Des séjours d'enseignement d'une semaine en systèmes embarqués.", 'scope' => 'international', 'type' => 'Mobilité', 'call' => 'Erasmus+ KA171 : appel 2026'],
        ['Istanbul Technical University' => 'partner']);
    $s->project('Détection de la désinformation en dialecte algérien', 'user', '2026-01-15', 'draft', ['summary' => 'Repérer les fausses informations écrites en dialecte sur les réseaux sociaux.', 'scope' => 'international', 'type' => 'Recherche', 'call' => 'PHC Tassili : appel 2026',
        'estimated_budget' => '45000', 'currency' => 'EUR', 'start_date' => '2027-01-01', 'end_date' => '2029-12-31'], ['Sorbonne Université' => 'coordinator'], [
        ['2026-02-08', 'declare', 'preparation'],
        ['2026-03-29', 'declare', 'submitted'],
        ['2026-05-10', 'declare', 'evaluation'],
        ['2026-06-14', 'comment', "Le comité demande des précisions sur l'anonymat des messages recueillis."],
    ]);
    $s->project("Assistant pour l'apprentissage de la programmation", 'user', '2026-03-22', 'preparation', ['summary' => "Un assistant qui explique leurs erreurs aux étudiants de première année, en arabe et en français.", 'scope' => 'national', 'type' => 'Recherche', 'call' => 'PRFU : campagne 2026',
        'estimated_budget' => '2400000', 'currency' => 'DZD'], [], [
        ['2026-06-28', 'declare', 'submitted'],
    ]);
    $s->project('Aide au dépistage du cancer du sein par imagerie', 'l.cherif', '2026-05-17', 'preparation', ['summary' => "Aider les radiologues à trier les mammographies, en s'entraînant sur des images de trois continents.", 'scope' => 'international', 'type' => 'Recherche', 'call' => 'Horizon Europe : santé 2026',
        'estimated_budget' => '620000', 'currency' => 'EUR'],
        ['KTH Royal Institute of Technology' => 'coordinator', 'Uppsala University' => 'partner', 'Sorbonne Université' => 'partner', 'The University of Tokyo' => 'partner'], [
        ['2026-05-18', 'help', ['writing_application', "Qui peut relire la partie éthique du dossier ?", ['manager', 'contacted', "Le comité d'éthique d'un hôpital partenaire a été saisi."], ['manager', 'closed', 'Relecture faite, avis favorable joint au dossier.']]],
        ['2026-09-14', 'declare', 'submitted'],
        ['2026-10-20', 'declare', 'evaluation'],
    ]);
    $s->project('Atlas numérique des manuscrits du Touat', 'user', '2026-09-20', 'draft', ['summary' => "Photographier et décrire les manuscrits des bibliothèques familiales d'Adrar.", 'scope' => 'international', 'type' => 'Coopération', 'other_call_name' => 'Programme bilatéral Algérie-Tunisie 2026'],
        ['Université de Tunis El Manar' => 'partner']);
    $s->project('Master conjoint en science des données pour la santé', 'user', '2026-11-17', 'draft', ['intention' => 'Former des spécialistes des données de santé',
        'summary' => 'Un Master de deux ans, avec un semestre à Alger, un à Paris et un à Louvain.', 'scope' => 'international', 'type' => 'Formation', 'call' => 'Erasmus Mundus : masters conjoints 2027', 'start_date' => '2028-09-01', 'end_date' => '2033-08-31'],
        ['Sorbonne Université' => 'coordinator', 'KU Leuven' => 'partner'], [
        ['2026-12-08', 'declare', 'preparation'],
        ['2026-12-08', 'document', ['other', 'maquette-v1.pdf', 'Maquette du Master, première version.']],
        ['2026-12-15', 'document', ['other', 'maquette-v2.pdf', 'Maquette du Master, version relue par la Sorbonne et par la KU Leuven.']],
        ['2026-12-15', 'remove_document', 'maquette-v1.pdf'],
        ['2026-12-16', 'help', ['writing_application', "Nous cherchons une relecture en anglais avant la mi-janvier."]],
    ]);
    $s->project("Jumeau numérique du port d'Alger", 'l.cherif', '2026-12-03', 'draft', ['summary' => 'Simuler les arrivées des navires pour réduire leur attente.', 'scope' => 'international', 'type' => 'Recherche', 'call' => 'Horizon Europe : cluster numérique, industrie et espace 2027'],
        ['Politecnico di Milano' => 'partner']);

    // -----------------------------------------------------------------
    // Projects: USTHB
    // -----------------------------------------------------------------
    $s->project('Cellules photovoltaïques à pérovskite pour climats arides', 'y.hamidi', '2024-02-25', 'preparation', ['intention' => 'Cellules solaires adaptées à la chaleur et au sable',
        'summary' => 'Protéger les cellules à pérovskite de la chaleur et de la poussière, avec des essais à Ghardaïa.', 'scope' => 'international', 'type' => 'Recherche', 'call' => 'PHC Tassili : appel 2024', 'estimated_budget' => '38000', 'currency' => 'EUR'],
        ['Université Grenoble Alpes' => 'coordinator'], [
        ['2024-03-25', 'declare', 'submitted'],
        ['2024-07-08', 'accepted', 'Complémentarité claire entre les deux laboratoires.'],
    ]);
    $s->project('Laboratoire mobile de caractérisation des matériaux', 'y.hamidi', '2024-05-05', 'draft', ['summary' => 'Un véhicule équipé pour analyser les matériaux de construction sur les chantiers.', 'scope' => 'national', 'type' => 'Coopération', 'call' => 'PRFU : campagne 2024', 'estimated_budget' => '18000000', 'currency' => 'DZD'], [], [
        ['2024-12-15', 'archive', [['budget', 'deadlines']]],
    ]);
    $s->project("Dessalement de l'eau de mer par membranes au graphène", 'y.hamidi', '2025-02-09', 'preparation', ['summary' => 'Des membranes plus minces pour consommer moins d\'énergie.', 'scope' => 'national', 'type' => 'Recherche', 'call' => 'PRFU : campagne 2025', 'estimated_budget' => '6500000', 'currency' => 'DZD'], [], [
        ['2025-06-22', 'declare', 'submitted'],
        ['2025-07-13', 'declare', 'evaluation'],
        ['2025-10-27', 'refused', [['scientific_quality', 'budget'], "L'état de l'art ignore les travaux récents sur la durée de vie des membranes."]],
        ['2025-11-02', 'recommendation', 'Présenter des résultats préliminaires et réduire les achats d\'équipement.'],
    ]);
    $s->project('Résistance aux antibiotiques en milieu hospitalier', 'r.belkacem', '2025-02-02', 'preparation', ['summary' => 'Suivre les bactéries résistantes dans trois hôpitaux d\'Alger et deux de Paris.', 'scope' => 'international', 'type' => 'Recherche', 'call' => 'PHC Tassili : appel 2025', 'estimated_budget' => '42000', 'currency' => 'EUR'],
        ['Sorbonne Université' => 'coordinator'], [
        ['2025-03-27', 'declare', 'submitted'],
        ['2025-07-03', 'accepted', 'Un sujet de santé publique traité avec une méthode solide.'],
    ]);
    $s->project("Banque d'ADN des plantes médicinales", 'r.belkacem', '2025-04-20', 'draft', ['summary' => 'Conserver l\'ADN des plantes utilisées dans la pharmacopée algérienne.', 'scope' => 'national', 'type' => 'Recherche', 'program' => 'PNR'], [], [
        ['2025-12-14', 'archive', [['eligibility', 'other'], "Autorisation d'accès aux ressources génétiques non obtenue"]],
    ]);
    $s->project('Recyclage des panneaux solaires en fin de vie', 'y.hamidi', '2025-06-08', 'preparation', ['summary' => 'Récupérer le verre, l\'argent et le silicium des panneaux usagés.', 'scope' => 'international', 'type' => 'Recherche', 'call' => 'Horizon Europe : climat et énergie 2025', 'estimated_budget' => '390000', 'currency' => 'EUR'],
        ['Istanbul Technical University' => 'partner'], [
        ['2025-06-10', 'new_partner', ['name' => 'Fraunhofer ISE', 'country' => 'Allemagne', 'city' => 'Fribourg-en-Brisgau', 'type' => 'research_center', 'website' => 'https://www.ise.fraunhofer.de/', 'new_role' => 'coordinator']],
        ['2025-06-11', 'new_partner', ['name' => 'TU München', 'country' => 'Allemagne', 'city' => 'Munich', 'type' => 'university', 'website' => '', 'new_role' => 'partner']],
        ['2025-09-15', 'declare', 'submitted'],
        ['2025-10-28', 'declare', 'evaluation'],
        ['2026-02-24', 'refused', [['evaluation_criteria', 'partners'], 'Aucun industriel du recyclage dans le consortium.']],
        ['2026-03-01', 'recommendation', 'Associer une entreprise de collecte dès la rédaction.'],
    ]);
    $s->project('Master conjoint en bio-informatique', 'r.belkacem', '2025-11-23', 'preparation', ['summary' => 'Un Master commun entre biologie, statistiques et informatique.', 'scope' => 'international', 'type' => 'Formation', 'call' => 'Erasmus Mundus : masters conjoints 2026'],
        ['KU Leuven' => 'coordinator', 'Lund University' => 'partner'], [
        ['2026-02-09', 'declare', 'submitted'],
        ['2026-07-14', 'refused', [['partners', 'evaluation_criteria'], 'Il manque un partenaire non académique et un plan de financement après cinq ans.']],
    ]);
    $s->project("Stockage de l'hydrogène vert dans les cavités salines", 'y.hamidi', '2026-02-01', 'preparation', ['summary' => 'Évaluer trois sites salins du Sud pour stocker l\'hydrogène produit par le solaire.', 'scope' => 'national', 'type' => 'Recherche', 'call' => 'PNR : propositions spontanées', 'estimated_budget' => '12500000', 'currency' => 'DZD'], [], [
        ['2026-04-15', 'declare', 'submitted'],
        ['2026-06-10', 'declare', 'evaluation'],
        ['2026-11-18', 'accepted', 'Priorité nationale, et des données géologiques déjà disponibles.'],
    ]);
    $s->project('Surveillance génomique des arbovirus en Méditerranée', 'r.belkacem', '2026-04-05', 'draft', ['intention' => 'Suivre les virus transmis par les moustiques',
        'summary' => 'Séquencer les virus des moustiques capturés sur les deux rives et au Brésil, pour alerter plus tôt.', 'scope' => 'international', 'type' => 'Recherche', 'call' => 'Horizon Europe : santé 2026', 'estimated_budget' => '710000', 'currency' => 'EUR'],
        ['Universidade de Lisboa' => 'coordinator', 'Université de Tunis El Manar' => 'partner', 'KU Leuven' => 'partner', 'Universidade de São Paulo' => 'partner'], [
        ['2026-05-03', 'declare', 'preparation'],
        ['2026-05-04', 'help', ['budget', 'Quel taux de frais généraux appliquer dans Horizon Europe ?', ['h.saidi', 'contacted', 'Question transmise au point de contact national.'], ['h.saidi', 'closed', 'Taux forfaitaire de 25 % confirmé.']]],
        ['2026-09-10', 'declare', 'submitted'],
    ]);
    $s->project('Revêtements anticorrosion pour les pipelines', 'y.hamidi', '2026-12-06', 'preparation', ['summary' => 'Des revêtements à base de résidus agricoles pour protéger les conduites.', 'scope' => 'national', 'type' => 'Recherche', 'call' => 'PRFU : campagne 2027', 'estimated_budget' => '4100000', 'currency' => 'DZD']);

    // -----------------------------------------------------------------
    // Projects: Université Constantine 1
    // -----------------------------------------------------------------
    $s->project('Valorisation des dattes déclassées en bioéthanol', 's.mansouri', '2024-04-21', 'preparation', ['intention' => 'Produire du bioéthanol avec les dattes non vendues',
        'summary' => 'Comparer trois levures pour fermenter les dattes déclassées de Biskra.', 'scope' => 'national', 'type' => 'Recherche', 'call' => 'PRFU : campagne 2024', 'estimated_budget' => '9800000', 'currency' => 'DZD'], [], [
        ['2024-06-27', 'declare', 'submitted'],
        ['2024-10-30', 'refused', [['budget', 'scientific_quality'], 'Le budget dépasse le plafond de la campagne.']],
        ['2024-11-03', 'recommendation', 'Louer le matériel de distillation au lieu de l\'acheter.'],
    ]);
    $s->project('Herbier numérique des Aurès', 's.mansouri', '2024-10-13', 'draft', ['summary' => 'Numériser les herbiers conservés à Constantine et à Batna.', 'scope' => 'national', 'type' => 'Coopération'], [], [
        ['2025-05-04', 'archive', [['partners', 'deadlines']], 'd.merabet'],
    ]);
    $s->project('Mobilité en architecture et patrimoine avec Lisbonne', 'i.zerrouki', '2024-12-15', 'preparation', ['summary' => 'Des ateliers communs sur la restauration des médinas et des quartiers anciens.', 'scope' => 'international', 'type' => 'Mobilité', 'call' => 'Erasmus+ KA171 : appel 2025'],
        ['Universidade de Lisboa' => 'coordinator'], [
        ['2025-02-17', 'declare', 'submitted'],
        ['2025-07-24', 'accepted', 'Des ateliers bien préparés, utiles aux deux villes.'],
        ['2025-12-07', 'archive', []],
        ['2025-12-09', 'unarchive', null, 'd.merabet'],
        ['2026-11-15', 'archive', []],
    ]);
    $s->project('Bioéthanol et bioplastiques à partir des dattes déclassées', 's.mansouri', '2025-02-16', 'preparation', ['summary' => 'Nouvelle version du projet refusé en 2024, au budget réduit de moitié.', 'scope' => 'national', 'type' => 'Recherche', 'call' => 'PRFU : campagne 2025', 'estimated_budget' => '4900000', 'currency' => 'DZD'], [], [
        ['2025-06-24', 'declare', 'submitted'],
        ['2025-10-28', 'accepted', 'Le budget est maintenant justifié et les bioplastiques sont un vrai apport.'],
    ]);
    $s->project('Blé dur tolérant à la sécheresse', 's.mansouri', '2026-01-25', 'preparation', ['summary' => 'Croiser des variétés anciennes de l\'Est algérien pour mieux résister au manque d\'eau.', 'scope' => 'international', 'type' => 'Recherche', 'call' => 'PHC Tassili : appel 2026', 'estimated_budget' => '40000', 'currency' => 'EUR'], [], [
        ['2026-01-26', 'new_partner', ['name' => 'INRAE', 'country' => 'France', 'city' => 'Montpellier', 'type' => 'research_center', 'website' => 'https://www.inrae.fr/', 'new_role' => 'coordinator']],
        ['2026-03-22', 'declare', 'submitted'],
        ['2026-07-12', 'accepted', 'Des variétés locales de grand intérêt.'],
        ['2026-07-19', 'correction', ['status' => 'accepted', 'submitted_at' => '2026-03-22', 'decision_date' => '2026-07-02', 'reason' => 'Le porteur a saisi la date de réception de la lettre au lieu de celle de la décision.'], 'devteam'],
    ]);
    $s->project("Dépistage du diabète gestationnel dans l'Est algérien", 'i.zerrouki', '2026-02-15', 'preparation', ['summary' => 'Comparer deux méthodes de dépistage dans quatre maternités.', 'scope' => 'national', 'type' => 'Recherche', 'call' => 'PRFU : campagne 2026', 'estimated_budget' => '3600000', 'currency' => 'DZD'], [], [
        ['2026-06-21', 'declare', 'submitted'],
        ['2026-07-19', 'declare', 'evaluation'],
        ['2026-10-29', 'refused', [['scientific_quality', 'evaluation_criteria'], "La taille de l'échantillon n'est pas justifiée."]],
        ['2026-11-02', 'recommendation', 'Travailler avec un biostatisticien avant de déposer de nouveau.'],
    ]);
    $s->project('Cartographie des sols salins par drone', 's.mansouri', '2026-10-05', 'draft', ['summary' => 'Repérer par drone les terres agricoles touchées par le sel.', 'scope' => 'international', 'type' => 'Recherche', 'call' => 'Horizon Europe : cluster numérique, industrie et espace 2027', 'estimated_budget' => '350000', 'currency' => 'EUR'],
        ['University of Melbourne' => 'partner', 'Tsinghua University' => 'partner'], [
        ['2026-11-01', 'declare', 'preparation'],
        ['2026-11-02', 'help', ['finding_partners', 'Nous cherchons un coordinateur européen spécialiste des drones.', ['d.merabet', 'contacted', 'Annonce publiée sur le portail des partenaires d\'Horizon Europe.']]],
    ]);
    $s->project('Master conjoint en conservation du patrimoine bâti', 'i.zerrouki', '2026-11-25', 'draft', ['summary' => 'Former des architectes à la restauration des centres anciens de la Méditerranée.', 'scope' => 'international', 'type' => 'Formation', 'call' => 'Erasmus Mundus : masters conjoints 2027'],
        ['Universidade de Lisboa' => 'partner', 'Université Mohammed V de Rabat' => 'partner']);

    // -----------------------------------------------------------------
    // Projects: Sétif 1
    // -----------------------------------------------------------------
    $s->project('Capteurs à fibre optique pour la surveillance des ponts', 'k.bensalem', '2025-01-26', 'preparation', ['summary' => 'Mesurer en continu les déformations des ponts avec des fibres optiques.', 'scope' => 'international', 'type' => 'Recherche', 'call' => 'PHC Tassili : appel 2025', 'estimated_budget' => '36000', 'currency' => 'EUR'],
        ['Université Grenoble Alpes' => 'coordinator'], [
        ['2025-03-30', 'declare', 'submitted'],
        ['2025-07-04', 'refused', [['scientific_quality'], 'Les capteurs proposés existent déjà dans le commerce.']],
    ]);
    $s->project('Mobilité en optique et photonique avec la Suède', 'k.bensalem', '2025-11-30', 'preparation', ['intention' => 'Échanges en photonique avec les universités suédoises',
        'summary' => 'Douze mobilités de doctorants et huit d\'enseignants avec trois universités suédoises.', 'scope' => 'international', 'type' => 'Mobilité', 'call' => 'Erasmus+ KA171 : appel 2026'],
        ['Lund University' => 'coordinator', 'Chalmers University of Technology' => 'partner', 'KTH Royal Institute of Technology' => 'partner'], [
        ['2026-02-24', 'declare', 'submitted'],
        ['2026-04-12', 'declare', 'evaluation'],
        ['2026-07-28', 'accepted', 'Un partenariat fort, avec un cofinancement suédois.'],
    ]);
    $s->project('Microscopes à faible coût pour les lycées', 'k.bensalem', '2025-10-19', 'draft', ['summary' => 'Un microscope imprimé en trois dimensions, à monter en classe.', 'scope' => 'national', 'type' => 'Formation', 'program' => 'PRFU'], [], [
        ['2026-07-05', 'archive', [['deadlines']]],
    ]);
    $s->project('Lasers à fibre pour la microchirurgie', 'k.bensalem', '2026-11-10', 'preparation', ['summary' => 'Un laser compact pour les opérations de l\'œil.', 'scope' => 'international', 'type' => 'Recherche', 'call' => 'PHC Tassili : appel 2027', 'estimated_budget' => '44000', 'currency' => 'EUR'],
        ['Université Grenoble Alpes' => 'coordinator'], [
        ['2026-11-11', 'help', ['other', "Faut-il un accord de l'hôpital avant de déposer le dossier ?"]],
    ]);

    // -----------------------------------------------------------------
    // Projects: Oran 1
    // -----------------------------------------------------------------
    $s->project('Mobilité en sciences de la mer avec Lisbonne', 'f.ouali', '2024-02-06', 'preparation', ['summary' => 'Des échanges d\'étudiants en biologie marine et en océanographie.', 'scope' => 'international', 'type' => 'Mobilité', 'call' => 'Erasmus+ KA171 : appel 2024'],
        ['Universidade de Lisboa' => 'coordinator'], [
        ['2024-02-19', 'declare', 'submitted'],
        ['2024-07-21', 'accepted', 'Un dossier clair, avec une bonne reconnaissance des crédits.'],
    ]);
    $s->project('Culture de la spiruline en eau saumâtre', 'f.ouali', '2024-11-10', 'draft', ['summary' => 'Cultiver la spiruline avec l\'eau saumâtre de la sebkha.', 'scope' => 'national', 'type' => 'Recherche', 'program' => 'PNR'], [], [
        ['2025-09-21', 'archive', [['deadlines', 'scientific_quality']]],
    ]);
    $s->project('Éoliennes à axe vertical pour les Hauts Plateaux', 'm.tahri', '2025-03-02', 'preparation', ['summary' => 'De petites éoliennes adaptées aux vents irréguliers des Hauts Plateaux.', 'scope' => 'national', 'type' => 'Recherche', 'call' => 'PRFU : campagne 2025', 'estimated_budget' => '5200000', 'currency' => 'DZD'], [], [
        ['2025-06-26', 'declare', 'submitted'],
        ['2025-10-30', 'refused', [['evaluation_criteria', 'scientific_quality'], 'Les retombées pour les communes ne sont pas chiffrées.']],
    ]);
    $s->project('Microplastiques sur le littoral oranais', 'f.ouali', '2025-05-25', 'draft', ['intention' => 'Plastiques sur les plages oranaises',
        'summary' => 'Mesurer les microplastiques sur douze plages et modéliser leur transport par les courants.', 'scope' => 'international', 'type' => 'Recherche', 'call' => 'Horizon Europe : climat et énergie 2025', 'estimated_budget' => '430000', 'currency' => 'EUR'],
        ['Universidade de Lisboa' => 'coordinator', 'Université Cheikh Anta Diop de Dakar' => 'partner', 'Université Mohammed V de Rabat' => 'partner', 'University of Melbourne' => 'partner'], [
        ['2025-06-29', 'declare', 'preparation'],
        ['2025-09-11', 'declare', 'submitted'],
        ['2025-10-27', 'declare', 'evaluation'],
        ['2026-02-25', 'accepted', 'Une comparaison originale entre la Méditerranée et l\'Atlantique.'],
    ]);
    $s->project('Microréseaux solaires pour les zones isolées', 'm.tahri', '2026-02-08', 'preparation', ['summary' => 'Alimenter trois villages isolés avec des panneaux et des batteries partagés.', 'scope' => 'national', 'type' => 'Recherche', 'call' => 'PRFU : campagne 2026', 'estimated_budget' => '7300000', 'currency' => 'DZD'], [], [
        ['2026-06-15', 'declare', 'submitted'],
        ['2026-09-08', 'declare', 'evaluation'],
        ['2026-10-28', 'refused', [['eligibility', 'budget'], 'Les travaux dans les villages ne sont pas des dépenses éligibles.']],
    ]);
    $s->project("Réseau de surveillance des méduses", 'f.ouali', '2026-07-12', 'preparation', ['intention' => "Prévenir les baigneurs de l'arrivée des méduses",
        'summary' => 'Prévenir les communes de l\'arrivée des méduses avec les observations des pêcheurs.', 'scope' => 'national', 'type' => 'Coopération', 'call' => 'PNR : propositions spontanées', 'estimated_budget' => '2900000', 'currency' => 'DZD'], [], [
        ['2026-10-12', 'declare', 'submitted'],
    ]);
    $s->project('Observatoire du rayonnement solaire', 'm.tahri', '2026-12-10', 'draft', ['summary' => 'Comparer les mesures du rayonnement solaire en Algérie, au Brésil et aux États-Unis.', 'scope' => 'international', 'type' => 'Recherche', 'other_call_name' => 'programme bilatéral Algérie-Brésil'],
        ['Universidade de São Paulo' => 'partner', 'Massachusetts Institute of Technology' => 'partner']);

    // -----------------------------------------------------------------
    // Projects: Ouargla
    // -----------------------------------------------------------------
    $s->project('Gestion durable de la nappe du Sahara septentrional', 'n.slimani', '2025-02-23', 'preparation', ['intention' => 'Mieux partager la nappe du Sahara septentrional',
        'summary' => 'Un modèle de la nappe et des compteurs connectés dans trente exploitations.', 'scope' => 'national', 'type' => 'Recherche', 'call' => 'PRFU : campagne 2025', 'estimated_budget' => '5600000', 'currency' => 'DZD'], [], [
        ['2025-06-29', 'declare', 'submitted'],
        ['2025-10-29', 'accepted', 'Un travail de terrain remarquable avec les agriculteurs.'],
    ]);
    $s->project('Épuration des eaux usées par lagunage en zone aride', 'n.slimani', '2026-03-08', 'preparation', ['summary' => 'Adapter le lagunage à la forte évaporation du Sud.', 'scope' => 'national', 'type' => 'Recherche', 'call' => 'PNR : propositions spontanées', 'estimated_budget' => '8400000', 'currency' => 'DZD'], [], [
        ['2026-05-18', 'declare', 'submitted'],
        ['2026-07-06', 'declare', 'evaluation'],
    ]);
    $s->project('Mobilité en hydrologie des zones arides avec Madrid', 'n.slimani', '2026-12-01', 'preparation', ['summary' => 'Des séjours croisés sur la gestion de l\'eau en climat sec.', 'scope' => 'international', 'type' => 'Mobilité', 'call' => 'Erasmus+ KA171 : appel 2027'],
        ['Universidad Politécnica de Madrid' => 'coordinator'], [
        ['2026-12-02', 'help', ['finding_partners', 'Une deuxième université européenne renforcerait le dossier.']],
    ]);

    // -----------------------------------------------------------------
    // The admin's upkeep: "TU München" was already there under its full name
    // -----------------------------------------------------------------
    $s->on('2025-11-04', fn() => $s->request('2025-11-04', 'admin', 'merge/index', ['keep' => '2',
        'duplicate' => (string) $db->query("SELECT `id` FROM `partner` WHERE `name` = 'TU München'")->fetchColumn()], ['kind' => 'partner']));
    $s->request('2026-12-22', 'user', 'auth/logout');
};
