<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\Account;
use App\Views\Components\Card\NarrowCardView;
use App\Views\Pages\ProfileView;

/** The logged-in account's own profile: name, phone and password. */
final class ProfileController extends Controller
{
    /** GET: the form. POST: saves it, the current password being required. */
    public function edit(): Response
    {
        $accounts = new Account($this->app->db());
        $account = $accounts->find($this->request->account()['id']);
        if ($account === null || !$this->can('account.edit_profile', $account)) {
            return $this->forbidden();
        }
        if ($this->request->method === 'GET') {
            return $this->form($account, $account['full_name'], $account['phone'] ?? '', []);
        }

        $fullName = trim($this->request->input('full_name', ''));
        $phone = trim($this->request->input('phone', ''));
        $newPassword = $this->request->input('new_password', '');
        $errors = $accounts->validateProfile($fullName, $phone, $newPassword, $this->request->input('new_password_confirm', ''));
        if (!$accounts->passwordMatches($account['id'], $this->request->input('current_password', ''))) {
            $errors['current_password'] = 'Mot de passe actuel incorrect.';
        }
        if ($errors !== []) {
            return $this->form($account, $fullName, $phone, $errors);
        }

        $changed = $accounts->updateProfile(
            $account['id'],
            $fullName,
            $phone === '' ? null : $phone,
            $newPassword === '' ? null : $newPassword,
            $this->auditLog(),
        );
        if ($changed && $newPassword !== '') {
            $this->request->session->regenerateId();
        }
        $this->request->session->flash($changed ? 'Profil enregistré.' : 'Aucune modification.');
        return $this->redirect(Url::to('profile', 'edit'));
    }

    /** @param array<string, string> $errors */
    private function form(array $account, string $fullName, string $phone, array $errors): Response
    {
        $view = new ProfileView(Csrf::token($this->request->session), $account, $fullName, $phone, $errors);
        return $this->page('Mon profil', new NarrowCardView($view), $errors === [] ? 200 : 422);
    }
}
