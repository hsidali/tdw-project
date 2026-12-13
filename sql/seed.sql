-- TDW: seed data. Import after schema.sql.

USE `TDW`;

SET NAMES utf8mb4 COLLATE utf8mb4_bin;

INSERT INTO `setting` (`key`, `value`, `description`) VALUES
('site_name', 'Plateforme nationale de suivi des projets', 'Nom affiché dans l''en-tête de toutes les pages'),
('home_intro', 'Les porteurs déclarent l''avancement de leurs projets de recherche, de coopération, de mobilité et de formation. Le ministère suit ces déclarations et en tire des statistiques nationales.', 'Texte de présentation de la page d''accueil'),
('followup_quiet_days', '60', 'Jours sans mise à jour (brouillon ou préparation) avant « À relancer »'),
('followup_pending_months', '6', 'Mois soumis ou en évaluation sans décision avant « À relancer »'),
('open_calls_intro', 'Les appels dont la date limite n''est pas passée, du plus urgent au moins urgent.', 'Texte d''introduction de la page publique « Appels ouverts »');

-- ---------------------------------------------------------------------
-- Reference data
-- ---------------------------------------------------------------------

-- Regional conferences of universities (CRU).
INSERT INTO `region` (`id`, `code`, `name`) VALUES
(1, 'CENTRE', 'Centre'),
(2, 'EST', 'Est'),
(3, 'OUEST', 'Ouest');

-- Wilayas of the seeded institutions, plus a few others for the forms.
INSERT INTO `wilaya` (`id`, `code`, `name`) VALUES
(1, '05', 'Batna'),
(2, '06', 'Béjaïa'),
(3, '09', 'Blida'),
(4, '13', 'Tlemcen'),
(5, '15', 'Tizi Ouzou'),
(6, '16', 'Alger'),
(7, '19', 'Sétif'),
(8, '22', 'Sidi Bel Abbès'),
(9, '23', 'Annaba'),
(10, '25', 'Constantine'),
(11, '30', 'Ouargla'),
(12, '31', 'Oran'),
(13, '35', 'Boumerdès'),
(14, '07', 'Biskra');

-- validation_mode: 'manager' = new holders wait for the manager's approval.
INSERT INTO `institution` (`id`, `name`, `acronym`, `type`, `region_id`, `wilaya_id`, `city`, `address`, `lat`, `lng`, `validation_mode`) VALUES
(1, 'École nationale Supérieure d''Informatique', 'ESI', 'school', 1, 6, 'Oued Smar', 'BP 68M, Oued Smar, 16270 Alger', 36.705000, 3.174000, 'manager'),
(2, 'Université des Sciences et de la Technologie Houari Boumediene', 'USTHB', 'university', 1, 6, 'Bab Ezzouar', 'BP 32, El Alia, Bab Ezzouar, Alger', 36.712800, 3.180000, 'manager'),
(3, 'École nationale Polytechnique', 'ENP', 'school', 1, 6, 'El Harrach', '10 avenue Hassen Badi, El Harrach, Alger', 36.722500, 3.150000, 'auto'),
(4, 'Université Saad Dahlab Blida 1', 'UB1', 'university', 1, 3, 'Blida', 'Route de Soumâa, BP 270, Blida', 36.500000, 2.870000, 'auto'),
(5, 'Université Mouloud Mammeri de Tizi Ouzou', 'UMMTO', 'university', 1, 5, 'Tizi Ouzou', 'BP 17 RP, Tizi Ouzou', 36.712000, 4.045000, 'manager'),
(6, 'Université M''Hamed Bougara de Boumerdès', 'UMBB', 'university', 1, 13, 'Boumerdès', 'Avenue de l''Indépendance, Boumerdès', 36.760000, 3.470000, 'auto'),
(7, 'Université Frères Mentouri Constantine 1', 'UFMC1', 'university', 2, 10, 'Constantine', 'Route d''Aïn El Bey, Constantine', 36.340000, 6.620000, 'manager'),
(8, 'Université Ferhat Abbas Sétif 1', 'UFAS1', 'university', 2, 7, 'Sétif', 'Campus El Bez, Sétif', 36.190000, 5.400000, 'auto'),
(9, 'Université Badji Mokhtar Annaba', 'UBMA', 'university', 2, 9, 'Annaba', 'BP 12, Sidi Amar, Annaba', 36.810000, 7.720000, 'manager'),
(10, 'Université Abderrahmane Mira de Béjaïa', 'UAMB', 'university', 2, 2, 'Béjaïa', 'Route de Targa Ouzemour, Béjaïa', 36.752000, 5.040000, 'auto'),
(11, 'Université Kasdi Merbah Ouargla', 'UKMO', 'university', 2, 11, 'Ouargla', 'Route de Ghardaïa, BP 511, Ouargla', 31.945000, 5.300000, 'auto'),
(12, 'Université Oran 1 Ahmed Ben Bella', 'UO1', 'university', 3, 12, 'Oran', 'BP 1524, El M''naouer, Oran', 35.700000, -0.630000, 'manager'),
(13, 'Université des Sciences et de la Technologie d''Oran Mohamed-Boudiaf', 'USTO-MB', 'university', 3, 12, 'Bir El Djir', 'BP 1505, El M''naouer, Oran', 35.705000, -0.580000, 'auto'),
(14, 'Université Abou Bekr Belkaïd Tlemcen', 'UABT', 'university', 3, 4, 'Tlemcen', '22 rue Abi Ayed Abdelkrim, Tlemcen', 34.890000, -1.320000, 'manager'),
(15, 'Université Djillali Liabès de Sidi Bel Abbès', 'UDL', 'university', 3, 8, 'Sidi Bel Abbès', 'BP 89, Sidi Bel Abbès', 35.200000, -0.630000, 'auto');

