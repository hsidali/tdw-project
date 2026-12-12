<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

final class ProfileTest extends TestCase
{
    private const PROFILE = ['controller' => 'profile', 'action' => 'edit'];
    private const LOGIN = ['controller' => 'auth', 'action' => 'login'];

    public function test_a_visitor_is_sent_to_the_login_page(): void
    {
        $this->assertRedirect('index.php?controller=auth&action=login', $this->get(self::PROFILE));
    }

    public function test_the_profile_page_shows_the_accounts_own_values(): void
    {
        $this->actingAs(2, 'user', 'holder', 1);

        $response = $this->get(self::PROFILE);

        $this->assertStatus(200, $response);
        $this->assertSee('value="Amine Benali"', $response);
        $this->assertSee('value="+213 550 00 00 02"', $response);
        $this->assertSee('user@tdw.local', $response);
    }

    public function test_name_and_phone_change_with_the_current_password_and_are_audit_logged(): void
    {
        $this->actingAs(2, 'user', 'holder', 1);
        $this->clock->set('2026-12-06 11:00:00');

        $response = $this->post(self::PROFILE, $this->form(['full_name' => 'Amine Benali-Saïdi', 'phone' => '0550 12 34 56']));

        $this->assertRedirect('index.php?controller=profile&action=edit', $response);
        $page = $this->get(self::PROFILE);
        $this->assertSee('Profil enregistré.', $page);
        $this->assertSee('value="Amine Benali-Saïdi"', $page);
        $this->assertSee('value="0550 12 34 56"', $page);

        $entry = $this->lastAuditEntry();
        $this->assertSame('update', $entry['action']);
        $this->assertSame(2, $entry['account_id']);
        $this->assertSame('account', $entry['entity_type']);
        $this->assertSame(2, $entry['entity_id']);
        $this->assertSame(['full_name' => 'Amine Benali', 'phone' => '+213 550 00 00 02'], json_decode($entry['old_values'], true));
        $this->assertSame(['full_name' => 'Amine Benali-Saïdi', 'phone' => '0550 12 34 56'], json_decode($entry['new_values'], true));
        $this->assertSame('2026-12-06 11:00:00', $entry['created_at']);
    }

    public function test_an_empty_phone_is_saved_as_no_phone(): void
    {
        $this->actingAs(2, 'user', 'holder', 1);

        $this->post(self::PROFILE, $this->form(['phone' => '']));

        $this->assertSame(['phone' => null], json_decode($this->lastAuditEntry()['new_values'], true));
    }

    public function test_a_wrong_current_password_changes_nothing(): void
    {
        $this->actingAs(2, 'user', 'holder', 1);
        $entriesBefore = $this->auditCount();

        $response = $this->post(self::PROFILE, $this->form(['full_name' => 'Pirate', 'current_password' => 'wrong']));

        $this->assertStatus(422, $response);
        $this->assertSee('Mot de passe actuel incorrect.', $response);
        $this->assertSee('value="Pirate"', $response); // what was typed is kept
        $this->assertSee('value="Amine Benali"', $this->get(self::PROFILE));
        $this->assertSame($entriesBefore, $this->auditCount(), 'Entrées du journal.');
    }

    public function test_each_error_is_shown_under_its_field_and_linked_to_it(): void
    {
        $this->actingAs(2, 'user', 'holder', 1);

        $response = $this->post(self::PROFILE, $this->form(['current_password' => 'wrong']));

        $this->assertSee('<input class="form-control is-invalid" type="password" id="current_password" name="current_password" required autocomplete="current-password" aria-invalid="true" aria-describedby="current_password-error">', $response);
        $this->assertSee('<div class="invalid-feedback" id="current_password-error">Mot de passe actuel incorrect.</div>', $response);
        $this->assertDontSee('id="full_name" name="full_name" value="Amine Benali" required maxlength="255" autocomplete="name" aria-invalid', $response);
    }

    public function test_invalid_values_are_refused(): void
    {
        $this->actingAs(2, 'user', 'holder', 1);

        $response = $this->post(self::PROFILE, $this->form(['full_name' => '  ', 'phone' => 'call me']));

        $this->assertSee('Le nom complet est obligatoire.', $response);
        $this->assertSee('Numéro de téléphone invalide', $response);
        $this->assertSee('value="Amine Benali"', $this->get(self::PROFILE));
    }

    public function test_the_password_changes_and_the_new_one_logs_in(): void
    {
        $this->actingAs(2, 'user', 'holder', 1);

        $this->post(self::PROFILE, $this->form(['new_password' => 'nouveau-secret', 'new_password_confirm' => 'nouveau-secret']));

        $entry = $this->lastAuditEntry();
        $this->assertSame(['password' => 'changed'], json_decode($entry['new_values'], true));
        $this->assertSame(null, $entry['old_values']);
        $this->assertTrue(!str_contains((string) $entry['new_values'] . $entry['old_values'], 'nouveau-secret'), 'Mot de passe dans le journal.');

        $this->session = [];
        $this->assertSee('incorrect', $this->post(self::LOGIN, ['username' => 'user', 'password' => 'user']));
        $this->assertRedirect('index.php', $this->post(self::LOGIN, ['username' => 'user', 'password' => 'nouveau-secret']));
    }

    public function test_a_short_or_unconfirmed_new_password_is_refused(): void
    {
        $this->actingAs(2, 'user', 'holder', 1);

        $short = $this->post(self::PROFILE, $this->form(['new_password' => 'court', 'new_password_confirm' => 'court']));
        $mismatch = $this->post(self::PROFILE, $this->form(['new_password' => 'nouveau-secret', 'new_password_confirm' => 'autre-chose']));

        $this->assertSee('au moins 8 caractères', $short);
        $this->assertSee('La confirmation ne correspond pas', $mismatch);
        $this->assertRedirect('index.php', $this->post(self::LOGIN, ['username' => 'user', 'password' => 'user']));
    }

    public function test_saving_without_any_change_writes_nothing_to_the_audit_log(): void
    {
        $this->actingAs(2, 'user', 'holder', 1);
        $entriesBefore = $this->auditCount();

        $this->post(self::PROFILE, $this->form([]));

        $this->assertSame($entriesBefore, $this->auditCount(), 'Entrées du journal.');
        $this->assertSee('Aucune modification.', $this->get(self::PROFILE));
    }

    /** The profile form as the holder "user" would send it, with some fields changed. */
    private function form(array $changes): array
    {
        return $changes + [
            'full_name'            => 'Amine Benali',
            'phone'                => '+213 550 00 00 02',
            'current_password'     => 'user',
            'new_password'         => '',
            'new_password_confirm' => '',
        ];
    }

    private function lastAuditEntry(): array
    {
        return $this->db->query('SELECT * FROM `audit_log` ORDER BY `id` DESC LIMIT 1')->fetch();
    }

    private function auditCount(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM `audit_log`')->fetchColumn();
    }
}
