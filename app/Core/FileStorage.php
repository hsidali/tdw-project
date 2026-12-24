<?php
declare(strict_types=1);

namespace App\Core;

/**
 * The upload folder, for every file people send (documents, logos). A file is
 * checked on its real content, never on its name or on the type the browser
 * claims, then kept under a random name: {upload folder}/{folder}/{random}.
 *
 * The upload folder sits under htdocs and there is no .htaccess, so every
 * folder made here gets an index.php that stops Apache from listing it: without
 * the list nobody can learn the random names, and the pages never show them.
 */
final class FileStorage
{
    public const MAX_SIZE = 10 * 1024 * 1024;
    /** What a use of the storage may accept. */
    public const DOCUMENTS = ['PDF', 'DOCX', 'XLSX', 'JPG', 'PNG'];
    public const IMAGES = ['JPG', 'PNG'];

    private const MIME_TYPES = [
        'PDF' => 'application/pdf',
        'DOCX' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'XLSX' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'JPG' => 'image/jpeg',
        'PNG' => 'image/png',
    ];

    /** The same page as storage/uploads/index.php. */
    private const NO_LISTING = <<<'PHP'
<?php
// Stops Apache from listing this folder (no .htaccess in this project).
http_response_code(404);

PHP;

    public function __construct(private string $root)
    {
    }

    /**
     * Checks an uploaded file ($file is the entry of $_FILES).
     *
     * @param string[] $formats the formats accepted: DOCUMENTS or IMAGES
     * @return string|null why the file is refused, or null when it is fine
     */
    public function refusal(array $file, array $formats): ?string
    {
        $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($code === UPLOAD_ERR_NO_FILE) {
            return 'Choisissez un fichier à envoyer.';
        }
        if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
            return 'Le fichier dépasse 10 Mo.';
        }
        if ($code !== UPLOAD_ERR_OK || !is_file((string) $file['tmp_name'])) {
            return 'L\'envoi du fichier a échoué. Recommencez.';
        }
        $size = filesize($file['tmp_name']);
        if ($size === 0) {
            return 'Le fichier est vide.';
        }
        if ($size > self::MAX_SIZE) {
            return 'Le fichier dépasse 10 Mo.';
        }
        if (!in_array(self::format($file['tmp_name']), $formats, true)) {
            $last = array_pop($formats);
            return 'Format refusé : seuls les fichiers ' . implode(', ', $formats) . " ou $last sont acceptés.";
        }
        return null;
    }

    /** Keeps a file that refusal() accepted. Returns its random name, or null when the disk refused it. */
    public function store(array $file, string $folder): ?string
    {
        if (!$this->prepare($folder)) {
            return null;
        }
        $name = bin2hex(random_bytes(16));
        return copy($file['tmp_name'], $this->path($folder, $name)) ? $name : null;
    }

    /** Makes the folder and its parents where they are missing, each with its index.php. Returns false when the disk refused. */
    private function prepare(string $folder): bool
    {
        $path = $this->root;
        foreach (explode('/', $folder) as $part) {
            $path .= DIRECTORY_SEPARATOR . $part;
            if (!is_dir($path) && !mkdir($path, 0775, true) && !is_dir($path)) {
                return false;
            }
            $page = $path . DIRECTORY_SEPARATOR . 'index.php';
            if (!is_file($page) && file_put_contents($page, self::NO_LISTING) === false) {
                return false;
            }
        }
        return true;
    }

    /** Where a stored file is; $folder is written with "/". */
    public function path(string $folder, string $name): string
    {
        return $this->root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $folder) . DIRECTORY_SEPARATOR . $name;
    }

    /** The MIME type of a file, from its content; null when it is none of the formats known here. */
    public static function mimeType(string $path): ?string
    {
        return self::MIME_TYPES[self::format($path)] ?? null;
    }

    /** The format, read from the first bytes (and, for Office files, the entry names); '' for anything unknown. */
    private static function format(string $path): string
    {
        $head = (string) file_get_contents($path, false, null, 0, 8);
        if (str_starts_with($head, '%PDF-')) {
            return 'PDF';
        }
        if (str_starts_with($head, "\xFF\xD8\xFF")) {
            return 'JPG';
        }
        if (str_starts_with($head, "\x89PNG\r\n\x1A\n")) {
            return 'PNG';
        }
        if (str_starts_with($head, "PK\x03\x04")) {
            // DOCX and XLSX are zip files; the names of their entries are written in clear.
            $content = (string) file_get_contents($path);
            if (str_contains($content, 'word/document.xml')) {
                return 'DOCX';
            }
            if (str_contains($content, 'xl/workbook.xml')) {
                return 'XLSX';
            }
        }
        return '';
    }
}
