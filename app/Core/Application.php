<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Views\Pages\ErrorView;
use App\Views\Layout\Layout;
use PDO;
use Throwable;

/**
 * The application. It receives all its dependencies when it is built, and
 * turns one Request into one Response: handle() is the single entry point
 * used by the front controller and by the tests.
 */
final class Application
{
    /** @var array<string, array{0: class-string<Controller>, 1: string, 2: string[], 3: string}> */
    private array $routes;

    private AccessPolicy $policy;

    public function __construct(
        private PDO $db,
        private Mailer $mailer,
        private Clock $clock,
        private string $uploadDir,
        private array $config,
    ) {
        $this->routes = require dirname(__DIR__) . '/routes.php';
        $this->policy = new AccessPolicy();
    }

    public function db(): PDO { return $this->db; }
    public function mailer(): Mailer { return $this->mailer; }
    public function clock(): Clock { return $this->clock; }
    public function uploadDir(): string { return $this->uploadDir; }
    public function config(string $key, mixed $default = null): mixed { return $this->config[$key] ?? $default; }
    public function policy(): AccessPolicy { return $this->policy; }

    /** The audit-log recorder for one request: the acting account is read from its session at each entry. */
    public function auditLog(Request $request): AuditLog
    {
        return new AuditLog($this->db, $this->clock, fn() => $request->account(), $request->ip);
    }

    public function handle(Request $request): Response
    {
        try {
            return $this->dispatch($request);
        } catch (Throwable $e) {
            if ($this->config('debug', false)) {
                throw $e;
            }
            error_log((string) $e);
            try {
                return $this->error($request, 500, 'Une erreur interne est survenue.');
            } catch (Throwable) {
                // The layout itself failed (for example the database went down): plain text.
                return new Response(500, ['Content-Type' => 'text/plain; charset=utf-8'], 'Une erreur interne est survenue.');
            }
        }
    }

    private function dispatch(Request $request): Response
    {
        // Missing parameters mean the home page; anything that is not a string is unknown.
        $controller = $request->query['controller'] ?? 'home';
        $action = $request->query['action'] ?? 'index';
        $route = is_string($controller) && is_string($action)
            ? ($this->routes["$controller/$action"] ?? null)
            : null;
        if ($route === null) {
            $shown = is_string($controller) ? $controller : '?';
            return $this->error($request, 404, "La page « $shown » n'existe pas.");
        }

        [$class, $method, $httpMethods, $ability] = $route;

        if (!in_array($request->method, $httpMethods, true)) {
            return $this->error($request, 405, 'Méthode non autorisée pour cette page.');
        }

        // The session follows the account: suspended or deleted since the login, it is
        // closed at once; moved to another institution, it works there from now on.
        if ($request->account() !== null) {
            $current = (new Account($this->db))->forSession($request->account()['id']);
            if ($current === null) {
                $request->session->clear();
                $request->session->regenerateId();
            } else {
                $request->session->set('account', $current);
            }
        }

        $account = $request->account();
        if (!$this->policy->allows($account, $ability)) {
            if ($account === null) {
                return Response::redirect(Url::to('auth', 'login'));
            }
            return $this->error($request, 403, "Vous n'avez pas accès à cette page.");
        }

        // Every POST must carry the session's CSRF token.
        if ($request->method === 'POST' && !Csrf::isValid($request->session, $request->input(Csrf::FIELD))) {
            return $this->error($request, 403, 'Jeton de sécurité invalide. Rechargez la page et recommencez.');
        }

        return (new $class($this, $request))->$method();
    }

    private function error(Request $request, int $status, string $message): Response
    {
        return $this->page($request, "Erreur $status", new ErrorView($status, $message), $status);
    }

    /** A full HTML page: $content inside the shared layout. */
    public function page(Request $request, string $title, View $content, int $status = 200): Response
    {
        $layout = new Layout(
            siteName: (new Setting($this->db))->siteName(),
            title: $title,
            content: $content,
            account: $request->account(),
            currentRoute: $request->query('controller', 'home') . '/' . $request->query('action', 'index'),
            policy: $this->policy,
            flash: $request->session->pullFlash(),
            csrfToken: Csrf::token($request->session),
            year: (int) $this->clock->now()->format('Y'),
        );
        return Response::html($layout->render(), $status);
    }
}
