<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // วิศวกรทดสอบของ EDL-Gen (ข้อมูลจำลอง)
        User::factory()->create([
            'name'     => 'Somphone Engineer',
            'email'    => 'engineer@edlgen.la',
            'password' => Hash::make('password123'),
        ]);

        $this->call([
            PowerPlantSeeder::class
        ]);
    }
}