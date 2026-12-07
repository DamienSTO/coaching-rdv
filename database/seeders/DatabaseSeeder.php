<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('coaching.admin.password')) {
            $this->command->error('ADMIN_PASSWORD est vide dans le .env, compte admin non créé.');

            return;
        }

        User::updateOrCreate(
            ['email' => config('coaching.admin.email')],
            ['name' => 'Coach', 'password' => config('coaching.admin.password'), 'is_admin' => true],
        );

        if (! app()->environment('local') || Client::count() > 0) {
            return;
        }

        Client::create([
            'first_name' => 'Léa',
            'last_name' => 'Martin',
            'phone' => '+33612345678',
            'call_at' => now()->addDay()->setTime(10, 0),
            'status' => 'to_call',
        ]);

        Client::create([
            'first_name' => 'Hugo',
            'last_name' => 'Bernard',
            'phone' => '+33698765432',
            'call_at' => now()->subDays(2)->setTime(14, 30),
            'status' => 'called',
            'notes' => 'Objectif : reprise du sport. Intéressé par 8 séances.',
        ]);

        $sarah = Client::create([
            'first_name' => 'Sarah',
            'last_name' => 'Petit',
            'phone' => '+33711223344',
            'call_at' => now()->subWeek()->setTime(11, 0),
            'status' => 'paid',
            'notes' => 'Préparation semi-marathon.',
        ]);
        $sarah->paid_at = now()->subDays(5);
        $sarah->save();

        foreach ([1, 4, 8] as $i => $days) {
            $sarah->sessions()->create([
                'title' => 'Séance '.($i + 1),
                'starts_at' => now()->addDays($days)->setTime(18, 0),
                'duration_minutes' => 60,
            ]);
        }
    }
}
