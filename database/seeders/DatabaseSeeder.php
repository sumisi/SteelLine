<?php

namespace Database\Seeders;

use App\Models\Status;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (Status::TITLES as $title) {
            Status::firstOrCreate(['title' => $title]);
        }

        User::firstOrNew(['login' => 'administrator'])->forceFill([
            'lastname' => 'Главный',
            'firstname' => 'механик',
            'middlename' => null,
            'tel' => '+7 900 000-00-00',
            'email' => 'admin@steelline.local',
            'password' => 'administrator',
            'role' => 'admin',
        ])->save();
    }
}
