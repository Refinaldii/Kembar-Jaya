<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = [];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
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
