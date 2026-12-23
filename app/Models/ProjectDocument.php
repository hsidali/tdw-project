<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\FileStorage;
use App\Core\Model;
use DateTimeImmutable;

/**
 * Files attached to a project (table `project_document`). The file is kept
 * in the upload folder under a random name (see FileStorage); this model
 * records it and removes it logically. Before submission any type can be added and
 * removed; after it only the decision documents can be added, none removed.
 */
final class ProjectDocument extends Model
{
    public const TYPES = [
        'application' => 'Dossier de candidature',
        'budget' => 'Budget',
        'partner_letter' => 'Lettre de partenaire',
        'evaluation_report' => 'Rapport d\'évaluation',
        'decision_letter' => 'Lettre de décision',
        'other' => 'Autre',
    ];
    /** The only types that can still be added once the project is submitted. */
    public const DECISION_TYPES = ['evaluation_report', 'decision_letter'];
    private const EDITABLE_STATES = ['draft', 'preparation'];

    /** The types a project in this state accepts, with their labels. */
    public static function typesFor(string $projectStatus): array
    {
        return in_array($projectStatus, self::EDITABLE_STATES, true)
            ? self::TYPES
            : array_intersect_key(self::TYPES, array_flip(self::DECISION_TYPES));
    }

    /** The folder of a project's files in the storage. */
    public static function folder(int $projectId): string
    {
        return "projects/$projectId";
    }

    /** @return array<string, mixed>|null a document not removed, or null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM `project_document` WHERE `id` = ? AND `deleted_at` IS NULL');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * A project's documents not removed, oldest first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forProject(int $projectId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM `project_document` WHERE `project_id` = ? AND `deleted_at` IS NULL ORDER BY `uploaded_at`, `id`');
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }

    /**
     * Checks and stores one uploaded file ($file is the entry of $_FILES).
     *
     * @return string|null null when done, otherwise why it was refused
     */
    public function add(int $projectId, string $type, array $file, FileStorage $storage, DateTimeImmutable $now, int $actorId, AuditLog $audit): ?string
    {
        if (!isset(self::TYPES[$type])) {
            return 'Choisissez le type du document.';
        }
        $error = $storage->refusal($file, FileStorage::DOCUMENTS);
        if ($error !== null) {
            return $error;
        }
        return $this->transaction(function () use ($projectId, $type, $file, $storage, $now, $actorId, $audit): ?string {
            $stmt = $this->db->prepare('SELECT `status` FROM `project` WHERE `id` = ? FOR UPDATE');
            $stmt->execute([$projectId]);
            $status = $stmt->fetchColumn();
            if ($status === false) {
                return 'Ce projet n\'existe pas.';
            }
            if (!isset(self::typesFor($status)[$type])) {
                return 'Un projet soumis n\'accepte plus que le rapport d\'évaluation et la lettre de décision.';
            }

            $storedName = $storage->store($file, self::folder($projectId));
            if ($storedName === null) {
                return 'Le fichier n\'a pas pu être enregistré.';
            }

            $size = (int) filesize($file['tmp_name']);
            $name = mb_substr(basename(str_replace('\\', '/', (string) $file['name'])), 0, 255);
            $this->db->prepare(
                'INSERT INTO `project_document` (`project_id`, `doc_type`, `original_name`, `stored_name`, `file_type`, `size`, `uploaded_by`, `uploaded_at`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$projectId, $type, $name, $storedName, FileStorage::mimeType($file['tmp_name']), $size, $actorId, $now->format('Y-m-d H:i:s')]);
            $audit->record('create', 'project_document', (int) $this->db->lastInsertId(), null,
                ['project_id' => $projectId, 'doc_type' => $type, 'original_name' => $name, 'size' => $size]);
            return null;
        });
    }

    /**
     * Removes a document logically (the file stays on disk). Refused once the project is submitted.
     *
     * @return string|null null when done, otherwise why it was refused
     */
    public function remove(int $id, DateTimeImmutable $now, int $actorId, AuditLog $audit): ?string
    {
        return $this->transaction(function () use ($id, $now, $actorId, $audit): ?string {
            $stmt = $this->db->prepare(
                'SELECT d.*, p.`status` FROM `project_document` d JOIN `project` p ON p.`id` = d.`project_id`
                 WHERE d.`id` = ? AND d.`deleted_at` IS NULL FOR UPDATE'
            );
            $stmt->execute([$id]);
            $doc = $stmt->fetch();
            if ($doc === false) {
                return 'Ce document n\'existe pas.';
            }
            if (!in_array($doc['status'], self::EDITABLE_STATES, true)) {
                return 'Ce projet a été soumis : ses documents ne peuvent plus être retirés.';
            }
            $this->db->prepare('UPDATE `project_document` SET `deleted_at` = ?, `deleted_by` = ? WHERE `id` = ?')
                ->execute([$now->format('Y-m-d H:i:s'), $actorId, $id]);
            $audit->record('soft_delete', 'project_document', $id, ['original_name' => $doc['original_name'], 'project_id' => (int) $doc['project_id']], null);
            return null;
        });
    }
}
