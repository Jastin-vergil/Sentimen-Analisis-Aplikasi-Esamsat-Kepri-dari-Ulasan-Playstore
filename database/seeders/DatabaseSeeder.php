<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        User::updateOrCreate(['email' => 'admin@esamsat.test'], ['name' => 'Admin', 'role' => 'admin', 'password' => Hash::make('password')]);
        User::updateOrCreate(['email' => 'peneliti@esamsat.test'], ['name' => 'Peneliti', 'role' => 'peneliti', 'password' => Hash::make('password')]);
    }
}