-- Partner countries with the centre used by the map.
INSERT INTO `country` (`id`, `iso2`, `name`, `continent`, `lat`, `lng`) VALUES
(1, 'DZ', 'Algérie', 'AF', 28.033900, 1.659600),
(2, 'TN', 'Tunisie', 'AF', 33.886900, 9.537500),
(3, 'MA', 'Maroc', 'AF', 31.791700, -7.092600),
(4, 'SN', 'Sénégal', 'AF', 14.497400, -14.452400),
(5, 'FR', 'France', 'EU', 46.227600, 2.213700),
(6, 'ES', 'Espagne', 'EU', 40.463700, -3.749200),
(7, 'IT', 'Italie', 'EU', 41.871900, 12.567400),
(8, 'DE', 'Allemagne', 'EU', 51.165700, 10.451500),
(9, 'BE', 'Belgique', 'EU', 50.503900, 4.469900),
(10, 'PT', 'Portugal', 'EU', 39.399900, -8.224500),
(11, 'TR', 'Turquie', 'AS', 38.963700, 35.243300),
(12, 'CN', 'Chine', 'AS', 35.861700, 104.195400),
(13, 'JP', 'Japon', 'AS', 36.204800, 138.252900),
(14, 'CA', 'Canada', 'NA', 56.130400, -106.346800),
(15, 'US', 'États-Unis', 'NA', 37.090200, -95.712900),
(16, 'BR', 'Brésil', 'SA', -14.235000, -51.925300),
(17, 'AU', 'Australie', 'OC', -25.274400, 133.775100),
(18, 'SE', 'Suède', 'EU', 60.128200, 18.643500);

