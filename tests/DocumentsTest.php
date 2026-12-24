<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Request;
use App\Core\Session;
use Tests\Support\TestCase;

/** Documents attached to a project: type check on the real content, size limit, access, removal and the decision-document exception. */
final class DocumentsTest extends TestCase
{
    private const UPLOAD = ['controller' => 'project', 'action' => 'upload'];
    private const REMOVE = ['controller' => 'project', 'action' => 'remove_document'];
    private const DOWNLOAD = ['controller' => 'project', 'action' => 'download'];
    private const SHOW = ['controller' => 'project', 'action' => 'show'];

    /** Seeded: holder 2 (institution 1), manager 3 (institution 1), ministry 4, admin 1, superadmin 5. */
    private const HOLDER = 2;

    private function actAsHolder(): void
    {
        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
    }

    /** A fake upload: writes $content to a temporary file and returns the matching $_FILES entry. */
    private function file(string $name, string $content, ?int $error = null): array
    {
        $path = $this->uploadDir . DIRECTORY_SEPARATOR . 'tmp_' . bin2hex(random_bytes(4));
        file_put_contents($path, $content);
        return ['name' => $name, 'type' => 'application/octet-stream', 'tmp_name' => $path, 'error' => $error ?? UPLOAD_ERR_OK, 'size' => strlen($content)];
    }

    private function upload(int $projectId, array $file, string $type = 'application'): \App\Core\Response
    {
        $form = ['doc_type' => $type, 'csrf_token' => $this->csrfToken()];
        $request = new Request('POST', self::UPLOAD + ['id' => (string) $projectId], $form, ['document' => $file], new Session($this->session), '127.0.0.1');
        return $this->app()->handle($request);
    }

    private const PDF = "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF";

    private function docx(): string
    {
        return "PK\x03\x04" . str_repeat('x', 40) . 'word/document.xml' . "PK\x01\x02";
    }

