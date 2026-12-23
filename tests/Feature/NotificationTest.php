<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\NewUserRegistered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_notifications_and_honours_etag(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        $admin->notify(new NewUserRegistered(User::factory()->create()));

        $response = $this->actingAs($admin)
            ->getJson('/dashboard/notifications')
            ->assertOk()
            ->assertJsonPath('unreadCount', 1)
            ->assertJsonCount(1, 'notifications');

        $etag = $response->headers->get('ETag');
        $this->assertNotNull($etag);

        $this->actingAs($admin)
            ->getJson('/dashboard/notifications', ['If-None-Match' => $etag])
            ->assertStatus(304);
    }

    public function test_mark_as_read_validates_uuid_and_marks_notification(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin', 'status' => 'accepted']);
        $admin->notify(new NewUserRegistered(User::factory()->create()));
        $notification = $admin->notifications()->firstOrFail();

        $this->actingAs($admin)
            ->postJson('/dashboard/notifications/not-a-uuid/read')
            ->assertNotFound();

        $this->actingAs($admin)
            ->postJson('/dashboard/notifications/'.$notification->id.'/read')
            ->assertNoContent();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_non_admin_cannot_read_notifications(): void
    {
        $student = User::factory()->create(['role' => 'stdn', 'status' => 'accepted']);

        $this->actingAs($student)->getJson('/dashboard/notifications')->assertForbidden();
    }
}
