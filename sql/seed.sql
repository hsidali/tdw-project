-- TDW: seed data. Import after schema.sql.

USE `TDW`;

SET NAMES utf8mb4 COLLATE utf8mb4_bin;

INSERT INTO `setting` (`key`, `value`, `description`) VALUES
('site_name', 'Plateforme nationale de suivi des projets', 'Nom affiché dans l''en-tête de toutes les pages'),
('home_intro', 'Les porteurs déclarent l''avancement de leurs projets de recherche, de coopération, de mobilité et de formation. Le ministère suit ces déclarations et en tire des statistiques nationales.', 'Texte de présentation de la page d''accueil'),
('followup_quiet_days', '60', 'Jours sans mise à jour (brouillon ou préparation) avant « À relancer »'),
('followup_pending_months', '6', 'Mois soumis ou en évaluation sans décision avant « À relancer »');
