<?php

namespace Tests\Feature;

use App\Models\Setting;
use Tests\TestCase;

class DeveloperPortalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.billing_suspended' => false]);
        Setting::updateOrCreate(['key' => 'billing_suspended'], ['value' => '0']);
    }

    public function test_developer_gateway_shows_login_screen(): void
    {
        $response = $this->get('/skillance-control');

        $response->assertStatus(200);
        $response->assertSee('Skillance Gateway');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_developer_auth_fails_with_wrong_key(): void
    {
        $response = $this->from('/skillance-control')->post('/skillance-control/auth', [
            'secret_key' => 'wrong-passphrase',
        ]);

        $response->assertRedirect('/skillance-control');
        $response->assertSessionHasErrors('secret_key');
    }

    public function test_developer_auth_succeeds_with_valid_key(): void
    {
        $masterKey = (string) config('app.skillance_dev_key');

        $response = $this->post('/skillance-control/auth', [
            'secret_key' => $masterKey,
        ]);

        $response->assertRedirect('/skillance-control/dashboard');
        $this->assertTrue(session('skillance_dev_authenticated'));
    }

    public function test_previously_gated_modules_are_accessible_for_free(): void
    {
        Setting::updateOrCreate(['key' => 'feature_spp_billing'], ['value' => '0']);
        Setting::updateOrCreate(['key' => 'feature_absensi_guru'], ['value' => '0']);
        Setting::updateOrCreate(['key' => 'feature_kelulusan_skl'], ['value' => '0']);

        $operator = \App\Models\Operator::create([
            'name' => 'Operator Test',
            'username' => uniqid('op_free_'),
            'password' => bcrypt('password'),
            'role' => 'SMP',
        ]);

        $this->actingAs($operator, 'operator')->get('/tu/billing')->assertStatus(200);
        $this->actingAs($operator, 'operator')->get('/tu/teacher-attendance')->assertStatus(200)
            ->assertDontSee('FITUR PRO')
            ->assertDontSee('(PRO)');
        $this->actingAs($operator, 'operator')->get('/tu/graduations')->assertStatus(200);
        $this->actingAs($operator, 'operator')->get('/tu/cbt')->assertStatus(200)
            ->assertSee('CBT Ujian Online');
        $this->actingAs($operator, 'operator')->get('/tu/whatsapp-gateway')->assertStatus(200)
            ->assertSee('WhatsApp Gateway');
    }

    public function test_sidebar_displays_all_modules_without_pro_badges_or_locks(): void
    {
        Setting::updateOrCreate(['key' => 'feature_absensi_guru'], ['value' => '0']);
        Setting::updateOrCreate(['key' => 'feature_spp_billing'], ['value' => '0']);
        Setting::updateOrCreate(['key' => 'feature_kelulusan_skl'], ['value' => '0']);

        $operator = \App\Models\Operator::create([
            'name' => 'Operator Sidebar Test',
            'username' => uniqid('op_side_'),
            'password' => bcrypt('password'),
            'role' => 'SMP',
        ]);

        $response = $this->actingAs($operator, 'operator')->get('/tu/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Kelulusan & SKL', false);
        $response->assertSee('Presensi Guru & GTK', false);
        $response->assertSee('Tagihan & SPP Siswa', false);
        $response->assertSee('WhatsApp Gateway');
        $response->assertSee('CBT Ujian Online');
        $response->assertSee('Full Edition');
        $response->assertDontSee('simsProModal');
        $response->assertDontSee('openProModal');
        $response->assertDontSee('FITUR PRO');
        $response->assertDontSee('Enterprise Pro');
        $response->assertDontSee('fa-lock');
    }

    public function test_principal_and_teacher_sidebars_and_public_layout_have_no_pro_locks(): void
    {
        $principal = \App\Models\Operator::factory()->create([
            'role_operator' => 'Kepala Sekolah',
        ]);

        $principalResponse = $this->actingAs($principal, 'operator')->get('/principal/dashboard');
        $principalResponse->assertStatus(200);
        $principalResponse->assertSee('Kelulusan Siswa');
        $principalResponse->assertSee('CBT Ujian Online');
        $principalResponse->assertSee('WhatsApp Gateway');
        $principalResponse->assertDontSee('simsProModal');
        $principalResponse->assertDontSee('openProModal');
        $principalResponse->assertDontSee('fa-lock');

        $teacher = \App\Models\Teacher::factory()->create([
            'homeroom_class' => 'Kelas 9A',
        ]);

        $teacherResponse = $this->actingAs($teacher, 'teacher')->get('/teacher/dashboard');
        $teacherResponse->assertStatus(200);
        $teacherResponse->assertSee('Kelulusan Siswa');
        $teacherResponse->assertDontSee('simsProModal');
        $teacherResponse->assertDontSee('openProModal');
        $teacherResponse->assertDontSee('fa-lock');

        $publicResponse = $this->get('/');
        $publicResponse->assertStatus(200);
        $publicResponse->assertSee('Full Edition');
        $publicResponse->assertDontSee('Enterprise Pro');
    }

    public function test_favicon_renders_uploaded_school_logo(): void
    {
        Setting::updateOrCreate(
            ['key' => 'school_logo'],
            ['value' => 'logos/smp2_custom_logo.png']
        );

        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('storage/logos/smp2_custom_logo.png');
    }

    public function test_favicon_renders_fallback_when_logo_empty(): void
    {
        Setting::updateOrCreate(
            ['key' => 'school_logo'],
            ['value' => null]
        );

        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Logo_of_Ministry_of_Education_and_Culture_of_Republic_of_Indonesia.svg');
    }
}
