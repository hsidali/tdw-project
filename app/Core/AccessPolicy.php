<?php
declare(strict_types=1);

namespace App\Core;

/**
 * The one place that answers "can this account do this action on this
 * record?". The route table names the ability each page needs, the
 * application asks before calling the controller, and controllers ask again
 * for record-level checks. Nothing else in the code compares roles.
 *
 * Abilities are strings: 'public', 'logged_in', or 'subject.verb'. An
 * ability nobody declared here is refused to everyone.
 */
final class AccessPolicy
{
    /**
     * @param array{id: int, role: string, institution_id?: ?int}|null $account The logged-in account, or null.
     * @param array|null $record The record concerned, when the answer depends on it.
     */
    public function allows(?array $account, string $ability, ?array $record = null): bool
    {
        if ($ability === 'public') {
            return true;
        }
        if ($account === null) {
            return false;
        }
        $role = $account['role'];

        return match ($ability) {
            'logged_in'            => true,
            // An account edits its own profile, and no one else's.
            'account.edit_profile' => $record !== null && (int) $record['id'] === (int) $account['id'],
            // A manager runs the one institution their account belongs to.
            'institution.manage'   => $role === 'manager' && ($account['institution_id'] ?? null) !== null,
            // A manager moderates the holders of their own institution, nobody else.
            'account.moderate'     => $role === 'manager' && ($account['institution_id'] ?? null) !== null
                && $record !== null && ($record['role'] ?? null) === 'holder'
                && (int) $record['institution_id'] === (int) $account['institution_id'],
            // Only holders declare intentions, and each sees and changes only their own.
            'intention.declare'    => $role === 'holder',
            'intention.manage'     => $role === 'holder' && $record !== null && (int) $record['holder_id'] === (int) $account['id'],
            // Same for projects: only holders, each on their own.
            'project.declare'      => $role === 'holder',
            'project.manage'       => $role === 'holder' && $record !== null && (int) $record['holder_id'] === (int) $account['id'],
            // Reading a project's documents: its holder, the manager of its institution, and the ministry and admin roles.
            'project.read'         => in_array($role, ['ministry', 'admin', 'superadmin'], true)
                || ($role === 'holder' && $record !== null && (int) $record['holder_id'] === (int) $account['id'])
                || ($role === 'manager' && $record !== null && ($account['institution_id'] ?? null) !== null
                    && (int) $record['institution_id'] === (int) $account['institution_id']),
            // A manager moves forward the help requests of their own institution.
            'help.handle'          => $role === 'manager' && ($account['institution_id'] ?? null) !== null
                && $record !== null && (int) $record['institution_id'] === (int) $account['institution_id'],
            'admin.panel'          => in_array($role, ['admin', 'superadmin'], true),
            'audit.read'           => $role === 'superadmin',
            default                => false,
        };
    }
}
