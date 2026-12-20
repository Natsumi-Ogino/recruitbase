<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\JobPosition;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\JobPositionSeeder;
use Database\Seeders\StatusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ApplicantCreationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seed([StatusSeeder::class, JobPositionSeeder::class]);
    }

    public function test_guest_cannot_view_or_submit_registration_form(): void
    {
        $this->get('/applicants/create')->assertRedirect('/login');
        $this->post('/applicants', $this->validPayload())->assertRedirect('/login');
        $this->assertDatabaseCount('applicants', 0);
    }

    public function test_registration_form_shows_master_data_without_automatic_selection(): void
    {
        $this->getAsAuthenticatedUser('/applicants/create')
            ->assertOk()
            ->assertSee('実在する人物の個人情報は入力しないでください。')
            ->assertSee('選択してください')
            ->assertViewHas('jobPositions', fn ($items): bool => $items->count() === 7)
            ->assertViewHas('statuses', fn ($items): bool => $items->count() === 7);
    }

    public function test_all_fields_can_be_registered_and_normalized(): void
    {
        $payload = $this->validPayload([
            'name' => '　山田 花子　',
            'name_kana' => '　ヤマダ・ハナコ　',
            'email' => ' HANAKO@EXAMPLE.COM ',
            'phone' => '０９０－１２３４－５６７８',
            'university' => '　架空大学　',
            'faculty' => '　工学部　',
            'interview_date' => today()->addWeek()->toDateString(),
            'notes' => '　採用担当者向けメモ　',
            'lock_version' => 999,
            'deleted_at' => now(),
        ]);

        $response = $this->postAsAuthenticatedUser('/applicants', $payload);
        $applicant = Applicant::query()->sole();

        $response->assertRedirect(route('applicants.show', $applicant))
            ->assertSessionHas('success', '応募者を登録しました。');
        $this->assertSame('山田 花子', $applicant->name);
        $this->assertSame('ヤマダ・ハナコ', $applicant->name_kana);
        $this->assertSame('hanako@example.com', $applicant->email);
        $this->assertSame('090-1234-5678', $applicant->phone);
        $this->assertSame('架空大学', $applicant->university);
        $this->assertSame('工学部', $applicant->faculty);
        $this->assertSame('採用担当者向けメモ', $applicant->notes);
        $this->assertSame(0, $applicant->lock_version);
        $this->assertNull($applicant->deleted_at);

        $this->getAsAuthenticatedUser(route('applicants.show', $applicant))->assertSee('応募者を登録しました。');
        $this->getAsAuthenticatedUser(route('applicants.show', $applicant))->assertDontSee('応募者を登録しました。');
    }

    public function test_required_fields_are_validated(): void
    {
        $this->postAsAuthenticatedUser('/applicants', [])
            ->assertInvalid(['name', 'name_kana', 'email', 'job_position_id', 'application_date', 'status_id']);

        $this->assertDatabaseCount('applicants', 0);
    }

    public function test_kana_and_foreign_keys_are_validated(): void
    {
        $this->postAsAuthenticatedUser('/applicants', $this->validPayload([
            'name_kana' => 'やまだ はなこ',
            'job_position_id' => 999999,
            'status_id' => 999999,
        ]))->assertInvalid(['name_kana', 'job_position_id', 'status_id']);
    }

    public function test_email_must_be_unique_including_soft_deleted_applicants(): void
    {
        $existing = Applicant::factory()->create([
            'email' => 'duplicate@example.com',
            'job_position_id' => $this->jobPosition()->id,
            'status_id' => $this->documentScreeningStatus()->id,
        ]);
        $existing->delete();

        $this->postAsAuthenticatedUser('/applicants', $this->validPayload([
            'email' => ' DUPLICATE@EXAMPLE.COM ',
        ]))->assertInvalid(['email']);

        $this->assertSame(1, Applicant::withTrashed()->count());
    }

    public function test_phone_accepts_domestic_and_international_formats_and_rejects_invalid_values(): void
    {
        $this->postAsAuthenticatedUser('/applicants', $this->validPayload([
            'email' => 'domestic@example.com',
            'phone' => '(03) 1234-5678',
        ]))->assertValid();

        $this->postAsAuthenticatedUser('/applicants', $this->validPayload([
            'email' => 'international@example.com',
            'phone' => '+81 90 1234 5678',
        ]))->assertValid();

        $this->postAsAuthenticatedUser('/applicants', $this->validPayload([
            'email' => 'invalid@example.com',
            'phone' => '0123-ABC-567',
        ]))->assertInvalid(['phone']);
    }

    public function test_application_date_cannot_be_in_the_future(): void
    {
        $this->postAsAuthenticatedUser('/applicants', $this->validPayload([
            'application_date' => today()->addDay()->toDateString(),
        ]))->assertInvalid(['application_date']);
    }

    public function test_interview_scheduled_status_requires_a_current_or_future_interview_date(): void
    {
        $payload = $this->validPayload(['status_id' => $this->interviewScheduledStatus()->id]);

        $this->postAsAuthenticatedUser('/applicants', [...$payload, 'interview_date' => null])
            ->assertInvalid(['interview_date']);
        $this->postAsAuthenticatedUser('/applicants', [...$payload, 'interview_date' => today()->subDay()->toDateString()])
            ->assertInvalid(['interview_date']);
        $this->postAsAuthenticatedUser('/applicants', [...$payload, 'interview_date' => today()->toDateString()])
            ->assertValid();
    }

    public function test_other_status_can_retain_an_optional_interview_date(): void
    {
        $response = $this->postAsAuthenticatedUser('/applicants', $this->validPayload([
            'interview_date' => today()->subMonth()->toDateString(),
        ]));

        $response->assertValid();
        $this->assertTrue(Applicant::query()->sole()->interview_date->equalTo(today()->subMonth()));
    }

    public function test_html_in_notes_is_escaped_on_detail_page(): void
    {
        $this->postAsAuthenticatedUser('/applicants', $this->validPayload([
            'notes' => '<script>alert("xss")</script>',
        ]))->assertValid();

        $applicant = Applicant::query()->sole();
        $this->getAsAuthenticatedUser(route('applicants.show', $applicant))
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("xss")</script>', false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_replace([
            'name' => '山田 花子',
            'name_kana' => 'ヤマダ ハナコ',
            'email' => 'hanako@example.com',
            'phone' => null,
            'university' => null,
            'faculty' => null,
            'job_position_id' => $this->jobPosition()->id,
            'application_date' => today()->toDateString(),
            'status_id' => $this->documentScreeningStatus()->id,
            'interview_date' => null,
            'notes' => null,
        ], $overrides);
    }

    private function getAsAuthenticatedUser(string $uri): TestResponse
    {
        $now = now()->timestamp;

        return $this->withSession(['auth.login_at' => $now, 'auth.last_activity_at' => $now])
            ->actingAs(User::factory()->create())
            ->get($uri);
    }

    /** @param array<string, mixed> $data */
    private function postAsAuthenticatedUser(string $uri, array $data): TestResponse
    {
        $now = now()->timestamp;

        return $this->withSession(['auth.login_at' => $now, 'auth.last_activity_at' => $now])
            ->actingAs(User::factory()->create())
            ->post($uri, $data);
    }

    private function jobPosition(): JobPosition
    {
        return JobPosition::query()->where('code', 'engineer')->firstOrFail();
    }

    private function documentScreeningStatus(): Status
    {
        return Status::query()->where('code', 'document_screening')->firstOrFail();
    }

    private function interviewScheduledStatus(): Status
    {
        return Status::query()->where('code', 'interview_scheduled')->firstOrFail();
    }
}
