<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function slots(Request $request)
    {
        $request->validate(['date' => 'required|date_format:Y-m-d']);

        return ['slots' => $this->getSlots($request->date)];
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:60',
            'last_name' => 'required|string|max:60',
            'phone' => ['required', 'regex:/^\+?[0-9 .\-()]{8,20}$/'],
            'call_at' => 'required|date_format:Y-m-d H:i',
        ], [
            'phone.regex' => 'Le numéro de téléphone n\'est pas valide.',
        ]);

        [$date, $time] = explode(' ', $data['call_at']);
        $slot = collect($this->getSlots($date))->firstWhere('time', $time);

        if (! $slot || ! $slot['available']) {
            throw ValidationException::withMessages(['call_at' => 'Ce créneau n\'est plus disponible.']);
        }

        $client = Client::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone' => preg_replace('/[^0-9+]/', '', $data['phone']),
            'call_at' => $data['call_at'],
            'status' => 'to_call',
        ]);

        return response()->json([
            'first_name' => $client->first_name,
            'call_at' => $client->call_at->format('Y-m-d H:i'),
        ], 201);
    }

    private function getSlots($date)
    {
        $day = Carbon::parse($date);
        $maxDay = Carbon::today()->addDays(config('coaching.booking_days_ahead'));

        if ($day->isWeekend() || $day->lt(Carbon::today()) || $day->gt($maxDay)) {
            return [];
        }

        $taken = Client::where('status', 'to_call')
            ->whereDate('call_at', $day)
            ->get()
            ->map(fn ($client) => $client->call_at->format('H:i'))
            ->toArray();

        $hours = config('coaching.call_hours');
        $current = $day->copy()->setTimeFromTimeString($hours['start']);
        $end = $day->copy()->setTimeFromTimeString($hours['end']);
        $minTime = now()->addHour();

        $slots = [];
        while ($current->lt($end)) {
            $slots[] = [
                'time' => $current->format('H:i'),
                'available' => $current->gt($minTime) && ! in_array($current->format('H:i'), $taken),
            ];
            $current->addMinutes($hours['step_minutes']);
        }

        return $slots;
    }
}
