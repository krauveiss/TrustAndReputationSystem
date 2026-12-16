<?php

namespace Tests\Feature;

use App\Models\Reputation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleMessageChainTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_admin_can_change_a_user_role(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');

        $response = $this->actingAs($admin)->postJson('api/admin/change_user_role', [
            'user_id' => $user->id,
            'role' => Role::where('name', 'moderator')->value('id'),
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role_id' => Role::where('name', 'moderator')->value('id'),
        ]);
    }

    public function test_moderator_cannot_change_a_user_role(): void
    {
        $moderator = $this->userWithRole('moderator');
        $user = $this->userWithRole('user');

        $this->actingAs($moderator)
            ->postJson('api/admin/change_user_role', [
                'user_id' => $user->id,
                'role' => Role::where('name', 'moderator')->value('id'),
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role_id' => Role::where('name', 'user')->value('id'),
        ]);
    }

    public function test_regular_user_cannot_change_a_user_role(): void
    {
        $user = $this->userWithRole('user');
        $target = $this->userWithRole('user');

        $this->actingAs($user)
            ->postJson('api/admin/change_user_role', [
                'user_id' => $target->id,
                'role' => Role::where('name', 'moderator')->value('id'),
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'role_id' => Role::where('name', 'user')->value('id'),
        ]);
    }

    public function test_moderator_can_list_reports(): void
    {
        $this->actingAs($this->userWithRole('moderator'))
            ->getJson('api/moderation/reports')
            ->assertOk();
    }

    public function test_admin_can_list_reports(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->getJson('api/moderation/reports')
            ->assertOk();
    }

    public function test_regular_user_cannot_list_reports(): void
    {
        $this->actingAs($this->userWithRole('user'))
            ->getJson('api/moderation/reports')
            ->assertForbidden();
    }

    public function test_user_cannot_report_an_admin(): void
    {
        $reporter = $this->userWithRole('user');
        $admin = $this->userWithRole('admin');

        $this->actingAs($reporter)
            ->postJson('api/report', [
                'target_name' => $admin->name,
                'reason' => 'A valid report reason',
            ])
            ->assertBadRequest();

        $this->assertDatabaseMissing('reports', [
            'reporter_id' => $reporter->id,
            'target_user_id' => $admin->id,
        ]);
    }

    public function test_user_can_report_another_regular_user(): void
    {
        $reporter = $this->userWithRole('user');
        $target = $this->userWithRole('user');

        $this->actingAs($reporter)
            ->postJson('api/report', [
                'target_name' => $target->name,
                'reason' => 'A valid report reason',
            ])
            ->assertOk();

        $this->assertDatabaseHas('reports', [
            'reporter_id' => $reporter->id,
            'target_user_id' => $target->id,
            'reason' => 'A valid report reason',
        ]);
    }

    public function test_moderator_can_add_a_violation_to_a_regular_user(): void
    {
        $moderator = $this->userWithRole('moderator');
        $target = $this->userWithRole('user');
        Reputation::create([
            'user_id' => $target->id,
            'score' => 30,
            'level' => 'medium',
        ]);

        $this->actingAs($moderator)
            ->postJson('api/moderation/violation', [
                'user_id' => $target->id,
                'type' => 'spam',
                'severity' => 'minor',
            ])
            ->assertOk();

        $this->assertDatabaseHas('violations', [
            'user_id' => $target->id,
            'moderator_id' => $moderator->id,
            'type' => 'spam',
            'severity' => 'minor',
        ]);
    }

    public function test_new_moderator_role_grants_moderation_access(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('user');
        $moderatorRoleId = Role::where('name', 'moderator')->value('id');

        $this->actingAs($admin)
            ->postJson('api/admin/change_user_role', [
                'user_id' => $user->id,
                'role' => $moderatorRoleId,
            ])
            ->assertOk();

        $user->refresh();

        $this->actingAs($user)
            ->getJson('api/moderation/reports')
            ->assertOk();
    }

    private function userWithRole(string $roleName): User
    {
        return User::factory()->create([
            'role_id' => Role::where('name', $roleName)->value('id'),
        ]);
    }
}
