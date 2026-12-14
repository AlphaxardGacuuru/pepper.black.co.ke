<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $roles = collect([
            "Super Admin",
            "Admin",
            "Kitchen Manager",
            "Menu Manager",
            "Orders Manager",
            "Cook",
            "Delivery",
        ]);

        $roles->each(function($role) {
            Role::updateOrCreate(
                ["name" => $role],
                ["guard_name" => "web"]
            );
        });
    }
}
