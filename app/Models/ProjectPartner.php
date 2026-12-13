<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * The partners of a project (table `project_partner`). They can change only
 * while the project is a draft or in preparation, like the project itself,
 * and a project has at most one coordinator.
 */
final class ProjectPartner extends Model
{
    public const ROLES = ['coordinator' => 'Coordinateur', 'partner' => 'Partenaire'];

    private const LOCKED = 'Les partenaires ne se modifient plus : le projet a été soumis.';

    /**
     * The partners of a project, the coordinator first.
     *
     * @return array<int, array{partner_id: int, name: string, city: string, country: string, role: string}>
     */
    public function forProject(int $projectId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.`id` AS `partner_id`, p.`name`, p.`city`, c.`name` AS `country`, pp.`role`
             FROM `project_partner` pp
             JOIN `partner` p ON p.`id` = pp.`partner_id`
             JOIN `country` c ON c.`id` = p.`country_id`
             WHERE pp.`project_id` = ? ORDER BY pp.`role` = \'coordinator\' DESC, p.`name`'
        );
        $stmt->execute([$projectId]);
        return array_map(fn(array $r) => ['partner_id' => (int) $r['partner_id']] + $r, $stmt->fetchAll());
    }

    /** Why a partner cannot be added as $role right now (a message), or null when it can. */
    public function refusal(int $projectId, string $role): ?string
    {
        $status = $this->status($projectId, false);
        if (!in_array($status, ['draft', 'preparation'], true)) {
            return self::LOCKED;
        }
        if (!isset(self::ROLES[$role])) {
            return 'Choisissez le rôle du partenaire.';
        }
        if ($role === 'coordinator' && $this->coordinatorCount($projectId) > 0) {
            return 'Ce projet a déjà un coordinateur.';
        }
        return null;
    }

    /** @return string|null an error message, or null when the partner was added */
    public function add(int $projectId, int $partnerId, string $role, AuditLog $audit): ?string
    {
        return $this->transaction(function () use ($projectId, $partnerId, $role, $audit): ?string {
            $this->status($projectId, true);
            if (($error = $this->refusal($projectId, $role)) !== null) {
                return $error;
            }
            if ((new Partner($this->db))->find($partnerId) === null) {
                return 'Ce partenaire n\'existe pas.';
            }
            if ($this->linked($projectId, $partnerId)) {
                return 'Ce partenaire est déjà dans le projet.';
            }
            $this->db->prepare('INSERT INTO `project_partner` (`project_id`, `partner_id`, `role`) VALUES (?, ?, ?)')->execute([$projectId, $partnerId, $role]);
            $audit->record('create', 'project_partner', $projectId, null, ['partner_id' => $partnerId, 'role' => $role]);
            return null;
        });
    }

    /** @return string|null an error message, or null when the partner was removed */
    public function remove(int $projectId, int $partnerId, AuditLog $audit): ?string
    {
        return $this->transaction(function () use ($projectId, $partnerId, $audit): ?string {
            if (!in_array($this->status($projectId, true), ['draft', 'preparation'], true)) {
                return self::LOCKED;
            }
            $stmt = $this->db->prepare('SELECT `role` FROM `project_partner` WHERE `project_id` = ? AND `partner_id` = ?');
            $stmt->execute([$projectId, $partnerId]);
            $role = $stmt->fetchColumn();
            if ($role === false) {
                return 'Ce partenaire n\'est pas dans le projet.';
            }
            $this->db->prepare('DELETE FROM `project_partner` WHERE `project_id` = ? AND `partner_id` = ?')->execute([$projectId, $partnerId]);
            $audit->record('delete', 'project_partner', $projectId, ['partner_id' => $partnerId, 'role' => $role], null);
            return null;
        });
    }

    private function status(int $projectId, bool $lock): ?string
    {
        $stmt = $this->db->prepare('SELECT `status` FROM `project` WHERE `id` = ?' . ($lock ? ' FOR UPDATE' : ''));
        $stmt->execute([$projectId]);
        $status = $stmt->fetchColumn();
        return $status === false ? null : $status;
    }

    private function coordinatorCount(int $projectId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM `project_partner` WHERE `project_id` = ? AND `role` = \'coordinator\'');
        $stmt->execute([$projectId]);
        return (int) $stmt->fetchColumn();
    }

    private function linked(int $projectId, int $partnerId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM `project_partner` WHERE `project_id` = ? AND `partner_id` = ?');
        $stmt->execute([$projectId, $partnerId]);
        return $stmt->fetchColumn() !== false;
    }
}
