<?php
declare(strict_types=1);

namespace Tests\Demo;

use App\Core\Application;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use PDO;
use RuntimeException;
use Tests\Support\FakeMailer;
use Tests\Support\FixedClock;

/**
 * Plays the demo story (story.php) through the application, as people would in
 * their browser: every event is a real request, sent on its own day, so the
 * states, the history and the audit log come from the application itself.
 *
 * The story is given in any order; play() sorts it by day. It names projects,
 * intentions, partners and calls; the ids are looked up when they are needed.
 */
final class DemoStory
{
    /** The password of every account the story creates. */
    public const PASSWORD = 'demo-2027';

    /** The accounts of the seed whose password is their username; the story's own have PASSWORD. */
    private const SEEDED = ['admin', 'user', 'manager'];

    private const CAUSES = ['eligibility' => 1, 'partners' => 2, 'deadlines' => 3, 'budget' => 4, 'scientific_quality' => 5, 'evaluation_criteria' => 6, 'other' => 7];

    /** @var array<int, array{0: string, 1: callable}> day and action */
    private array $events = [];
    /** @var array<string, array> the session of each account, by username */
    private array $sessions = [];
    /** @var array<string, string> the month of each account's last login */
    private array $lastLogin = [];

    private FixedClock $clock;
    private FakeMailer $mailer;

    public function __construct(private PDO $db, private string $uploadDir)
    {
        $this->clock = new FixedClock();
        $this->mailer = new FakeMailer();
    }

    // ---------------------------------------------------------------
    // Telling the story
    // ---------------------------------------------------------------

    /** Something that happens on a day (YYYY-MM-DD). */
    public function on(string $day, callable $action): void
    {
        $this->events[] = [$day, $action];
    }

    /** A POST by an account on a day; $query is ['controller/action', parameters]. */
    public function request(string $day, string $username, string $route, array $form = [], array $query = []): void
    {
        $this->on($day, fn() => $this->post($username, $route, $form, $query));
    }

    /** A holder signs up, and confirms the address the same day unless told otherwise. */
    public function signUp(string $day, string $username, string $fullName, int $institutionId, bool $confirms = true): void
    {
        $this->on($day, function () use ($username, $fullName, $institutionId, $confirms): void {
            $this->post(null, 'auth/signup', ['username' => $username, 'email' => "$username@tdw.local", 'full_name' => $fullName,
                'password' => self::PASSWORD, 'institution_id' => (string) $institutionId]);
            if ($confirms) {
                preg_match('/token=(\w+)/', end($this->mailer->sent)['body'], $m);
                $this->send(null, 'GET', 'auth/confirm', ['token' => $m[1]]);
            }
        });
    }

    /** An action of a manager or of the admin on an account: approve, reject, suspend... */
    public function moderate(string $day, string $by, string $route, string $username, array $form = []): void
    {
        $this->on($day, fn() => $this->post($by, $route, $form, ['id' => $this->id('account', 'username', $username)]));
    }

    /**
     * An intention, declared by $holder on $day. $then lists what follows, as
     * [day, what, ...details]: abandon (causes, other text, note), archive, or
     * help (need, message, answers). Its conversion is told by the project.
     */
    public function intention(string $title, string $holder, string $day, array $fields, array $then = []): void
    {
        $this->request($day, $holder, 'intention/new', ['title' => $title] + $this->ids($fields));
        foreach ($then as [$when, $what, $details]) {
            $this->on($when, function () use ($title, $holder, $what, $details): void {
                $id = $this->id('intention', 'title', $title);
                match ($what) {
                    'abandon' => $this->post($holder, 'intention/abandon', $this->causes($details[0], $details[1] ?? '') + ['note' => $details[2] ?? ''], ['id' => $id]),
                    'archive' => $this->post($holder, 'intention/archive', [], ['id' => $id]),
                    'help' => $this->askHelp($holder, ['intention' => $id], $details),
                };
            });
        }
    }

