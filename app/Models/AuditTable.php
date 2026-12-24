<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateTimeImmutable;

/** The entries of the audit log, for the superadmin to read. Only AuditLog writes them. */
final class AuditTable extends Model
{
    /** The actions AuditLog::record() is given, with their names. */
    public const ACTIONS = [
        'login' => 'Connexion', 'login_failed' => 'Échec de connexion', 'logout' => 'Déconnexion',
        'create' => 'Création', 'update' => 'Modification', 'delete' => 'Retrait',
        'soft_delete' => 'Suppression', 'restore' => 'Restauration', 'merge' => 'Fusion',
        'status_change' => 'Changement d\'état', 'cancel_declaration' => 'Annulation d\'une soumission', 'correction' => 'Correction',
        'archive' => 'Archivage', 'unarchive' => 'Désarchivage',
        'confirm_email' => 'Confirmation de l\'e-mail', 'delete_unconfirmed' => 'Suppression d\'un compte non confirmé',
        'approve' => 'Approbation d\'un compte', 'reject' => 'Refus d\'un compte', 'activate' => 'Activation d\'un compte',
        'suspend' => 'Suspension d\'un compte', 'reactivate' => 'Réactivation d\'un compte',
    ];

    /** The record types it is given: tables, except that a project's partner is recorded under the project's number. */
    public const TYPES = [
        'account' => 'Compte', 'project' => 'Projet', 'intention' => 'Intention',
        'project_partner' => 'Partenaires du projet', 'project_document' => 'Document', 'evaluation_feedback' => 'Retour d\'évaluateur',
        'help_request' => 'Demande d\'aide', 'partner' => 'Partenaire', 'setting' => 'Paramètre',
        Institution::TABLE => Institution::SINGULAR, Region::TABLE => Region::SINGULAR, Wilaya::TABLE => Wilaya::SINGULAR,
        Country::TABLE => Country::SINGULAR, FundingProgram::TABLE => FundingProgram::SINGULAR, Call::TABLE => Call::SINGULAR,
        ProjectType::TABLE => ProjectType::SINGULAR, FailureCause::TABLE => FailureCause::SINGULAR,
    ];

    private const PER_PAGE = 25;

    /**
     * The entries that match the filters, the latest first. `old_values` and
     * `new_values` are decoded; the account's names are null when nobody was logged in.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int}
     */
    public function search(AuditFilters $filters, int $page): array
    {
        $where = ['1'];
        $params = [];
        $conditions = [
            'l.`action` = ?' => $filters->event, 'l.`entity_type` = ?' => $filters->type, 'l.`entity_id` = ?' => $filters->record,
            'l.`created_at` >= ?' => $filters->from,
            'l.`created_at` < ?' => $filters->to === null ? null : (new DateTimeImmutable($filters->to))->modify('+1 day')->format('Y-m-d'),
        ];
        foreach ($conditions as $condition => $value) {
            if ($value !== null) {
                $where[] = $condition;
                $params[] = $value;
            }
        }
        if ($filters->q !== '') {
            // The tables compare bytes (utf8mb4_bin): searching must ignore case and accents.
            $where[] = '(a.`username` COLLATE utf8mb4_unicode_ci LIKE ? OR a.`full_name` COLLATE utf8mb4_unicode_ci LIKE ?)';
            array_push($params, ...array_fill(0, 2, '%' . addcslashes($filters->q, '\\%_') . '%'));
        }
        $found = $this->paginate(
            'SELECT l.*, a.`username`, a.`full_name` FROM `audit_log` l LEFT JOIN `account` a ON a.`id` = l.`account_id`
             WHERE ' . implode(' AND ', $where),
            $params, '`id` DESC', $page, self::PER_PAGE,
        );
        foreach ($found['rows'] as &$row) {
            foreach (['old_values', 'new_values'] as $side) {
                $row[$side] = $row[$side] === null ? null : json_decode($row[$side], true, 512, JSON_THROW_ON_ERROR);
            }
        }
        return $found;
    }
}
