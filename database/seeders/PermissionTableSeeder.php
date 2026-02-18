<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

class PermissionTableSeeder extends Seeder
{
    public function run()
    {
        DB::beginTransaction();
        try {
        // Define permissions with categories
        $permissions = [
            'Users' => [
                'create-user',
                'edit-user',
                'view-user',
                'delete-user',
                'list-user'
            ],
            'Roles' => [
                'create-role',
                'edit-role',
                'view-role',
                'delete-role',
                'list-role'
            ],
            // Add more permission categories and permissions as needed
        ];

        foreach ($permissions as $category => $categoryPermissions) {
            foreach ($categoryPermissions as $permission) {
                Permission::firstOrCreate(
                    ['name' => $permission],
                    [
                        'category' => $category,
                        'guard_name' => 'web'
                    ]
                );
            }
        }

        DB::commit();
    } catch (\Exception $e) {
        DB::rollback();
        throw $e;
    }
    }
}
