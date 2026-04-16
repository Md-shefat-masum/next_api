<?php

namespace Database\Seeders;

use App\Models\PermittedHost;
use Illuminate\Database\Seeder;

class PermittedHostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $hosts = [
            [
                'host' => 'localhost:8090',
                'description' => 'Local development server on port 8090',
                'is_active' => true,
            ],
            [
                'host' => '127.0.0.1:8090',
                'description' => 'Local development server (IP) on port 8090',
                'is_active' => true,
            ],
        ];

        foreach ($hosts as $host) {
            PermittedHost::firstOrCreate(
                ['host' => $host['host']],
                $host
            );
        }
    }
}