    /**
     * A project, created by $holder in the state $state on $day; with
     * 'intention' in $fields, by converting the intention of that title.
     * $partners maps names to roles. $then lists what follows, as
     * [day, what, details, who instead of the holder].
     */
    public function project(string $title, string $holder, string $day, string $state, array $fields, array $partners = [], array $then = []): void
    {
        $this->on($day, function () use ($title, $holder, $state, $fields, $partners): void {
            $query = isset($fields['intention']) ? ['intention' => $this->id('intention', 'title', $fields['intention'])] : [];
            unset($fields['intention']);
            $this->post($holder, 'project/new', ['title' => $title, 'status' => $state] + $this->ids($fields), $query);
            foreach ($partners as $name => $role) {
                $this->post($holder, 'project/partner_add', ['partner_id' => $this->id('partner', 'name', $name), 'role' => $role], ['id' => $this->id('project', 'title', $title)]);
            }
        });
        foreach ($then as $event) {
            [$when, $what, $details] = $event;
            $by = $event[3] ?? $holder;
            $this->on($when, fn() => $this->projectEvent($by, ['id' => $this->id('project', 'title', $title)], $what, $details));
        }
    }

    private function projectEvent(string $by, array $project, string $what, mixed $details): void
    {
        match ($what) {
            'declare' => $this->post($by, 'project/declare', ['status' => $details], $project),
            'cancel' => $this->post($by, 'project/cancel', ['reason' => $details], $project),
            'accepted' => $this->post($by, 'project/decide', ['outcome' => 'accepted', 'feedback_kind' => 'comment', 'feedback_body' => $details], $project),
            'refused' => $this->post($by, 'project/decide', ['outcome' => 'refused', 'feedback_kind' => 'comment', 'feedback_body' => $details[1]]
                + $this->causes($details[0], $details[2] ?? ''), $project),
            'comment', 'recommendation' => $this->post($by, 'project/feedback', ['kind' => $what, 'body' => $details], $project),
            'archive' => $this->post($by, 'project/archive', $this->causes($details[0] ?? [], $details[1] ?? ''), $project),
            'unarchive' => $this->post($by, 'project/unarchive', [], $project),
            'document' => $this->post($by, 'project/upload', ['doc_type' => $details[0]], $project, $this->pdf($details[1], $details[2])),
            'remove_document' => $this->post($by, 'project/remove_document', [], ['id' => $this->id('project_document', 'original_name', $details)]),
            'new_partner' => $this->post($by, 'project/partner_create', ['country_create' => $this->id('country', 'name', $details['country'])] + $details, $project),
            'help' => $this->askHelp($by, ['project' => $project['id']], $details),
            'correction' => $this->post($by, 'correction/new', $details, $project),
        };
    }

    /** $details: the need, the message, then the manager's answers as [manager, status, note], one per week. */
    private function askHelp(string $holder, array $parent, array $details): void
    {
        [$need, $message] = $details;
        $this->post($holder, 'help/new', ['help_need' => $need, 'message' => $message], $parent);
        $id = (string) $this->db->query('SELECT MAX(`id`) FROM `help_request`')->fetchColumn();
        foreach (array_slice($details, 2) as $week => [$manager, $status, $note]) {
            $day = $this->clock->now()->modify('+' . 7 * ($week + 1) . ' days')->format('Y-m-d');
            $this->request($day, $manager, 'help/update', ['status' => $status, 'note' => $note], ['id' => $id]);
        }
    }

    // ---------------------------------------------------------------
    // Playing it
    // ---------------------------------------------------------------

    /** Runs the events in the order of their days, a few minutes apart; an event may add later ones. */
    public function play(): void
    {
        $today = '';
        while ($this->events !== []) {
            $days = array_column($this->events, 0);
            $next = array_search(min($days), $days, true); // the first told, among those of the earliest day
            [$day, $action] = $this->events[$next];
            array_splice($this->events, $next, 1);
            $this->clock->set($day === $today ? $this->clock->now()->format('Y-m-d H:i:s') : "$day 09:04:00");
            $today = $day;
            $action();
        }
    }

    private function post(?string $username, string $route, array $form, array $query = [], array $files = []): void
    {
        if ($username !== null && ($this->lastLogin[$username] ?? '') !== $this->clock->now()->format('Y-m')) {
            $this->logIn($username);
        }
        $this->send($username, 'POST', $route, $query, $form, $files);
    }

