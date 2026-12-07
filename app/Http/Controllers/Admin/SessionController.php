<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\CoachingSession;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->from ? Carbon::parse($request->from)->startOfDay() : Carbon::today()->startOfWeek();
        $to = $request->to ? Carbon::parse($request->to)->endOfDay() : $from->copy()->addDays(6)->endOfDay();

        $sessions = CoachingSession::with('client')
            ->whereBetween('starts_at', [$from, $to])
            ->orderBy('starts_at')
            ->get();

        $calls = Client::where('status', 'to_call')
            ->whereBetween('call_at', [$from, $to])
            ->orderBy('call_at')
            ->get();

        return ['sessions' => $sessions, 'calls' => $calls];
    }

    public function store(Request $request, Client $client)
    {
        if (! $client->isPaid()) {
            throw ValidationException::withMessages(['client' => 'Le client doit avoir payé avant de planifier des séances.']);
        }

        $session = $client->sessions()->create($this->validateSession($request));

        return response()->json(['session' => $session], 201);
    }

    public function update(Request $request, CoachingSession $session)
    {
        $session->update($this->validateSession($request));

        return ['session' => $session];
    }

    public function destroy(CoachingSession $session)
    {
        $session->delete();

        return ['ok' => true];
    }

    private function validateSession(Request $request)
    {
        return $request->validate([
            'title' => 'required|string|max:120',
            'starts_at' => 'required|date_format:Y-m-d H:i',
            'duration_minutes' => 'required|integer|min:15|max:480',
            'status' => 'required|in:planned,done,cancelled',
            'notes' => 'nullable|string|max:2000',
        ]);
    }
}
