<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Throwable;
use Illuminate\Http\Request;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                $request->header('Stripe-Signature'),
                config('coaching.stripe.webhook_secret')
            );
        } catch (Throwable $e) {
            return response()->json(['message' => 'Signature invalide.'], 400);
        }

        if ($event->type === 'payment_intent.succeeded') {
            $intent = $event->data->object;
            $client = Client::find($intent->metadata->client_id ?? null);

            if ($client && ! $client->isPaid()) {
                $client->markPaid($intent->id);
            }
        }

        return ['received' => true];
    }
}