-- budget_mode 'none': the program fixes the amounts (no budget estimate asked).
INSERT INTO `funding_program` (`id`, `name`, `acronym`, `description`, `funder`, `scope_hint`, `budget_mode`, `website`) VALUES
(1, 'Erasmus+ KA171 : mobilité internationale de crédits (ICM)', 'KA171', 'Échanges d''étudiants et de personnels entre établissements européens et partenaires, financés par coûts unitaires.', 'Commission européenne', 'international', 'none', 'https://erasmus-plus.ec.europa.eu/'),
(2, 'Erasmus Mundus : masters conjoints', 'EMJM', 'Masters conjoints portés par un consortium d''établissements, avec bourses à montants fixes.', 'Commission européenne', 'international', 'none', 'https://erasmus-plus.ec.europa.eu/'),
(3, 'Partenariat Hubert Curien Tassili', 'PHC Tassili', 'Coopération scientifique algéro-française : mobilité des chercheurs et doctorants autour d''un projet commun.', 'MESRS et ministère français de l''Europe et des Affaires étrangères', 'international', 'estimate', 'https://www.campusfrance.org/'),
(4, 'Projets de Recherche Formation Universitaire', 'PRFU', 'Projets de recherche menés au sein des établissements et liés à la formation doctorale.', 'MESRS (DGRSDT)', 'national', 'estimate', 'https://www.mesrs.dz/'),
(5, 'Horizon Europe', 'HE', 'Programme-cadre de l''Union européenne pour la recherche et l''innovation.', 'Commission européenne', 'international', 'estimate', 'https://research-and-innovation.ec.europa.eu/'),
(6, 'Programmes nationaux de recherche', 'PNR', 'Projets de recherche répondant aux priorités socio-économiques nationales.', 'MESRS (DGRSDT)', 'national', 'estimate', 'https://www.dgrsdt.dz/');

-- Calls: open ones (deadline after the demo of 17 January 2027), closed
-- ones, calls with no deadline, and one logically deleted duplicate.
INSERT INTO `call` (`id`, `program_id`, `title`, `year`, `opens_at`, `deadline`, `results_expected_at`, `description`, `deleted_at`) VALUES
(1, 1, 'Erasmus+ KA171 : appel 2027', 2027, '2026-11-15', '2027-02-25', '2027-07-31', 'Projets de mobilité de crédits démarrant à l''automne 2027.', NULL),
(2, 2, 'Erasmus Mundus : masters conjoints 2027', 2027, '2026-11-15', '2027-02-18', '2027-07-15', 'Nouveaux masters conjoints et mesures de conception.', NULL),
(3, 3, 'PHC Tassili : appel 2027', 2027, '2026-10-01', '2027-03-31', '2027-07-01', 'Projets de coopération algéro-française sur trois ans.', NULL),
(4, 5, 'Horizon Europe : cluster numérique, industrie et espace 2027', 2027, '2027-01-05', '2027-04-22', '2027-09-30', 'Appels du cluster 4 ouverts aux équipes algériennes en consortium.', NULL),
(5, 4, 'PRFU : campagne 2027', 2027, '2027-01-04', '2027-05-31', '2027-10-31', 'Campagne annuelle 2027.', NULL),
(6, 6, 'PNR : propositions spontanées', 2027, NULL, NULL, NULL, 'Propositions hors campagne, examinées à chaque session du comité.', NULL),
(7, 1, 'Erasmus+ KA171 : appel 2026', 2026, '2025-11-15', '2026-02-26', '2026-07-31', 'Projets de mobilité de crédits démarrant à l''automne 2026.', NULL),
(8, 3, 'PHC Tassili : appel 2026', 2026, '2025-10-01', '2026-03-31', '2026-07-01', 'Projets de coopération algéro-française sur trois ans.', NULL),
(9, 4, 'PRFU : campagne 2026', 2026, '2026-01-15', '2026-06-30', '2026-10-31', 'Campagne annuelle 2026.', NULL),
(10, 5, 'Horizon Europe : santé 2026', 2026, '2025-09-15', '2026-09-16', '2027-02-28', 'Appels du cluster santé.', NULL),
(11, 1, 'Erasmus+ KA171 : appel 2027 (doublon)', 2027, NULL, '2027-02-25', NULL, 'Saisi deux fois par erreur.', '2026-12-01 09:00:00');

