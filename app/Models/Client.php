<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

class Client extends Authenticatable
{
    protected $fillable = ['first_name', 'last_name', 'phone', 'call_at', 'status', 'notes', 'price_cents'];

    protected $hidden = ['access_code_hash', 'remember_token', 'stripe_payment_intent_id'];

    protected $appends = ['full_name', 'has_code', 'amount_due_cents'];

    protected $casts = [
        'call_at' => 'datetime:Y-m-d H:i',
        'code_generated_at' => 'datetime:Y-m-d H:i',
        'paid_at' => 'datetime:Y-m-d H:i',
        'created_at' => 'datetime:Y-m-d H:i',
        'updated_at' => 'datetime:Y-m-d H:i',
    ];

    public function sessions()
    {
        return $this->hasMany(CoachingSession::class)->orderBy('starts_at');
    }

    public function messages()
    {
        return $this->hasMany(ContactMessage::class)->latest();
    }

    public function getFullNameAttribute()
    {
        return $this->first_name.' '.$this->last_name;
    }

    public function getHasCodeAttribute()
    {
        return $this->access_code_hash !== null;
    }

    public function getAmountDueCentsAttribute()
    {
        return $this->price_cents ?? config('coaching.price_cents');
    }

    public function isPaid()
    {
        return $this->status === 'paid';
    }

    public static function hashCode($code)
    {
        return hash('sha256', strtoupper($code));
    }

    public function generateAccessCode()
    {
        $code = strtoupper(Str::random(8));

        $this->access_code_hash = self::hashCode($code);
        $this->code_generated_at = now();
        if ($this->status === 'to_call') {
            $this->status = 'called';
        }
        $this->save();

        return substr($code, 0, 4).'-'.substr($code, 4);
    }

    public function markPaid($paymentIntentId = null)
    {
        $this->status = 'paid';
        $this->paid_at = $this->paid_at ?? now();
        if ($paymentIntentId) {
            $this->stripe_payment_intent_id = $paymentIntentId;
        }
        $this->save();
    }
}
