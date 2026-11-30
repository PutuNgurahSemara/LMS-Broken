<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('Masuk');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'email' => 'testuser@kampuslms.test',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'testuser@kampuslms.test',
            'password' => 'password123',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create([
            'email' => 'testuser@kampuslms.test',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'testuser@kampuslms.test',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_user_dashboard_page_loads_content(): void
    {
        $mahasiswa = User::factory()->create([
            'name' => 'Mahasiswa Dashboard',
            'nim_nip' => '2026001',
            'role' => 'mahasiswa',
        ]);
        $dosen = User::factory()->create(['role' => 'dosen']);
        $course = Course::factory()->create([
            'code' => 'DASH101',
            'name' => 'Course Dashboard',
            'lecturer_id' => $dosen->id,
        ]);
        $course->students()->attach($mahasiswa->id);
        Assignment::factory()->create([
            'course_id' => $course->id,
            'title' => 'Tugas Dashboard',
            'due_at' => now()->addDay(),
        ]);

        $response = $this->actingAs($mahasiswa)->get('/dashboard');

        $response->assertOk()
            ->assertViewIs('dashboard.mahasiswa')
            ->assertSee('Mahasiswa Dashboard')
            ->assertSee('DASH101')
            ->assertSee('Course Dashboard')
            ->assertSee('Tugas Dashboard');
    }
}
