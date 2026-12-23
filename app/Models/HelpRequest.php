<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateTimeImmutable;

/**
 * Help requests (table `help_request`): a holder asks for support on one
 * intention or one project, and the institution's manager moves the request
 * from open to contacted to closed. Every write is audit-logged.
 */
final class HelpRequest extends Model
{
    public const NEEDS = [
        'finding_partners' => 'Trouver des partenaires',
        'writing_application' => 'Rédiger la candidature',
        'budget' => 'Établir le budget',
        'finding_call' => 'Trouver un appel',
        'other' => 'Autre',
    ];
    /** The statuses a manager can move a request to. */
    public const TARGETS = ['contacted', 'closed'];

    /** Help is asked while an intention is open and not archived. */
    public static function allowedOnIntention(array $intention): bool
    {
        return $intention['status'] === 'open' && $intention['archived_at'] === null;
    }

    /** Help is asked on any project that is not archived. */
    public static function allowedOnProject(array $project): bool
    {
        return $project['archived_at'] === null;
    }

    /**
     * Creates a request on exactly one parent: pass the intention's id or the project's id, the other null.
     * $institutionId is the parent's, so the manager of that institution sees it.
     *
     * @return string|null null when done, otherwise why it was refused
     */
    public function create(int $holderId, int $institutionId, ?int $intentionId, ?int $projectId, string $need, string $message, DateTimeImmutable $now, AuditLog $audit): ?string
    {
        if (($intentionId === null) === ($projectId === null)) {
            return 'Une demande d\'aide porte sur une intention ou sur un projet, pas sur les deux.';
        }
        if (!isset(self::NEEDS[$need])) {
            return 'Choisissez le besoin d\'aide.';
        }
        if ($message === '') {
            return 'Écrivez votre message.';
        }
        if (mb_strlen($message) > 2000) {
            return 'Le message ne dépasse pas 2000 caractères.';
        }
        return $this->transaction(function () use ($holderId, $institutionId, $intentionId, $projectId, $need, $message, $now, $audit): ?string {
            $this->db->prepare(
                'INSERT INTO `help_request` (`intention_id`, `project_id`, `holder_id`, `institution_id`, `help_need`, `message`, `status`, `created_at`)
                 VALUES (?, ?, ?, ?, ?, ?, \'open\', ?)'
            )->execute([$intentionId, $projectId, $holderId, $institutionId, $need, $message, $now->format('Y-m-d H:i:s')]);
            $audit->record('create', 'help_request', (int) $this->db->lastInsertId(), null,
                ['intention_id' => $intentionId, 'project_id' => $projectId, 'help_need' => $need]);
            return null;
        });
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM `help_request` WHERE `id` = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Moves a request forward (open to contacted or closed, contacted to closed), with the handler's note when given.
     *
     * @return bool false when the request is not in a status that allows it
     */
    public function advance(int $id, string $status, ?string $note, DateTimeImmutable $now, AuditLog $audit): bool
    {
        return $this->transaction(function () use ($id, $status, $note, $now, $audit): bool {
            $stmt = $this->db->prepare('SELECT * FROM `help_request` WHERE `id` = ? FOR UPDATE');
            $stmt->execute([$id]);
            $request = $stmt->fetch();
            $allowed = ['open' => ['contacted', 'closed'], 'contacted' => ['closed']][$request['status'] ?? ''] ?? [];
            if (!in_array($status, $allowed, true)) {
                return false;
            }
            $closedAt = $status === 'closed' ? $now->format('Y-m-d H:i:s') : null;
            // A note kept from an earlier step stays when this one adds none.
            $note ??= $request['handler_note'];
            $this->db->prepare('UPDATE `help_request` SET `status` = ?, `handler_note` = ?, `closed_at` = ? WHERE `id` = ?')
                ->execute([$status, $note, $closedAt, $id]);
            $audit->record('update', 'help_request', $id,
                ['status' => $request['status'], 'handler_note' => $request['handler_note']], ['status' => $status, 'handler_note' => $note]);
            return true;
        });
    }

    /**
     * An institution's requests, newest first, optionally of one status.
     *
     * @return array<int, array<string, mixed>> with the holder's name and the title of the intention or project
     */
    public function forInstitution(int $institutionId, ?string $status): array
    {
        $stmt = $this->db->prepare(
            'SELECT h.*, a.`full_name` AS `holder_name`, COALESCE(i.`title`, p.`title`) AS `parent_title`
             FROM `help_request` h
             LEFT JOIN `account` a ON a.`id` = h.`holder_id` AND a.`deleted_at` IS NULL
             LEFT JOIN `intention` i ON i.`id` = h.`intention_id`
             LEFT JOIN `project` p ON p.`id` = h.`project_id`
             WHERE h.`institution_id` = ?' . ($status === null ? '' : ' AND h.`status` = ?') . '
             ORDER BY h.`created_at` DESC, h.`id` DESC'
        );
        $stmt->execute($status === null ? [$institutionId] : [$institutionId, $status]);
        return $stmt->fetchAll();
    }

    /**
     * The requests on a project, newest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forProject(int $projectId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM `help_request` WHERE `project_id` = ? ORDER BY `created_at` DESC, `id` DESC');
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }

    /**
     * The requests on several intentions, newest first, grouped by intention id.
     *
     * @param int[] $intentionIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function forIntentions(array $intentionIds): array
    {
        if ($intentionIds === []) {
            return [];
        }
        $stmt = $this->db->prepare(
            'SELECT * FROM `help_request` WHERE `intention_id` IN (' . implode(',', array_fill(0, count($intentionIds), '?')) . ')
             ORDER BY `created_at` DESC, `id` DESC'
        );
        $stmt->execute(array_values($intentionIds));
        $byIntention = [];
        foreach ($stmt->fetchAll() as $row) {
            $byIntention[(int) $row['intention_id']][] = $row;
        }
        return $byIntention;
    }
}
