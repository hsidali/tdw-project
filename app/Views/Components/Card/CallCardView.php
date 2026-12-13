<?php
declare(strict_types=1);

namespace App\Views\Components\Card;

use App\Core\View;
use DateTimeImmutable;

/** One open call as a card: banner, deadline badge, title, program, short description and the funder. */
final class CallCardView extends View
{
    /** @param array<string, mixed> $call one row of Call::openOn() */
    public function __construct(private array $call, private DateTimeImmutable $today)
    {
    }

    public function render(): string
    {
        $c = $this->call;
        [$badgeText, $badgeClass] = $this->badge();
        $deadline = $c['deadline'] === null
            ? 'Sans date limite'
            : 'Date limite : ' . (new DateTimeImmutable($c['deadline']))->format('d/m/Y');
        $scope = match ($c['scope_hint']) {
            'international' => 'International',
            'national'      => 'National',
            default         => '',
        };

        $template = <<<'HTML'
<article class="card call-card h-100">
    <div class="call-card-top">
        {{banner}}
        <span class="badge call-badge {{badgeClass}}">{{badge}}</span>
    </div>
    <div class="card-body d-flex flex-column">
        <p class="call-meta">{{programName}}{{scope}}</p>
        <h3 class="h5 call-title">{{title}}</h3>
HTML;
        if ((string) $c['description'] !== '') {
            $template .= "\n        <p class=\"call-text\">{{description}}</p>";
        }
        $template .= <<<'HTML'

        <dl class="call-facts mt-auto">
            <div><dt>Échéance</dt><dd>{{deadline}}</dd></div>
            <div><dt>Financeur</dt><dd>{{funder}}</dd></div>
        </dl>
    </div>
</article>
HTML;

        return $this->fill($template, [
            'banner'      => new CallBannerView((int) $c['program_id'], $c['program_acronym'] !== '' ? $c['program_acronym'] : $c['program_name'], $c['scope_hint']),
            'badgeClass'  => $badgeClass,
            'badge'       => $badgeText,
            'programName' => $c['program_name'],
            'scope'       => $scope === '' ? '' : ' · ' . $scope,
            'title'       => $c['title'],
            'description' => (string) $c['description'],
            'deadline'    => $deadline,
            'funder'      => $c['funder'] !== '' ? $c['funder'] : 'Non précisé',
        ]);
    }

    /** @return array{0: string, 1: string} The badge's text and its colour class: urgent within 14 days. */
    private function badge(): array
    {
        if ($this->call['deadline'] === null) {
            return ['Toujours ouvert', 'call-badge-open'];
        }
        $days = (int) $this->today->setTime(0, 0)->diff((new DateTimeImmutable($this->call['deadline']))->setTime(0, 0))->format('%r%a');
        return match (true) {
            $days === 0 => ['Dernier jour', 'call-badge-urgent'],
            $days === 1 => ['Demain', 'call-badge-urgent'],
            $days <= 14 => ["Dans $days jours", 'call-badge-urgent'],
            default     => ["Dans $days jours", 'call-badge-open'],
        };
    }
}
