<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** The shared list of failure causes (table `failure_cause`). */
final class FailureCause extends Model
{
    /**
     * The causes a holder may choose when abandoning an intention, by id.
     *
     * @return array<int, array{id: int, label: string, description: string, is_other: bool}>
     */
    public function forAbandonment(): array
    {
        $rows = $this->db->query(
            'SELECT `id`, `label`, `description`, `is_other` FROM `failure_cause`
             WHERE `deleted_at` IS NULL AND `applies_abandon` = 1 ORDER BY `is_other`, `label`'
        )->fetchAll();
        $causes = [];
        foreach ($rows as $r) {
            $causes[(int) $r['id']] = [
                'id' => (int) $r['id'], 'label' => $r['label'], 'description' => $r['description'], 'is_other' => (bool) $r['is_other'],
            ];
        }
        return $causes;
    }
}