    private function documentCount(int $projectId, bool $withDeleted = false): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM `project_document` WHERE `project_id` = ' . $projectId . ($withDeleted ? '' : ' AND `deleted_at` IS NULL'))->fetchColumn();
    }

    // ---------------------------------------------------------------
    // Upload and type check
    // ---------------------------------------------------------------

    public function test_a_pdf_is_stored_under_a_random_name_and_listed(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');

        $this->assertStatus(302, $this->upload($id, $this->file('dossier.pdf', self::PDF)));

        $row = $this->db->query("SELECT * FROM `project_document` WHERE `project_id` = $id")->fetch();
        $this->assertSame('dossier.pdf', $row['original_name']);
        $this->assertSame('application/pdf', $row['file_type']);
        $this->assertSame('application', $row['doc_type']);
        $this->assertTrue($row['stored_name'] !== 'dossier.pdf' && preg_match('/^[0-9a-f]{32}$/', $row['stored_name']) === 1, 'Nom aléatoire.');
        $this->assertTrue(is_file($this->uploadDir . "/projects/$id/" . $row['stored_name']), 'Fichier rangé dans le dossier des téléversements.');
        $this->assertSee('dossier.pdf', $this->get(self::SHOW + ['id' => (string) $id]));
        $this->assertSame(1, (int) $this->db->query("SELECT COUNT(*) FROM `audit_log` WHERE `entity_type` = 'project_document' AND `action` = 'create'")->fetchColumn());
    }

    /** Apache lists a folder that has no index page, and the project can't use a .htaccess to forbid it. */
    public function test_every_folder_made_for_an_upload_has_the_page_that_stops_its_listing(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');
        $this->assertStatus(302, $this->upload($id, $this->file('dossier.pdf', self::PDF)));

        $page = file_get_contents(dirname(__DIR__) . '/storage/uploads/index.php');
        foreach (['/projects', "/projects/$id"] as $folder) {
            $this->assertTrue(is_file($this->uploadDir . "$folder/index.php"), "Page index.php dans $folder.");
            $this->assertSame($page, file_get_contents($this->uploadDir . "$folder/index.php"));
        }
    }

    public function test_a_folder_made_before_without_that_page_gets_it_with_the_next_upload(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');
        mkdir($this->uploadDir . "/projects/$id", 0775, true);

        $this->assertStatus(302, $this->upload($id, $this->file('dossier.pdf', self::PDF)));

        $this->assertTrue(is_file($this->uploadDir . '/projects/index.php'), 'Page dans le dossier des projets.');
        $this->assertTrue(is_file($this->uploadDir . "/projects/$id/index.php"), 'Page dans le dossier du projet.');
    }

    public function test_docx_xlsx_jpg_and_png_are_accepted(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');
        $xlsx = "PK\x03\x04" . str_repeat('x', 40) . 'xl/workbook.xml' . "PK\x01\x02";
        $jpg = "\xFF\xD8\xFF\xE0" . str_repeat("\0", 20);
        $png = "\x89PNG\r\n\x1A\n" . str_repeat("\0", 20);

        foreach (['a.docx' => $this->docx(), 'b.xlsx' => $xlsx, 'c.jpg' => $jpg, 'd.png' => $png] as $name => $content) {
            $this->assertStatus(302, $this->upload($id, $this->file($name, $content)));
        }
        $this->assertSame(4, $this->documentCount($id));
    }

    public function test_a_renamed_file_is_refused_whatever_its_extension(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');

        $exe = $this->upload($id, $this->file('rapport.pdf', "MZ\x90\x00 programme"));
        $this->assertStatus(422, $exe);
        $this->assertSee('PDF, DOCX, XLSX, JPG ou PNG', $exe);
        $this->assertStatus(422, $this->upload($id, $this->file('notes.docx', 'du texte simple')));
        // A zip that is neither a Word nor an Excel file.
        $this->assertStatus(422, $this->upload($id, $this->file('archive.docx', "PK\x03\x04" . str_repeat('x', 40) . 'autre.txt')));
        $this->assertSame(0, $this->documentCount($id, true));
    }

    public function test_a_file_over_10_mb_or_empty_or_failed_is_refused(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');

        $big = $this->upload($id, $this->file('gros.pdf', self::PDF . str_repeat('0', 10 * 1024 * 1024)));
        $this->assertStatus(422, $big);
        $this->assertSee('10 Mo', $big);
        $this->assertStatus(422, $this->upload($id, $this->file('vide.pdf', '')));
        $this->assertStatus(422, $this->upload($id, $this->file('trop.pdf', self::PDF, UPLOAD_ERR_INI_SIZE)));
        $this->assertStatus(422, $this->upload($id, ['name' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0, 'type' => '']));
        $this->assertSame(0, $this->documentCount($id, true));
    }

    public function test_the_document_type_must_be_one_of_the_list(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');

        $this->assertStatus(422, $this->upload($id, $this->file('a.pdf', self::PDF), 'secret'));
        $this->assertSame(0, $this->documentCount($id, true));
    }

    // ---------------------------------------------------------------
    // Download
    // ---------------------------------------------------------------

    private function uploaded(int $projectId): int
    {
        $this->upload($projectId, $this->file('plan.pdf', self::PDF));
        return (int) $this->db->query("SELECT MAX(`id`) FROM `project_document` WHERE `project_id` = $projectId")->fetchColumn();
    }

    public function test_the_holder_manager_ministry_admin_and_superadmin_can_download(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');
        $doc = $this->uploaded($id);

        $accounts = [[self::HOLDER, 'user', 'holder', 1], [3, 'manager', 'manager', 1], [4, 'ministry', 'ministry', null], [1, 'admin', 'admin', null], [5, 'devteam', 'superadmin', null]];
        foreach ($accounts as [$accountId, $username, $role, $institution]) {
            $this->actingAs($accountId, $username, $role, $institution);
            $response = $this->get(self::DOWNLOAD + ['id' => (string) $doc]);
            $this->assertStatus(200, $response);
            $this->assertSame(self::PDF, $response->body, "Contenu pour $role.");
            $this->assertTrue(str_contains($response->headers['Content-Disposition'], 'plan.pdf'), 'Nom du fichier.');
            $this->assertSame('application/pdf', $response->headers['Content-Type']);
        }
    }

    public function test_download_is_refused_to_another_holder_another_manager_and_visitors(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');
        $doc = $this->uploaded($id);
        $otherHolder = $this->insertAccount('holder', 1, 'autre');
        $otherManager = $this->insertAccount('manager', 2, 'autremanager');

        $this->actingAs($otherHolder, 'autre', 'holder', 1);
        $this->assertStatus(403, $this->get(self::DOWNLOAD + ['id' => (string) $doc]));
        $this->actingAs($otherManager, 'autremanager', 'manager', 2);
        $this->assertStatus(403, $this->get(self::DOWNLOAD + ['id' => (string) $doc]));
        $this->session = [];
        $this->assertStatus(302, $this->get(self::DOWNLOAD + ['id' => (string) $doc]));
    }

    public function test_download_of_an_unknown_or_removed_document_is_not_found(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');
        $doc = $this->uploaded($id);

        $this->assertStatus(404, $this->get(self::DOWNLOAD + ['id' => '99999']));
        $this->post(self::REMOVE + ['id' => (string) $doc]);
        $this->assertStatus(404, $this->get(self::DOWNLOAD + ['id' => (string) $doc]));
    }

    public function test_upload_and_removal_belong_to_the_holder_of_the_project(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');
        $doc = $this->uploaded($id);
        $otherHolder = $this->insertAccount('holder', 1, 'autre');
        $this->actingAs($otherHolder, 'autre', 'holder', 1);

        $this->assertStatus(403, $this->upload($id, $this->file('x.pdf', self::PDF)));
        $this->assertStatus(403, $this->post(self::REMOVE + ['id' => (string) $doc]));
        $this->assertSame(1, $this->documentCount($id));
    }

    // ---------------------------------------------------------------
    // Removal and the submission lock
    // ---------------------------------------------------------------

    public function test_before_submission_removal_is_logical_and_audit_logged(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('preparation');
        $doc = $this->uploaded($id);
        $stored = $this->db->query("SELECT `stored_name` FROM `project_document` WHERE `id` = $doc")->fetchColumn();

        $this->assertStatus(302, $this->post(self::REMOVE + ['id' => (string) $doc]));

        $row = $this->db->query("SELECT * FROM `project_document` WHERE `id` = $doc")->fetch();
        $this->assertTrue($row['deleted_at'] !== null, 'deleted_at rempli.');
        $this->assertSame((string) self::HOLDER, (string) $row['deleted_by']);
        $this->assertTrue(is_file($this->uploadDir . "/projects/$id/$stored"), 'Le fichier reste sur le disque (suppression logique).');
        $this->assertSame(1, (int) $this->db->query("SELECT COUNT(*) FROM `audit_log` WHERE `entity_type` = 'project_document' AND `action` = 'soft_delete' AND `entity_id` = $doc")->fetchColumn());
        $this->assertTrue(!str_contains($this->get(self::SHOW + ['id' => (string) $id])->body, 'plan.pdf'), 'Plus listé.');
    }

    public function test_after_submission_removal_is_refused(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');
        $doc = $this->uploaded($id);
        $this->db->exec("UPDATE `project` SET `status` = 'submitted' WHERE `id` = $id");

        $this->assertStatus(409, $this->post(self::REMOVE + ['id' => (string) $doc]));
        $this->assertSame(1, $this->documentCount($id));
    }

    public function test_after_submission_only_decision_documents_can_be_added(): void
    {
        $this->actAsHolder();
        foreach (['submitted', 'evaluation', 'accepted', 'refused'] as $status) {
            $id = $this->insertProject($status);
            foreach (['application', 'budget', 'partner_letter', 'other'] as $type) {
                $this->assertStatus(422, $this->upload($id, $this->file('a.pdf', self::PDF), $type));
            }
            $this->assertStatus(302, $this->upload($id, $this->file('rapport.pdf', self::PDF), 'evaluation_report'));
            $this->assertStatus(302, $this->upload($id, $this->file('lettre.pdf', self::PDF), 'decision_letter'));
            $this->assertSame(2, $this->documentCount($id), "Documents de décision seulement ($status).");
        }
    }

    public function test_a_decision_document_added_after_submission_cannot_be_removed(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('refused');
        $this->upload($id, $this->file('lettre.pdf', self::PDF), 'decision_letter');
        $doc = (int) $this->db->query("SELECT MAX(`id`) FROM `project_document`")->fetchColumn();

        $this->assertStatus(409, $this->post(self::REMOVE + ['id' => (string) $doc]));
    }

    public function test_the_page_offers_every_type_before_submission_and_two_after(): void
    {
        $this->actAsHolder();
        $draft = $this->get(self::SHOW + ['id' => (string) $this->insertProject('draft')]);
        $this->assertSee('Lettre de partenaire', $draft);
        $refused = $this->get(self::SHOW + ['id' => (string) $this->insertProject('refused')]);
        $this->assertDontSee('Lettre de partenaire', $refused);
        $this->assertSee('Lettre de décision', $refused);
    }

    // ---------------------------------------------------------------

    private function insertProject(string $status): int
    {
        $submitted = in_array($status, ['draft', 'preparation'], true) ? null : '2026-12-01';
        $this->db->prepare(
            'INSERT INTO `project` (`holder_id`, `institution_id`, `title`, `scope`, `project_type_id`, `program_id`, `status`, `submitted_at`, `created_at`)
             VALUES (?, 1, \'Projet\', \'national\', 1, 3, ?, ?, \'2026-11-01 10:00:00\')'
        )->execute([self::HOLDER, $status, $submitted]);
        return (int) $this->db->lastInsertId();
    }

    private function insertAccount(string $role, int $institutionId, string $username): int
    {
        $this->db->prepare(
            "INSERT INTO `account` (`username`, `email`, `password_hash`, `full_name`, `role`, `institution_id`, `status`)
             VALUES (?, ?, 'x', 'Autre', ?, ?, 'active')"
        )->execute([$username, "$username@tdw.local", $role, $institutionId]);
        return (int) $this->db->lastInsertId();
    }
}
