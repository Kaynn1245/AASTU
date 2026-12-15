<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'order_number',
        'customer_name',
        'customer_tax_id',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'payment_method',
        'payment_ref',
        'subtotal',
        'shipping_fee',
        'total',
        'status',
        'paid_at',
        'payer_name',
        'payer_account',
        'payer_bank',
        'payway_trx_id',
        'payway_apv',
        'payment_type',
        'paid_amount',
        'paid_currency',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}