    /** Once a month, so that the log stays readable. The developers' password is private: their session is opened without it. */
    private function logIn(string $username): void
    {
        $this->lastLogin[$username] = $this->clock->now()->format('Y-m');
        $this->sessions[$username] = [];
        if ($username === 'devteam') {
            $this->sessions[$username]['account'] = $this->db->query("SELECT `id`, `username`, `role`, `institution_id` FROM `account` WHERE `username` = 'devteam'")->fetch();
            return;
        }
        $password = in_array($username, self::SEEDED, true) ? $username : self::PASSWORD;
        $this->send($username, 'POST', 'auth/login', [], ['username' => $username, 'password' => $password]);
    }

    /** One request, two to six minutes after the one before. Anything but a success stops the script. */
    public function send(?string $username, string $method, string $route, array $query = [], array $form = [], array $files = [], bool $mustSucceed = true): Response
    {
        $this->clock->set($this->clock->now()->modify('+' . (2 + strlen($route) % 5) . ' minutes')->format('Y-m-d H:i:s'));
        // MySQL's own clock follows too: it dates `updated_at`, which the "À relancer" list reads.
        $this->db->exec('SET timestamp = UNIX_TIMESTAMP(\'' . $this->clock->now()->format('Y-m-d H:i:s') . '\')');

        $visitor = [];
        if ($username === null) {
            $data = &$visitor;
        } else {
            $this->sessions[$username] ??= [];
            $data = &$this->sessions[$username];
        }
        $session = new Session($data, fn() => null);
        [$controller, $action] = explode('/', $route);
        $form[Csrf::FIELD] = Csrf::token($session);
        $request = new Request($method, ['controller' => $controller, 'action' => $action] + array_map('strval', $query), $form, $files, $session, $this->ip($username));
        $response = (new Application($this->db, $this->mailer, $this->clock, $this->uploadDir, ['debug' => true]))->handle($request);
        if ($mustSucceed && $response->status !== ($method === 'GET' ? 200 : 302)) {
            throw new RuntimeException("$route par $username le " . $this->clock->now()->format('Y-m-d') . " : $response->status\n" . mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($response->body))), -1500));
        }
        return $response;
    }

    /** A private address, always the same for an account. */
    private function ip(?string $username): string
    {
        return $username === null ? '10.20.0.15' : '10.' . (crc32($username) % 40 + 10) . '.0.' . (crc32(strrev($username)) % 200 + 10);
    }

    // ---------------------------------------------------------------

    /** The id of the latest record whose $column is $value. */
    private function id(string $table, string $column, string $value): string
    {
        $stmt = $this->db->prepare("SELECT MAX(`id`) FROM `$table` WHERE `$column` = ?");
        $stmt->execute([$value]);
        return (string) ($stmt->fetchColumn() ?: throw new RuntimeException("$table introuvable : $value"));
    }

    /** The story names the programs, calls and types; the forms want their ids. */
    private function ids(array $fields): array
    {
        $sources = ['program' => ['program_id', 'funding_program', 'acronym'], 'call' => ['call_id', 'call', 'title'],
            'type' => ['project_type_id', 'project_type', 'label']];
        foreach (array_intersect_key($sources, $fields) as $name => [$input, $table, $column]) {
            $fields[$input] = $this->id($table, $column, $fields[$name]);
            unset($fields[$name]);
        }
        return $fields;
    }

    /** The first cause is the primary one. */
    private function causes(array $codes, string $otherText): array
    {
        $ids = array_map(fn(string $code) => (string) self::CAUSES[$code], $codes);
        return ['causes' => $ids, 'primary' => $ids[0] ?? '', 'other_text' => $otherText];
    }

    /** A one-page PDF with a few lines of text, as an entry of $_FILES. */
    private function pdf(string $name, string $text): array
    {
        $lines = '';
        foreach (explode("\n", wordwrap($text, 80)) as $line) {
            $lines .= '(' . addcslashes(iconv('UTF-8', 'Windows-1252//TRANSLIT', $line), '()\\') . ") Tj T*\n";
        }
        $stream = "BT /F1 12 Tf 60 770 Td 18 TL\n{$lines}ET";
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ([
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length ' . strlen($stream) . " >>\nstream\n$stream\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ] as $i => $object) {
            $offsets[] = sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= ($i + 1) . " 0 obj\n$object\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n" . implode('', $offsets) . "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";

        $path = tempnam(sys_get_temp_dir(), 'tdw');
        file_put_contents($path, $pdf);
        return ['document' => ['name' => $name, 'type' => 'application/pdf', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => strlen($pdf)]];
    }
}