INSERT INTO `project_type` (`id`, `label`, `description`) VALUES
(1, 'Recherche', 'Production de connaissances nouvelles, seule ou en consortium.'),
(2, 'Coopération', 'Partenariat entre établissements autour d''un objectif commun.'),
(3, 'Mobilité', 'Échanges d''étudiants, d''enseignants ou de personnels.'),
(4, 'Formation', 'Création ou rénovation d''une offre de formation.');

-- The six causes of the brief, plus "Other" (free text).
INSERT INTO `failure_cause` (`id`, `code`, `label`, `description`, `applies_abandon`, `applies_non_submission`, `applies_refusal`, `is_other`) VALUES
(1, 'eligibility', 'Éligibilité', 'Le projet ou le porteur ne remplit pas les conditions de l''appel.', 1, 1, 1, 0),
(2, 'partners', 'Manque de partenaires', 'Partenaires introuvables ou désistés.', 1, 1, 1, 0),
(3, 'deadlines', 'Délais', 'Dossier non prêt à la date limite.', 1, 1, 0, 0),
(4, 'budget', 'Budget', 'Budget insuffisant, mal construit ou hors plafond.', 1, 1, 1, 0),
(5, 'scientific_quality', 'Qualité scientifique', 'Qualité scientifique jugée insuffisante.', 0, 1, 1, 0),
(6, 'evaluation_criteria', 'Critères d''évaluation', 'Note insuffisante sur les critères de l''évaluateur.', 0, 0, 1, 0),
(7, 'other', 'Autre', 'Cause précisée en texte libre.', 1, 1, 1, 1);

-- Partners: real universities and centres on several continents, and one
-- Algerian centre. normalized_name is what Partner::normalise() gives.
INSERT INTO `partner` (`id`, `name`, `normalized_name`, `country_id`, `city`, `type`, `website`, `lat`, `lng`) VALUES
(1, 'Sorbonne Université', 'sorbonne', 5, 'Paris', 'university', 'https://www.sorbonne-universite.fr/', 48.846200, 2.356000),
(2, 'Technische Universität München', 'technische munchen', 8, 'Munich', 'university', 'https://www.tum.de/', 48.149700, 11.567900),
(3, 'Universidad Politécnica de Madrid', 'politecnica madrid', 6, 'Madrid', 'university', 'https://www.upm.es/', 40.452500, -3.726400),
(4, 'Politecnico di Milano', 'politecnico milano', 7, 'Milan', 'university', 'https://www.polimi.it/', 45.478100, 9.227300),
(5, 'KU Leuven', 'ku leuven', 9, 'Louvain', 'university', 'https://www.kuleuven.be/', 50.877400, 4.700500),
(6, 'Universidade de Lisboa', 'lisboa', 10, 'Lisbonne', 'university', 'https://www.ulisboa.pt/', 38.752800, -9.157500),
(7, 'Lund University', 'lund', 18, 'Lund', 'university', 'https://www.lunduniversity.lu.se/', 55.704700, 13.191000),
(8, 'Istanbul Technical University', 'istanbul technical', 11, 'Istanbul', 'university', 'https://www.itu.edu.tr/', 41.105400, 29.026000),
(9, 'Tsinghua University', 'tsinghua', 12, 'Pékin', 'university', 'https://www.tsinghua.edu.cn/', 40.000000, 116.326400),
(10, 'The University of Tokyo', 'tokyo', 13, 'Tokyo', 'university', 'https://www.u-tokyo.ac.jp/', 35.713800, 139.762700),
(11, 'University of Toronto', 'toronto', 14, 'Toronto', 'university', 'https://www.utoronto.ca/', 43.662900, -79.395600),
(12, 'Massachusetts Institute of Technology', 'massachusetts institute technology', 15, 'Cambridge', 'university', 'https://www.mit.edu/', 42.360100, -71.094200),
(13, 'Universidade de São Paulo', 'sao paulo', 16, 'São Paulo', 'university', 'https://www5.usp.br/', -23.560800, -46.730800),
(14, 'University of Melbourne', 'melbourne', 17, 'Melbourne', 'university', 'https://www.unimelb.edu.au/', -37.796300, 144.961200),
(15, 'Université de Tunis El Manar', 'tunis el manar', 2, 'Tunis', 'university', 'https://www.utm.rnu.tn/', 36.820000, 10.150000),
(16, 'Université Mohammed V de Rabat', 'mohammed v rabat', 3, 'Rabat', 'university', 'https://www.um5.ac.ma/', 33.993000, -6.850000),
(17, 'Université Cheikh Anta Diop de Dakar', 'cheikh anta diop dakar', 4, 'Dakar', 'university', 'https://www.ucad.sn/', 14.691000, -17.463000),
(18, 'CERIST (centre de recherche en information scientifique et technique)', 'cerist centre recherche en information scientifique technique', 1, 'Alger', 'research_center', 'https://www.cerist.dz/', 36.705000, 3.174000);

