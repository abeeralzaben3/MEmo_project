<?php

namespace Tests\Feature;

use App\Models\Specialist;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LandingAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        (require glob(database_path('migrations/*_create_notifications_table.php'))[0])->up();
        // Exercise the real auth schemas without running unrelated MySQL-only migrations.
        foreach ([
            '0001_01_01_000000_create_users_table',
            '2026_11_28_141026_create_children_table',
            '2026_11_28_141049_create_specialists_table',
            '2026_11_28_142303_create_parent_child_table',
            '2026_12_06_211236_add_missing_credential_columns_to_specialists_table',
        ] as $migration) {
            (require database_path("migrations/{$migration}.php"))->up();
        }
    }

    public function test_landing_renders_the_dialog_and_csrf_protected_forms(): void
    {
        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('data-auth-open="login"', false)
            ->assertSee('data-auth-open="register"', false)
            ->assertSee('action="'.route('landing.login').'"', false)
            ->assertSee('action="'.route('landing.register').'"', false)
            ->assertSee('name="_token"', false)
            ->assertDontSee('memo-frontend/login.html')
            ->assertDontSee('memo-frontend/register.html');
    }

    public function test_parent_can_register_and_log_in_under_the_stored_role(): void
    {
        $data = $this->registration();
        $this->postJson(route('landing.register'), $data)->assertCreated();
        $user = User::where('email', $data['email'])->firstOrFail();
        $this->assertSame('parent', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertDatabaseCount('specialists', 0);

        $this->postJson(route('landing.login'), [
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'admin',
        ])->assertOk()
            ->assertJsonPath('message', 'Logged in.')
            ->assertJsonPath('redirect', route('family.space'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('family.space'))
            ->assertOk()
            ->assertSee($user->full_name)
            ->assertSee('href="'.route('family.conversations').'"', false)
            ->assertSee('href="'.route('child.home').'"', false)
            ->assertDontSee('Child Space is coming soon');
        $this->withoutVite()->get(route('child.home'))
            ->assertOk()
            ->assertSee('Add a child profile to get started');
    }

    public function test_family_space_redirects_guests_to_sign_in(): void
    {
        $this->get(route('family.space'))->assertRedirect(route('landing', ['login' => 'public']));
    }

    public function test_specialist_certificate_requires_pdf_content_and_extension(): void
    {
        $data = $this->registration('specialist');
        foreach ([['photo.png', 'image/png'], ['photo.pdf', 'image/png'], ['file.jpg', 'application/pdf']] as [$name, $mime]) {
            $this->postJson(route('landing.register'), $data + [
                'credential' => UploadedFile::fake()->create($name, 8, $mime),
            ])->assertJsonValidationErrors('credential');
        }
    }

    public function test_rejection_requires_a_reason_and_shows_it_only_after_valid_credentials(): void
    {
        Storage::fake('local');
        $admin = $this->existingAccount('admin');
        $data = $this->registration('specialist');
        $this->post(route('landing.register'), $data + [
            'specialization' => 'Speech',
            'qualification' => 'BA',
            'experience_years' => 2,
            'credential' => UploadedFile::fake()->create('proof.pdf', 8, 'application/pdf'),
        ], ['Accept'=>'application/json'])->assertCreated();
        $this->assertDatabaseHas('notifications', ['user_id'=>$admin->id,'type'=>'specialist.verification.pending']);
        $profile = Specialist::sole();
        $url = route('api.admin.specialists.verification.update', $profile);
        $this->actingAs($admin)->patchJson($url, ['verification_status'=>'rejected'])
            ->assertJsonValidationErrors('verification_note');
        $this->patchJson($url, ['verification_status'=>'rejected','verification_note'=>'Certificate expired.'])->assertOk();
        $this->assertDatabaseHas('notifications', ['user_id'=>$profile->user_id,'type'=>'specialist.verification.rejected']);
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->postJson(route('landing.login'), ['email'=>$data['email'],'password'=>'wrong-password'])
            ->assertUnprocessable()->assertDontSee('Certificate expired.');
        $this->postJson(route('landing.login'), ['email'=>$data['email'],'password'=>$data['password']])
            ->assertUnprocessable()->assertSee('Certificate expired.');
        $this->assertGuest();
    }

    public function test_specialist_application_enters_the_review_queue_and_only_approved_specialists_can_log_in(): void
    {
        Storage::fake('local');
        $data = $this->registration('specialist');
        $credentials = ['email' => $data['email'], 'password' => $data['password']];

        $this->postJson(route('landing.register'), $data)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['specialization', 'qualification', 'experience_years', 'credential']);
        $this->assertDatabaseCount('users', 0);

        $this->post(route('landing.register'), $data + [
            'specialization' => 'Early learning',
            'qualification' => 'Education degree',
            'experience_years' => 3,
            'credential' => UploadedFile::fake()->create('credential.pdf', 8, 'application/pdf'),
            'verification_status' => 'approved',
        ], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('verification_status', 'pending');

        $profile = Specialist::sole();
        $this->assertSame('specialist', $profile->user->role);
        $this->assertSame('pending', $profile->verification_status);
        Storage::disk('local')->assertExists($profile->credential_document_path);

        $this->postJson(route('landing.login'), $credentials)
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Your specialist application is pending review.');
        $this->assertGuest();

        $admin = $this->existingAccount('admin');
        $this->actingAs($admin)->getJson(route('api.admin.specialists.index', ['status' => 'pending']))
            ->assertOk()->assertJsonFragment(['id' => $profile->id, 'verification_status' => 'pending']);
        $this->patchJson(route('api.admin.specialists.verification.update', $profile), [
            'verification_status' => 'approved',
            'approved_scope' => 'Early learning',
        ])->assertOk()->assertJsonPath('verification_status', 'approved');
        Auth::forgetGuards();
        Auth::shouldUse('web');

        $this->postJson(route('landing.login'), $credentials)->assertOk();
        $this->assertAuthenticatedAs($profile->user);
    }

    public function test_public_admin_registration_and_login_are_rejected_and_legacy_admin_login_still_works(): void
    {
        $data = $this->registration('admin');
        $this->postJson(route('landing.register'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertDatabaseCount('users', 0);

        $admin = $this->existingAccount('admin');
        $credentials = ['email' => $admin->email, 'password' => $data['password']];
        $this->postJson(route('landing.login'), $credentials)
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest();

        $this->postJson(route('login'), $credentials)
            ->assertOk()->assertExactJson(['message' => 'Logged in.']);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_inactive_parent_cannot_log_in(): void
    {
        $parent = $this->existingAccount('parent', 'inactive');
        $this->postJson(route('landing.login'), ['email' => $parent->email, 'password' => 'memo-test-password'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest();
    }

    private function registration(string $role = 'parent'): array
    {
        return [
            'full_name' => 'Memo Test',
            'email' => 'memo-test@example.com',
            'username' => 'memo_test',
            'role' => $role,
            'password' => 'memo-test-password',
            'password_confirmation' => 'memo-test-password',
        ];
    }

    private function existingAccount(string $role, string $status = 'active'): User
    {
        $user = new User([
            'full_name' => 'Existing Account',
            'email' => "{$role}@example.com",
            'username' => $role,
            'password' => 'memo-test-password',
        ]);
        $user->role = $role;
        $user->status = $status;
        $user->save();

        return $user;
    }
}
