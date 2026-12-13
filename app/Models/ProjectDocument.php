<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateTimeImmutable;

/**
 * Files attached to a project (table `project_document`). The file is kept
 * in the upload folder under a random name; this model checks it, stores it
 * and removes it logically. Before submission any type can be added and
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
    public const MAX_SIZE = 10 * 1024 * 1024;
    private const EDITABLE_STATES = ['draft', 'preparation'];

    /** The types a project in this state accepts, with their labels. */
    public static function typesFor(string $projectStatus): array
    {
        return in_array($projectStatus, self::EDITABLE_STATES, true)
            ? self::TYPES
            : array_intersect_key(self::TYPES, array_flip(self::DECISION_TYPES));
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
    public function add(int $projectId, string $type, array $file, string $uploadDir, DateTimeImmutable $now, int $actorId, AuditLog $audit): ?string
    {
        if (!isset(self::TYPES[$type])) {
            return 'Choisissez le type du document.';
        }
        $error = self::checkFile($file, $format);
        if ($error !== null) {
            return $error;
        }
        return $this->transaction(function () use ($projectId, $type, $file, $format, $uploadDir, $now, $actorId, $audit): ?string {
            $stmt = $this->db->prepare('SELECT `status` FROM `project` WHERE `id` = ? FOR UPDATE');
            $stmt->execute([$projectId]);
            $status = $stmt->fetchColumn();
            if ($status === false) {
                return 'Ce projet n\'existe pas.';
            }
            if (!isset(self::typesFor($status)[$type])) {
                return 'Un projet soumis n\'accepte plus que le rapport d\'évaluation et la lettre de décision.';
            }

            $storedName = bin2hex(random_bytes(16));
            $folder = $uploadDir . DIRECTORY_SEPARATOR . 'projects' . DIRECTORY_SEPARATOR . $projectId;
            if (!is_dir($folder) && !mkdir($folder, 0775, true) && !is_dir($folder)) {
                return 'Le fichier n\'a pas pu être enregistré.';
            }
            if (!copy($file['tmp_name'], $folder . DIRECTORY_SEPARATOR . $storedName)) {
                return 'Le fichier n\'a pas pu être enregistré.';
            }

            $size = (int) filesize($file['tmp_name']);
            $name = mb_substr(basename(str_replace('\\', '/', (string) $file['name'])), 0, 255);
            $this->db->prepare(
                'INSERT INTO `project_document` (`project_id`, `doc_type`, `original_name`, `stored_name`, `file_type`, `size`, `uploaded_by`, `uploaded_at`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$projectId, $type, $name, $storedName, $format, $size, $actorId, $now->format('Y-m-d H:i:s')]);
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

    /**
     * Checks an uploaded file on its real content (never its name or the
     * type the browser claims). Sets $format to the type found.
     *
     * @return string|null why the file is refused, or null when it is fine
     */
    private static function checkFile(array $file, ?string &$format = null): ?string
    {
        $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($code === UPLOAD_ERR_NO_FILE) {
            return 'Choisissez un fichier à envoyer.';
        }
        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
            return 'Le fichier dépasse 10 Mo.';
        }
        if ($code !== UPLOAD_ERR_OK || !is_file((string) $file['tmp_name'])) {
            return 'L\'envoi du fichier a échoué. Recommencez.';
        }
        $size = filesize($file['tmp_name']);
        if ($size === 0) {
            return 'Le fichier est vide.';
        }
        if ($size > self::MAX_SIZE) {
            return 'Le fichier dépasse 10 Mo.';
        }
        $format = self::detect($file['tmp_name']);
        return $format === null ? 'Format refusé : seuls les fichiers PDF, DOCX, XLSX, JPG ou PNG sont acceptés.' : null;
    }

    /** The MIME type of a PDF, DOCX, XLSX, JPG or PNG file, read from its first bytes (and, for Office files, its entry names); null for anything else. */
    private static function detect(string $path): ?string
    {
        $head = (string) file_get_contents($path, false, null, 0, 8);
        if (str_starts_with($head, '%PDF-')) {
            return 'application/pdf';
        }
        if (str_starts_with($head, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }
        if (str_starts_with($head, "\x89PNG\r\n\x1A\n")) {
            return 'image/png';
        }
        if (str_starts_with($head, "PK\x03\x04")) {
            // DOCX and XLSX are zip files; the names of their entries are written in clear.
            $content = (string) file_get_contents($path);
            if (str_contains($content, 'word/document.xml')) {
                return 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
            }
            if (str_contains($content, 'xl/workbook.xml')) {
                return 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
            }
        }
        return null;
    }
}
