<?php

namespace Tests\Feature;

use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentTrackingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_document_submission_and_tracking_flow(): void
    {
        Storage::fake('public');

        // 1. Register pengaju baru -> otomatis role applicant & redirect ke /submissions
        $registerResponse = $this->post('/register', [
            'name' => 'Ani Wijaya',
            'email' => 'ani@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $registerResponse->assertRedirect(route('applicant.submissions.index'));
        $this->assertAuthenticated();
        $ani = User::where('email', 'ani@example.com')->firstOrFail();
        $this->assertSame('applicant', $ani->role);

        // Pengaju tidak boleh mengakses rute admin (403)
        $this->get(route('admin.submissions.index'))->assertForbidden();

        // 2. Pengaju submit berkas baru
        $applicantFile = UploadedFile::fake()->create('surat-permohonan.pdf', 200, 'application/pdf');
        $storeResponse = $this->post(route('applicant.submissions.store'), [
            'title' => 'Permohonan Surat Aktif',
            'category' => 'Surat Keterangan',
            'description' => 'Untuk keperluan beasiswa.',
            'applicant_file' => $applicantFile,
        ]);

        $submission = Submission::where('user_id', $ani->id)->firstOrFail();
        $storeResponse->assertRedirect(route('applicant.submissions.show', $submission));
        $this->assertMatchesRegularExpression('/^DOC-\d{8}-[A-Z0-9]{4}$/', $submission->tracking_code);
        $this->assertSame('submitted', $submission->status);
        Storage::disk('public')->assertExists($submission->applicant_file_path);
        $this->assertDatabaseHas('submission_logs', [
            'submission_id' => $submission->id,
            'actor_id' => $ani->id,
            'status' => 'submitted',
        ]);

        // 3. Pengaju lain tidak boleh melihat atau mengunduh berkas Ani (403)
        $otherApplicant = User::factory()->create(['role' => 'applicant']);
        $this->actingAs($otherApplicant);
        $this->get(route('applicant.submissions.show', $submission))->assertForbidden();
        $this->get(route('submissions.download.applicant', $submission))->assertForbidden();
        $this->get(route('submissions.preview.applicant', $submission))->assertForbidden();

        // Logout
        $this->post('/logout')->assertRedirect(route('login'));

        // 4. Login Admin -> redirect ke /admin/submissions
        $admin = User::factory()->create([
            'email' => 'admin-test@example.com',
            'role' => 'admin',
        ]);
        $loginAdmin = $this->post('/login', [
            'email' => 'admin-test@example.com',
            'password' => 'password',
        ]);
        $loginAdmin->assertRedirect(route('admin.submissions.index'));

        // Admin tidak boleh mengakses rute applicant (403)
        $this->get(route('applicant.submissions.index'))->assertForbidden();

        // 5. Admin update status menjadi approved & upload berkas balasan
        $replyFile = UploadedFile::fake()->create('surat-balasan-resmi.pdf', 150, 'application/pdf');
        $updateResponse = $this->put(route('admin.submissions.update', $submission), [
            'user_id' => $ani->id,
            'title' => $submission->title,
            'category' => $submission->category,
            'description' => $submission->description,
            'status' => 'approved',
            'admin_note' => 'Sudah disetujui dan ditandatangani.',
            'reply_file' => $replyFile,
        ]);
        $updateResponse->assertRedirect(route('admin.submissions.edit', $submission));

        $submission->refresh();
        $this->assertSame('approved', $submission->status);
        $this->assertNotNull($submission->reply_file_path);
        Storage::disk('public')->assertExists($submission->reply_file_path);
        $this->assertDatabaseHas('submission_logs', [
            'submission_id' => $submission->id,
            'actor_id' => $admin->id,
            'status' => 'approved',
            'note' => 'Sudah disetujui dan ditandatangani.',
        ]);

        // 6. Pengaju (Ani) mengunduh berkas pengajuan & berkas balasan
        $this->actingAs($ani);
        $this->get(route('applicant.submissions.show', $submission))
            ->assertOk()
            ->assertSee('Download Berkas Balasan');
        $this->get(route('submissions.download.applicant', $submission))->assertOk();
        $this->get(route('submissions.download.reply', $submission))->assertOk();
        $this->get(route('submissions.preview.applicant', $submission))->assertOk();
        $this->get(route('submissions.preview.reply', $submission))->assertOk();

        // 7. Admin menghapus pengajuan -> record & kedua file fisik ikut terhapus
        $this->actingAs($admin);
        $applicantPath = $submission->applicant_file_path;
        $replyPath = $submission->reply_file_path;

        $this->delete(route('admin.submissions.destroy', $submission))
            ->assertRedirect(route('admin.submissions.index'));

        $this->assertDatabaseMissing('submissions', ['id' => $submission->id]);
        Storage::disk('public')->assertMissing($applicantPath);
        Storage::disk('public')->assertMissing($replyPath);
    }
}
