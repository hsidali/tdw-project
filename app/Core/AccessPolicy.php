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
            // The admin roles see every account, except that the superadmin's is hidden from the admin; nobody suspends or deletes their own.
            'account.see'          => in_array($role, ['admin', 'superadmin'], true) && $record !== null
                && ($role === 'superadmin' || $record['role'] !== 'superadmin'),
            'account.administer'   => $record !== null && (int) $record['id'] !== (int) $account['id'] && $this->allows($account, 'account.see', $record),
            // Only a manager's account is given an institution to run.
            'account.assign'       => ($record['role'] ?? null) === 'manager' && $this->allows($account, 'account.administer', $record),
            // Only holders declare intentions and projects of their own.
            'intention.declare'    => $role === 'holder',
            'project.declare'      => $role === 'holder',
            // The pages that work on an existing intention or project: the holder, or the manager standing in for them.
            'holder.work'          => $role === 'holder' || ($role === 'manager' && ($account['institution_id'] ?? null) !== null),
            // A record is worked on by its holder, or by the manager of its institution.
            'intention.manage', 'project.manage' => $record !== null && (
                ($role === 'holder' && (int) $record['holder_id'] === (int) $account['id'])
                || ($role === 'manager' && ($account['institution_id'] ?? null) !== null && (int) $record['institution_id'] === (int) $account['institution_id'])
            ),
            // Unarchiving is for the institution's manager and the admin roles, not for the holder.
            'project.unarchive'    => in_array($role, ['admin', 'superadmin'], true)
                || ($role === 'manager' && $record !== null && ($account['institution_id'] ?? null) !== null
                    && (int) $record['institution_id'] === (int) $account['institution_id']),
            // Calls are national: any manager creates them.
            'call.create'          => $role === 'manager' && ($account['institution_id'] ?? null) !== null,
            // Reading a project or an intention (its page, its documents): its holder, the manager of its institution, and the ministry and admin roles.
            'project.read', 'intention.read' => in_array($role, ['ministry', 'admin', 'superadmin'], true)
                || ($role === 'holder' && $record !== null && (int) $record['holder_id'] === (int) $account['id'])
                || ($role === 'manager' && $record !== null && ($account['institution_id'] ?? null) !== null
                    && (int) $record['institution_id'] === (int) $account['institution_id']),
            // A manager moves forward the help requests of their own institution.
            'help.handle'          => $role === 'manager' && ($account['institution_id'] ?? null) !== null
                && $record !== null && (int) $record['institution_id'] === (int) $account['institution_id'],
            // The ministry and admin roles read the help requests of the whole country; only managers act on them.
            'help.read'            => in_array($role, ['ministry', 'admin', 'superadmin'], true),
            // The table of projects, the dashboard, the failure analysis and the partner analysis: the ministry and admin roles nationwide, a manager for their institution only.
            // The world map is national only.
            'national.read', 'map.view' => in_array($role, ['ministry', 'admin', 'superadmin'], true),
            'table.view', 'dashboard.view', 'analysis.view', 'partner.view' => in_array($role, ['ministry', 'admin', 'superadmin'], true)
                || ($role === 'manager' && ($account['institution_id'] ?? null) !== null),
            // The ministry comes to read figures: the dashboard is its home page.
            'dashboard.home'       => $role === 'ministry',
            'admin.panel'          => in_array($role, ['admin', 'superadmin'], true),
            // The developers' own tools: the audit log, the Trash, and the corrections nobody else can make.
            'audit.read', 'trash.restore', 'project.correct' => $role === 'superadmin',
            default                => false,
        };
    }
}
