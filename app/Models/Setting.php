<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Platform settings (table `setting`): public texts and thresholds. The admin changes them, and never adds or deletes one. */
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

    /** @return array{key: string, value: string, description: string}|null */
    public function find(string $key): ?array
    {
        $stmt = $this->db->prepare('SELECT `key`, `value`, `description` FROM `setting` WHERE `key` = ?');
        $stmt->execute([$key]);
        return $stmt->fetch() ?: null;
    }

    /** What a setting accepts. The thresholds are whole numbers, the others are texts. */
    public static function field(array $setting): Field
    {
        return match ($setting['key']) {
            'followup_quiet_days'     => new Field('value', $setting['description'], 'number', min: 1, max: 3650),
            'followup_pending_months' => new Field('value', $setting['description'], 'number', min: 1, max: 120),
            'site_name'               => new Field('value', $setting['description'], max: 100),
            default                   => new Field('value', $setting['description'], 'textarea', max: 2000),
        };
    }

    /** Changes a setting to a checked value, and audit-logs it when it is really different. */
    public function change(string $key, string $value, AuditLog $audit): void
    {
        $this->transaction(function () use ($key, $value, $audit): void {
            $stmt = $this->db->prepare('SELECT `value` FROM `setting` WHERE `key` = ? FOR UPDATE');
            $stmt->execute([$key]);
            $old = $stmt->fetchColumn();
            if ($old === false || $old === $value) {
                return;
            }
            $this->db->prepare('UPDATE `setting` SET `value` = ? WHERE `key` = ?')->execute([$value, $key]);
            // A setting has no number: its key names the value in the entry.
            $audit->record('update', 'setting', null, [$key => $old], [$key => $value]);
        });
    }

    /** @return array<int, array{key: string, value: string, description: string}> */
    public function all(): array
    {
        $stmt = $this->db->prepare('SELECT `key`, `value`, `description` FROM `setting` ORDER BY `key`');
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
