<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Stripe\StripeClient;

class PaymentController extends Controller
{
    public function config(Request $request)
    {
        $client = $request->user('client');

        return [
            'publishable_key' => config('coaching.stripe.key'),
            'configured' => config('coaching.stripe.key') && config('coaching.stripe.secret'),
            'amount_cents' => $client->amount_due_cents,
            'currency' => config('coaching.currency'),
            'offer_name' => config('coaching.offer_name'),
            'paid' => $client->isPaid(),
            'paid_at' => $client->paid_at?->format('Y-m-d H:i'),
        ];
    }

    public function createIntent(Request $request)
    {
        $client = $request->user('client');

        if ($client->isPaid()) {
            abort(409, 'Paiement déjà effectué.');
        }

        $stripe = new StripeClient(config('coaching.stripe.secret'));

        if ($client->stripe_payment_intent_id) {
            $intent = $stripe->paymentIntents->retrieve($client->stripe_payment_intent_id);

            if ($intent->status === 'requires_payment_method' && $intent->amount === $client->amount_due_cents) {
                return ['client_secret' => $intent->client_secret];
            }
        }

        $intent = $stripe->paymentIntents->create([
            'amount' => $client->amount_due_cents,
            'currency' => config('coaching.currency'),
            'automatic_payment_methods' => ['enabled' => true],
            'description' => config('coaching.offer_name').' - '.$client->full_name,
            'metadata' => ['client_id' => $client->id],
        ]);

        $client->stripe_payment_intent_id = $intent->id;
        $client->save();

        return ['client_secret' => $intent->client_secret];
    }

    public function confirm(Request $request)
    {
        $client = $request->user('client');

        if ($client->isPaid()) {
            return ['paid' => true];
        }

        if (! $client->stripe_payment_intent_id) {
            return ['paid' => false];
        }

        $stripe = new StripeClient(config('coaching.stripe.secret'));
        $intent = $stripe->paymentIntents->retrieve($client->stripe_payment_intent_id);

        if ($intent->status === 'succeeded') {
            $client->markPaid($intent->id);

            return ['paid' => true];
        }

        return ['paid' => false];
    }
}
