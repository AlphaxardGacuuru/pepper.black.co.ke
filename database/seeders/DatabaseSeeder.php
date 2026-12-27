<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (config("app.env") == "production") {
            $this->call([
                RoleSeeder::class,
                AdminUserSeeder::class,
                BlackPotSeeder::class,
            ]);
        } else {
            $this->call([
                RoleSeeder::class,
                AdminUserSeeder::class,
                BlackPotSeeder::class,
                UserSeeder::class,
                StoreSeeder::class,
            ]);
        }
    }
}
