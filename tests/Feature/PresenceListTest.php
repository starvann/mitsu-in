<?php

namespace Tests\Feature;

use App\Models\Presence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresenceListTest extends TestCase
{
    use RefreshDatabase;

    public function test_presence_log_shows_twelve_months_for_selected_year(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        $user = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);
        app()->setLocale('id');

        Presence::create([
            'user_id' => $user->id,
            'status' => 'hadir',
            'created_at' => '2026-07-05 08:00:00',
            'updated_at' => '2026-07-05 08:00:00',
        ]);
        Presence::create([
            'user_id' => $user->id,
            'status' => 'alpha',
            'created_at' => '2025-07-05 08:00:00',
            'updated_at' => '2025-07-05 08:00:00',
        ]);

        $this->actingAs($admin)
            ->get('/dashboard/presences/'.$user->id.'?year=2026')
            ->assertOk()
            ->assertSee('Januari 2026')
            ->assertSee('Juli 2026')
            ->assertSee('Desember 2026')
            ->assertDontSee('Juli 2025');
    }

    public function test_non_admin_cannot_view_presence_log(): void
    {
        $student = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);

        $this->actingAs($student)
            ->get('/dashboard/presences/'.$student->id)
            ->assertForbidden();
    }

    public function test_legacy_user_list_routes_redirect_to_kelola_user(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);

        foreach (['students', 'referrals', 'admins', 'senseis'] as $path) {
            $this->actingAs($admin)
                ->get('/dashboard/'.$path)
                ->assertRedirect('/dashboard/users');
        }
    }
}
