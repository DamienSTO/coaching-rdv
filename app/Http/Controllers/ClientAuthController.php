<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ClientAuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate(['code' => 'required|string|max:20']);

        $code = str_replace('-', '', $request->code);
        $client = Client::where('access_code_hash', Client::hashCode($code))->first();

        if (! $client) {
            throw ValidationException::withMessages(['code' => 'Code de connexion invalide.']);
        }

        Auth::guard('client')->login($client);
        $request->session()->regenerate();

        return ['client' => $client];
    }

    public function me()
    {
        return ['client' => Auth::guard('client')->user()];
    }

    public function logout(Request $request)
    {
        Auth::guard('client')->logout();
        $request->session()->regenerateToken();

        return ['ok' => true];
    }
}
