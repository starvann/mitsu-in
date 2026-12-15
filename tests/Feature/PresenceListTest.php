<?php

namespace Tests\Feature;

use App\Models\Presence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresenceListTest extends TestCase
{
    use RefreshDatabase;

    public function test_presence_log_is_paginated_by_month(): void
    {
        $admin = User::factory()->create(['role' => 'admn', 'status' => 'accepted']);
        $user = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);
        app()->setLocale('id');

        foreach (['2026-01-05', '2026-02-05', '2026-03-05', '2026-04-05', '2026-05-05', '2026-06-05', '2026-07-05'] as $date) {
            Presence::create([
                'user_id' => $user->id,
                'status' => 'hadir',
                'created_at' => $date.' 08:00:00',
                'updated_at' => $date.' 08:00:00',
            ]);
        }

        $this->actingAs($admin)
            ->get('/dashboard/presences/'.$user->id)
            ->assertOk()
            ->assertSee('Juli 2026')
            ->assertDontSee('Januari 2026');

        $this->actingAs($admin)
            ->get('/dashboard/presences/'.$user->id.'?page=2')
            ->assertOk()
            ->assertSee('Januari 2026')
            ->assertDontSee('Juli 2026');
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
        $admin = User::factory()->create(['role' => 'admn', 'status' => 'accepted']);

        foreach (['students', 'referrals', 'admins', 'senseis'] as $path) {
            $this->actingAs($admin)
                ->get('/dashboard/'.$path)
                ->assertRedirect('/dashboard/users');
        }
    }
}
