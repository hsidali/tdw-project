<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Ui\DateView;
use App\Models\ProjectDocument;

/** One document of a project: its download link, type, size and date, and the remove button when there is one. */
final class DocumentItemView extends View
{
    /** @param array<string, mixed> $document a row of ProjectDocument::forProject() */
    public function __construct(private array $document, private ?View $removeButton)
    {
    }

    public function render(): string
    {
        $d = $this->document;
        return $this->fill('<li class="d-flex flex-wrap align-items-center gap-2 mb-2"><a href="{{url}}">{{name}}</a>'
            . '<span class="small text-body-secondary">{{type}} · {{size}} · {{date}}</span>{{remove}}</li>', [
            'url' => Url::to('project', 'download', ['id' => $d['id']]),
            'name' => $d['original_name'],
            'type' => ProjectDocument::TYPES[$d['doc_type']],
            'size' => self::size((int) $d['size']),
            'date' => new DateView($d['uploaded_at']),
            'remove' => $this->removeButton ?? [],
        ]);
    }

    private static function size(int $bytes): string
    {
        return $bytes >= 1024 * 1024 ? round($bytes / 1024 / 1024, 1) . ' Mo' : max(1, (int) round($bytes / 1024)) . ' Ko';
    }
}
