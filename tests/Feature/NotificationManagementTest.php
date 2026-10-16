<?php

namespace Tests\Feature;

use App\Filament\Pages\SendUserNotification as SendUserNotificationPage;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_clear_their_notifications_without_deleting_another_users_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $notificationId = (string) Str::uuid();
        $otherNotificationId = (string) Str::uuid();
        $user->notifications()->create([
            'id' => $notificationId,
            'type' => 'test',
            'data' => ['message' => 'Private notification'],
        ]);
        $otherUser->notifications()->create([
            'id' => $otherNotificationId,
            'type' => 'test',
            'data' => ['message' => 'Another user notification'],
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee(__('ui.clear_notifications'))
            ->assertSee('onsubmit="return confirm(', false);

        $this->actingAs($user)
            ->delete(route('notifications.destroy'))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('status', __('ui.notifications_cleared'));

        $this->assertDatabaseMissing('notifications', ['id' => $notificationId]);
        $this->assertDatabaseHas('notifications', ['id' => $otherNotificationId]);
    }

    public function test_guest_is_redirected_to_login_when_clearing_notifications(): void
    {
        $this->delete(route('notifications.destroy'))
            ->assertRedirect(route('login'));
    }

    public function test_supervisor_can_send_an_in_app_notification_to_selected_users(): void
    {
        $admin = Admin::factory()->create();
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();
        $otherUser = User::factory()->create();

        Livewire::actingAs($admin, 'admin')
            ->test(SendUserNotificationPage::class)
            ->fillForm([
                'recipient_type' => 'selected',
                'user_ids' => [$firstUser->id, $secondUser->id],
                'message' => 'تحديث مهم للمستخدمين',
            ])
            ->call('send')
            ->assertHasNoFormErrors();

        foreach ([$firstUser, $secondUser] as $user) {
            $this->assertDatabaseHas('notifications', [
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data->kind' => 'admin_message',
                'data->message' => 'تحديث مهم للمستخدمين',
            ]);
        }

        $this->assertDatabaseMissing('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $otherUser->id,
            'data->kind' => 'admin_message',
        ]);
    }

    public function test_supervisor_can_send_an_in_app_notification_to_all_public_users(): void
    {
        $admin = Admin::factory()->create();
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();
        $legacyAdminUser = User::factory()->create(['email' => $admin->email]);

        Livewire::actingAs($admin, 'admin')
            ->test(SendUserNotificationPage::class)
            ->fillForm([
                'recipient_type' => 'all',
                'message' => 'رسالة عامة',
            ])
            ->call('send')
            ->assertHasNoFormErrors();

        foreach ([$firstUser, $secondUser] as $user) {
            $this->assertDatabaseHas('notifications', [
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data->kind' => 'admin_message',
                'data->message' => 'رسالة عامة',
            ]);
        }

        $this->assertDatabaseMissing('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $legacyAdminUser->id,
            'data->kind' => 'admin_message',
        ]);
    }

    public function test_only_the_admin_guard_can_access_the_notification_page(): void
    {
        $url = SendUserNotificationPage::getUrl();

        $this->get($url)->assertRedirect('/supervisor/login');
        $this->actingAs(User::factory()->create(), 'web')
            ->get($url)
            ->assertRedirect('/supervisor/login');

        $this->actingAs(Admin::factory()->create(), 'admin')
            ->get($url)
            ->assertOk();
    }
}
