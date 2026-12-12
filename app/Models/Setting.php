<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Platform settings (table `setting`): public texts and thresholds. */
final class Setting extends Model
{
    public function get(string $key, string $default = ''): string
    {
        $stmt = $this->db->prepare('SELECT `value` FROM `setting` WHERE `key` = ?');
        $stmt->execute([$key]);
        $value = $stmt->fetchColumn();
        return $value === false ? $default : $value;
    }

    /** The platform name shown in the header and on the home page. */
    public function siteName(): string
    {
        return $this->get('site_name', 'TDW');
    }

    /** @return array<int, array{key: string, value: string, description: string}> */
    public function all(): array
    {
        $stmt = $this->db->prepare('SELECT `key`, `value`, `description` FROM `setting` ORDER BY `key`');
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
