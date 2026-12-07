<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ClientAreaController extends Controller
{
    public function planning(Request $request)
    {
        $client = $request->user('client');

        return [
            'client' => $client,
            'sessions' => $client->sessions()->where('status', '!=', 'cancelled')->get(),
        ];
    }

    public function contactInfo(Request $request)
    {
        return [
            'contact' => config('coaching.contact'),
            'messages' => $request->user('client')->messages,
        ];
    }

    public function sendMessage(Request $request)
    {
        $data = $request->validate([
            'subject' => 'required|string|max:120',
            'body' => 'required|string|max:3000',
        ]);

        $message = $request->user('client')->messages()->create($data);

        return response()->json(['message' => $message], 201);
    }
}
