<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('order_number')
                    ->label('Nomor Pesanan')
                    ->disabled()
                    ->dehydrated(false),
                Select::make('user_id')
                    ->label('Pelanggan')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('recipient_name')
                    ->label('Nama Penerima'),
                TextInput::make('recipient_phone')
                    ->label('No. Telepon'),
                Select::make('status')
                    ->label('Status Pesanan')
                    ->options(Order::STATUS_LABELS)
                    ->required()
                    ->default('pending'),
                Select::make('payment_method')
                    ->label('Metode Pembayaran')
                    ->options(Order::PAYMENT_LABELS)
                    ->required()
                    ->default('bank_transfer'),
                TextInput::make('total_amount')
                    ->label('Total Pembayaran')
                    ->required()
                    ->numeric()
                    ->prefix('Rp'),
                TextInput::make('shipping_cost')
                    ->label('Ongkos Kirim')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('Rp'),
                TextInput::make('shipping_city')
                    ->label('Kota / Kecamatan'),
                TextInput::make('postal_code')
                    ->label('Kode Pos'),
                Textarea::make('shipping_address')
                    ->label('Alamat Pengiriman')
                    ->required()
                    ->columnSpanFull(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->columnSpanFull(),
            ]);
    }
}
