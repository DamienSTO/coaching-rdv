<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $query = Client::withCount(['sessions as upcoming_sessions_count' => function ($q) {
            $q->where('starts_at', '>=', now())->where('status', 'planned');
        }]);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->q) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%$search%")
                    ->orWhere('last_name', 'like', "%$search%")
                    ->orWhere('phone', 'like', '%'.str_replace(' ', '', $search).'%');
            });
        }

        $clients = $query
            ->orderByRaw("CASE status WHEN 'to_call' THEN 0 WHEN 'called' THEN 1 ELSE 2 END")
            ->orderBy('call_at')
            ->get();

        return [
            'clients' => $clients,
            'stats' => [
                'to_call' => Client::where('status', 'to_call')->count(),
                'called' => Client::where('status', 'called')->count(),
                'paid' => Client::where('status', 'paid')->count(),
                'unread_messages' => ContactMessage::whereNull('read_at')->count(),
            ],
        ];
    }

    public function show(Client $client)
    {
        return ['client' => $client->load('sessions', 'messages')];
    }

    public function update(Request $request, Client $client)
    {
        $data = $request->validate([
            'first_name' => 'sometimes|required|string|max:60',
            'last_name' => 'sometimes|required|string|max:60',
            'phone' => ['sometimes', 'required', 'regex:/^\+?[0-9 .\-()]{8,20}$/'],
            'call_at' => 'sometimes|required|date_format:Y-m-d H:i',
            'status' => 'sometimes|required|in:to_call,called,paid',
            'notes' => 'sometimes|nullable|string|max:5000',
            'price_cents' => 'sometimes|nullable|integer|min:100',
        ]);

        if (isset($data['phone'])) {
            $data['phone'] = preg_replace('/[^0-9+]/', '', $data['phone']);
        }

        $client->fill($data);

        if ($client->status === 'paid' && ! $client->paid_at) {
            $client->paid_at = now();
        }

        $client->save();

        return ['client' => $client->load('sessions', 'messages')];
    }

    public function generateCode(Client $client)
    {
        $code = $client->generateAccessCode();

        return ['code' => $code, 'client' => $client->load('sessions', 'messages')];
    }

    public function destroy(Client $client)
    {
        $client->delete();

        return ['ok' => true];
    }
}
