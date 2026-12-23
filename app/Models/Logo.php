<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\FileStorage;
use App\Core\Model;

/** The logos of the institutions and of the partners: which file each one has, and replacing it. */
final class Logo extends Model
{
    /** kind => its table, the column that holds the file's name, and its folder in the storage */
    private const KINDS = [
        'institution' => ['institution', 'logo_path', 'institutions'],
        'partner' => ['partner', 'logo', 'partners'],
    ];

    /** Whether there is such an institution or partner, not logically deleted. */
    public function hasOwner(string $kind, int $id): bool
    {
        return $this->owner($kind, $id) !== null;
    }

    /** The path of the logo's file, or null when there is none to show. */
    public function path(string $kind, int $id, FileStorage $storage): ?string
    {
        $name = $this->owner($kind, $id)['logo'] ?? null;
        if ($name === null) {
            return null;
        }
        $path = $storage->path(self::folder($kind, $id), $name);
        return is_file($path) ? $path : null;
    }

    /**
     * Checks and stores a new logo. The file of the old one stays on disk, like a removed document.
     *
     * @return string|null null when done, otherwise why it was refused
     */
    public function replace(string $kind, int $id, array $file, FileStorage $storage, AuditLog $audit): ?string
    {
        $refusal = $storage->refusal($file, FileStorage::IMAGES);
        if ($refusal !== null) {
            return $refusal;
        }
        return $this->transaction(function () use ($kind, $id, $file, $storage, $audit): ?string {
            $old = $this->owner($kind, $id, true)['logo'];
            $name = $storage->store($file, self::folder($kind, $id));
            if ($name === null) {
                return 'Le fichier n\'a pas pu être enregistré.';
            }
            [$table, $column] = self::KINDS[$kind];
            $this->db->prepare("UPDATE `$table` SET `$column` = ? WHERE `id` = ?")->execute([$name, $id]);
            $audit->record('update', $table, $id, [$column => $old], [$column => $name]);
            return null;
        });
    }

    private static function folder(string $kind, int $id): string
    {
        return self::KINDS[$kind][2] . '/' . $id;
    }

    /** @return array{logo: ?string}|null */
    private function owner(string $kind, int $id, bool $lock = false): ?array
    {
        if (!isset(self::KINDS[$kind])) {
            return null;
        }
        [$table, $column] = self::KINDS[$kind];
        $stmt = $this->db->prepare("SELECT `$column` AS `logo` FROM `$table` WHERE `id` = ? AND `deleted_at` IS NULL" . ($lock ? ' FOR UPDATE' : ''));
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
