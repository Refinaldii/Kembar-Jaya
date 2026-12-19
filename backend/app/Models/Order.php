<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'processed_at' => 'datetime',
        'shipped_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public const STATUS_LABELS = [
        'pending' => 'Menunggu',
        'paid' => 'Dibayar / Diproses',
        'shipped' => 'Dikirim',
        'completed' => 'Selesai',
    ];

    public const PAYMENT_LABELS = [
        'bank_transfer' => 'Transfer Bank (BCA / Mandiri)',
        'e_wallet' => 'E-Wallet (GoPay / OVO / DANA)',
        'cod' => 'Cash on Delivery (Bayar di Tempat)',
    ];

    protected static function booted(): void
    {
        static::updating(function (Order $order) {
            if ($order->isDirty('status')) {
                if ($order->status === 'paid' && !$order->processed_at) {
                    $order->processed_at = now();
                }
                if ($order->status === 'shipped' && !$order->shipped_at) {
                    $order->shipped_at = now();
                }
                if ($order->status === 'completed' && !$order->completed_at) {
                    $order->completed_at = now();
                }
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->labelForStatus((string) $this->status);
    }

    public function labelForStatus(string $status): string
    {
        if ($status === 'pending') {
            if ($this->payment_method === 'cod') {
                return 'Menunggu Diproses';
            }

            return $this->payment_proof ? 'Menunggu Verifikasi Pembayaran' : 'Menunggu Pembayaran';
        }

        return self::STATUS_LABELS[$status] ?? ucfirst($status);
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return self::PAYMENT_LABELS[$this->payment_method] ?? ucfirst(str_replace('_', ' ', (string) $this->payment_method));
    }

    public function paymentProofExtension(): ?string
    {
        return $this->payment_proof
            ? strtolower(pathinfo($this->payment_proof, PATHINFO_EXTENSION))
            : null;
    }

    public function hasImagePaymentProof(): bool
    {
        return in_array($this->paymentProofExtension(), ['jpg', 'jpeg', 'png', 'webp'], true);
    }
}