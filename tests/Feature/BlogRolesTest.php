<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Panel;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\BlogTestCase;

class BlogRolesTest extends BlogTestCase
{
    public function test_role_seeding_is_idempotent_and_assigns_expected_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->assertSame(4, Role::count());
        $this->assertSame(7, Permission::count());
        $this->assertTrue(Role::findByName('admin')->hasPermissionTo('posts.delete'));
        $this->assertFalse(Role::findByName('editor')->hasPermissionTo('posts.delete'));
        $this->assertTrue(Role::findByName('editor')->hasPermissionTo('menus.manage'));
        $this->assertFalse(Role::findByName('author')->hasPermissionTo('menus.manage'));
        $this->assertSame(['posts.view'], Role::findByName('api-client')->permissions->pluck('name')->all());
    }

    public function test_only_management_roles_can_access_the_filament_panel(): void
    {
        $panel = Panel::make()->id('admin');
        $user = User::factory()->create();
        $this->assertFalse($user->canAccessPanel($panel));
        foreach (['admin' => true, 'editor' => true, 'author' => false, 'api-client' => false] as $role => $allowed) {
            $user->syncRoles([$role]);
            $this->assertSame($allowed, $user->canAccessPanel($panel));
        }
    }

    public function test_filament_resource_list_pages_render_for_an_admin(): void
    {
        $this->signInAs();
        foreach (['users', 'roles', 'permissions'] as $resource) {
            $this->get("/control/{$resource}")->assertOk();
        }
    }

    public function test_sanctum_tokens_are_created_with_explicit_abilities(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('Read API', ['posts.view']);
        $this->assertSame(['posts.view'], $token->accessToken->abilities);
        $this->assertCount(1, $user->tokens);
        $this->assertNotEmpty($token->plainTextToken);
    }
}
