<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Seed the baseline roles and permissions.
     */
    public function run(): void
    {
        $permissions = [
            'posts.view',
            'posts.create',
            'posts.update',
            'posts.delete',
            'categories.manage',
            'menus.manage',
            'users.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        $admin = Role::findOrCreate('admin');
        $admin->syncPermissions($permissions);

        $editor = Role::findOrCreate('editor');
        $editor->syncPermissions(['posts.view', 'posts.create', 'posts.update', 'categories.manage', 'menus.manage']);

        $author = Role::findOrCreate('author');
        $author->syncPermissions(['posts.view', 'posts.create', 'posts.update']);

        Role::findOrCreate('api-client')->syncPermissions(['posts.view']);
    }
}