-- ---------------------------------------------------------------------
-- Accounts. Passwords are stored with password_hash() (bcrypt).
-- admin/admin, user/user, manager/manager and ministry/ministry are the
-- demo accounts. The superadmin's credentials are kept private by the
-- developers: only its hash is here.
-- ---------------------------------------------------------------------
INSERT INTO `account` (`id`, `username`, `email`, `password_hash`, `full_name`, `phone`, `role`, `institution_id`, `status`, `email_verified_at`, `created_at`) VALUES
(1, 'admin', 'admin@tdw.local', '$2y$12$5NuzcLSSpurwqjvEoRVvzOtmC1zdAO0z1oRyeqXQdcfC7t9Y.56Ei', 'Nadia Meziane', '+213 21 00 00 01', 'admin', NULL, 'active', '2026-09-01 09:00:00', '2026-09-01 09:00:00'),
(2, 'user', 'user@tdw.local', '$2y$12$i9yAZeQLLGBI8YOwH2i/zuTOpx6f.GQVPrV81j7qIBRt9kNe.We1y', 'Amine Benali', '+213 550 00 00 02', 'holder', 1, 'active', '2026-09-15 10:30:00', '2026-09-15 10:00:00'),
(3, 'manager', 'manager@tdw.local', '$2y$12$eKSAmnlH3IpFv2VozPSMt.YIn/awVzPrzI7QwfQvJ8qW9tpRfZEIe', 'Samira Haddad', '+213 21 51 00 03', 'manager', 1, 'active', '2026-09-02 09:00:00', '2026-09-02 09:00:00'),
(4, 'ministry', 'ministry@tdw.local', '$2y$12$YAe5dXbYIndZiPkLCo75tuWfpi8NlZBEGcjhddjgydpcQGnPMOFkq', 'Karim Bouzid', NULL, 'ministry', NULL, 'active', '2026-09-02 09:30:00', '2026-09-02 09:30:00'),
(5, 'devteam', 'devteam@tdw.local', '$2y$12$HkA5.c5k/sYS8TwoWJxYhux9h2mYTzcBpnKzx9MBS5yzaGcevzPEO', 'Équipe de développement', NULL, 'superadmin', NULL, 'active', '2026-09-01 08:00:00', '2026-09-01 08:00:00');

-- The duplicate call was deleted by the admin.
UPDATE `call` SET `deleted_by` = 1 WHERE `id` = 11;

-- A few security events from before the demo.
INSERT INTO `audit_log` (`account_id`, `account_role`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip`, `created_at`) VALUES
(1, 'admin', 'login', 'account', 1, NULL, NULL, '192.168.1.10', '2026-12-01 08:55:00'),
(1, 'admin', 'soft_delete', 'call', 11, NULL, '{"deleted_at": "2026-12-01 09:00:00"}', '192.168.1.10', '2026-12-01 09:00:00'),
(NULL, NULL, 'login_failed', 'account', 2, NULL, '{"username": "user", "reason": "wrong_credentials"}', '192.168.1.24', '2026-12-02 14:12:00'),
(2, 'holder', 'login', 'account', 2, NULL, NULL, '192.168.1.24', '2026-12-02 14:13:00');
