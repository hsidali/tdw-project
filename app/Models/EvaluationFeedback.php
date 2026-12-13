<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateTimeImmutable;

/** What evaluators said about a project (table `evaluation_feedback`), written down by the holder once it was submitted. */
final class EvaluationFeedback extends Model
{
    public const KINDS = ['comment' => 'Commentaire', 'recommendation' => 'Recommandation'];

    /**
     * Records one comment or recommendation received on $receivedOn (YYYY-MM-DD).
     *
     * @return string|null null when done, otherwise why it was refused
     */
    public function add(int $projectId, string $kind, string $body, string $receivedOn, DateTimeImmutable $now, int $actorId, AuditLog $audit): ?string
    {
        if (!isset(self::KINDS[$kind])) {
            return 'Choisissez « Commentaire » ou « Recommandation ».';
        }
        if ($body === '') {
            return 'Écrivez le texte du commentaire ou de la recommandation.';
        }
        if (mb_strlen($body) > 5000) {
            return 'Le texte ne dépasse pas 5000 caractères.';
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $receivedOn);
        if ($date === false || $date->format('Y-m-d') !== $receivedOn) {
            return 'La date de réception n\'est pas une date valide.';
        }
        if ($receivedOn > $now->format('Y-m-d')) {
            return 'La date de réception ne peut pas être dans le futur.';
        }
        return $this->transaction(function () use ($projectId, $kind, $body, $receivedOn, $now, $actorId, $audit): ?string {
            $stmt = $this->db->prepare('SELECT `status` FROM `project` WHERE `id` = ? FOR UPDATE');
            $stmt->execute([$projectId]);
            if (!in_array($stmt->fetchColumn(), ['submitted', 'evaluation', 'accepted', 'refused'], true)) {
                return 'Un projet jamais soumis n\'a pas de retour d\'évaluateur.';
            }
            $this->db->prepare(
                'INSERT INTO `evaluation_feedback` (`project_id`, `kind`, `body`, `received_on`, `recorded_by`, `recorded_at`) VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$projectId, $kind, $body, $receivedOn, $actorId, $now->format('Y-m-d H:i:s')]);
            $audit->record('create', 'evaluation_feedback', (int) $this->db->lastInsertId(), null, ['project_id' => $projectId, 'kind' => $kind, 'received_on' => $receivedOn]);
            return null;
        });
    }

    /**
     * A project's feedback, oldest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forProject(int $projectId): array
    {
        $stmt = $this->db->prepare(
            'SELECT f.*, a.`full_name` AS `author` FROM `evaluation_feedback` f JOIN `account` a ON a.`id` = f.`recorded_by`
             WHERE f.`project_id` = ? ORDER BY f.`received_on`, f.`id`'
        );
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }
}
