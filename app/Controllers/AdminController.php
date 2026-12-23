<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\Setting;
use App\Views\Components\Card\NarrowCardView;
use App\Views\Pages\AdminHomeView;
use App\Views\Pages\ErrorView;
use App\Views\Pages\RecordFormView;

final class AdminController extends Controller
{
    /** Administration home: the platform settings. */
    public function index(): Response
    {
        $settings = (new Setting($this->app->db()))->all();
        return $this->page('Administration', new AdminHomeView($settings));
    }

    /** GET: the form of the setting ?key=. POST: checks the new value and saves it. */
    public function setting(): Response
    {
        $settings = new Setting($this->app->db());
        $setting = $settings->find($this->request->query('key', ''));
        if ($setting === null) {
            return $this->page('Erreur 404', new ErrorView(404, 'Ce paramètre n\'existe pas.'), 404);
        }
        $typed = $setting['value'];
        $error = null;
        if ($this->request->method === 'POST') {
            $typed = $this->request->input('value', '');
            [$value, $error] = Setting::field($setting)->clean($typed);
            if ($error === null) {
                $settings->change($setting['key'], (string) $value, $this->auditLog());
                $this->request->session->flash('Paramètre enregistré.');
                return $this->redirect(Url::to('admin', 'index'));
            }
        }
        return $this->page('Paramètre', new NarrowCardView(new RecordFormView(
            'Paramètre : ' . $setting['key'], Csrf::token($this->request->session),
            Url::to('admin', 'setting', ['key' => $setting['key']]), Url::to('admin', 'index'),
            [Setting::field($setting)], ['value' => $typed], $error === null ? [] : ['value' => $error],
        )), $error === null ? 200 : 422);
    }
}
