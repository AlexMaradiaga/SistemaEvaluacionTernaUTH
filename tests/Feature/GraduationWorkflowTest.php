<?php

namespace Tests\Feature;

use App\Models\Evaluation;
use App\Models\Expedient;
use App\Models\User;
use App\Services\Rubrics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use ZipArchive;

class GraduationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_scores_serialize_when_the_database_driver_already_decoded_the_json(): void
    {
        $scores = [5, 0, null, 3];
        $fromLibsql = (new Evaluation)->setRawAttributes(['scores' => $scores]);
        $fromSqlite = new Evaluation(['scores' => $scores]);

        $this->assertSame($scores, $fromLibsql->scores);
        $this->assertSame($scores, $fromLibsql->toArray()['scores']);
        $this->assertSame($scores, $fromSqlite->toArray()['scores']);
        $this->assertSame('[5,0,null,3]', $fromSqlite->getAttributes()['scores']);
    }

    public function test_administrators_can_record_their_assigned_advisories_and_evaluations(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $data = [
            'student' => 'Estudiante de Prueba', 'account' => '001234', 'career' => 'Ingeniería',
            'topic' => 'Expediente de prueba', 'city' => 'Tegucigalpa', 'defense_date' => '2026-11-27',
            'professional_id' => $admin->id, 'technical_id' => $teacher->id, 'jury_id' => null,
        ];

        $this->actingAs($admin)->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')->has('teachers', 3));
        $this->post('/expedientes', $data)->assertSessionHasNoErrors()->assertRedirect();
        $record = Expedient::firstOrFail();
        $url = '/expedientes/'.$record->id;

        $this->from($url)->patch($url, [...$data, 'technical_id' => $admin->id])
            ->assertSessionHasErrors('technical_id');
        $this->patch($url, [...$data, 'professional_id' => $otherAdmin->id, 'technical_id' => $admin->id])
            ->assertSessionHasNoErrors();
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->component('Expedient')->where('assignedRoles', ['technical']));

        $session = ['held_on' => '2026-11-27', 'starts_at' => '09:00', 'ends_at' => '10:00', 'review' => 'Revisión de prueba'];
        $this->post($url.'/asesorias/professional', $session)->assertForbidden();
        $this->post($url.'/asesorias/technical', $session)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('advisory_sessions', ['advisor_id' => $admin->id, 'role' => 'technical']);

        $scores = array_column(Rubrics::all()['technical']['criteria'], 'max');
        $this->put($url.'/evaluaciones/professional', [])->assertForbidden();
        $this->put($url.'/evaluaciones/technical', ['scores' => $scores, 'revision' => 0, 'finalize' => true])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('evaluations', ['evaluator_id' => $admin->id, 'subtotal' => 30]);
        $this->get('/docentes')->assertOk();
        $this->actingAs($teacher)->get($url)->assertForbidden();
    }

    public function test_assigned_teachers_capture_sessions_and_scores_and_export_institutional_documents(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$professional, $technical, $jury, $unassigned] = User::factory()->count(4)->create()->all();

        $data = [
            'student' => 'Estudiante de Prueba & Compañía', 'account' => '001234', 'career' => 'Ingeniería en Computación',
            'topic' => 'Prototipo de expedientes', 'city' => 'Tegucigalpa', 'defense_date' => '2026-11-27',
            'professional_id' => $professional->id, 'technical_id' => $technical->id, 'jury_id' => $jury->id,
        ];
        $this->actingAs($admin)->post('/expedientes', $data)->assertSessionHasNoErrors()->assertRedirect();
        $record = Expedient::firstOrFail();
        $url = '/expedientes/'.$record->id;
        $this->actingAs($unassigned)->get($url)->assertForbidden();
        $this->actingAs($professional)->patch($url, $data)->assertForbidden();
        $this->put($url.'/evaluaciones/technical', [])->assertForbidden();

        for ($index = 1; $index <= 4; $index++) {
            $this->post($url.'/asesorias/professional', [
                'held_on' => '2026-11-0'.$index, 'starts_at' => '09:00', 'ends_at' => '10:00',
                'review' => "Revisión {$index}\nResultados & hallazgos", 'observations' => null,
            ])->assertSessionHasNoErrors()->assertRedirect();
        }
        $this->assertDatabaseCount('advisory_sessions', 4);
        $word = $this->get($url.'/documentos/professional/docx')->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="REG-GAC-057-expediente-'.$record->id.'.docx"');
        $xml = $this->part($word->getContent(), 'word/document.xml', 'REG-GAC-057.docx');
        $this->assertSame(4, substr_count($xml, 'FECHA DE LA ASESORÍA'));
        $this->assertStringContainsString('Resultados &amp; hallazgos', $xml);
        $this->assertStringContainsString('001234', $xml);

        $rubrics = Rubrics::all();
        $professionalMax = array_column($rubrics['professional']['criteria'], 'max');
        $this->assertSame(60, array_sum($professionalMax));
        $draft = $professionalMax;
        $draft[0] = 0;
        $draft[1] = null;
        $body = ['scores' => $draft, 'revision' => 0, 'finalize' => false];
        $this->put($url.'/evaluaciones/professional', $body)->assertSessionHasNoErrors();
        $this->get($url.'/documentos/professional/xlsx')->assertConflict();
        $this->put($url.'/evaluaciones/professional', [...$body, 'revision' => 1, 'finalize' => true])->assertSessionHasErrors('scores.1');
        $professionalMax[0] = 6;
        $this->put($url.'/evaluaciones/professional', ['scores' => $professionalMax, 'revision' => 1, 'finalize' => true])->assertSessionHasErrors('scores.0');
        $professionalMax[0] = 5;
        $this->put($url.'/evaluaciones/professional', ['scores' => $professionalMax, 'revision' => 1, 'finalize' => true])->assertSessionHasNoErrors();
        $this->put($url.'/evaluaciones/professional', ['scores' => $professionalMax, 'revision' => 2, 'finalize' => false])->assertSessionHasErrors('revision');

        $juryMax = array_column($rubrics['jury']['criteria'], 'max');
        $this->actingAs($jury)->put($url.'/evaluaciones/jury', ['scores' => $juryMax, 'revision' => 0, 'finalize' => true])->assertSessionHasErrors('finalize');
        $technicalMax = array_column($rubrics['technical']['criteria'], 'max');
        $this->assertSame(30, array_sum($technicalMax));
        $this->actingAs($technical)->put($url.'/evaluaciones/technical', ['scores' => $technicalMax, 'revision' => 0, 'finalize' => true])->assertSessionHasNoErrors();
        $technicalExcel = $this->get($url.'/documentos/technical/xlsx')->assertOk();
        $this->assertStringContainsString('<t>001234</t>', $this->part($technicalExcel->getContent(), 'xl/worksheets/sheet1.xml', 'REG-GAC-056.xlsx'));
        $this->actingAs($jury)->put($url.'/evaluaciones/jury', ['scores' => $juryMax, 'revision' => 0, 'finalize' => true])->assertSessionHasNoErrors();

        $excel = $this->get($url.'/documentos/jury/xlsx')->assertOk();
        $xml = $this->part($excel->getContent(), 'xl/worksheets/sheet1.xml', 'REG-GAC-053.xlsx');
        $this->assertStringContainsString('<f>SUM(G19:G24)</f><v>100</v>', $xml);
        $this->assertStringContainsString('Estudiante de Prueba &amp; Compañía', $xml);

        config(['services.sharepoint' => [
            'tenant' => 'tenant', 'client' => 'client', 'secret' => 'secret', 'drive' => 'drive', 'folder' => 'Prueba',
        ]]);
        Http::preventStrayRequests();
        Http::fake([
            'login.microsoftonline.com/*' => Http::response(['access_token' => 'token']),
            'graph.microsoft.com/*' => Http::response(['id' => '123', 'webUrl' => 'https://example.sharepoint.com/file']),
        ]);
        $this->actingAs($admin)->post($url.'/documentos/jury/xlsx')->assertSessionHasNoErrors();
        $this->post($url.'/documentos/jury/xlsx')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('document_exports', 1);
    }

    private function part(string $bytes, string $part, string $filename): string
    {
        $path = tempnam(sys_get_temp_dir(), 'terna-test-');
        file_put_contents($path, $bytes);
        if ($directory = getenv('TERNA_TEST_EXPORTS')) {
            file_put_contents($directory.'/'.$filename, $bytes);
        }

        try {
            $archive = new ZipArchive;
            $this->assertTrue($archive->open($path));
            $xml = $archive->getFromName($part);
            $archive->close();
            $this->assertIsString($xml);

            return $xml;
        } finally {
            unlink($path);
        }
    }
}
