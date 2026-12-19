<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Models\Order;
use App\Models\OrderItem;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number')
                    ->label('No. Pesanan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('items_count')
                    ->label('Item')
                    ->counts('items')
                    ->sortable(),
                TextColumn::make('recipient_name')
                    ->label('Penerima')
                    ->searchable(),
                TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('payment_method')
                    ->label('Pembayaran')
                    ->formatStateUsing(fn (?string $state): string => Order::PAYMENT_LABELS[$state] ?? (string) $state),
                SelectColumn::make('status')
                    ->label('Status')
                    ->options(fn (Order $record): array => array_replace(
                        Order::STATUS_LABELS,
                        ['pending' => $record->labelForStatus('pending')],
                    ))
                    ->selectablePlaceholder(false),
                TextColumn::make('processed_at')
                    ->label('Diproses Pada')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status pesanan')
                    ->options(Order::STATUS_LABELS),
            ])
            ->recordActions([
                Action::make('cetak_resi')
                    ->label('Cetak Resi')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn (Order $record): string => route('orders.receipt', $record))
                    ->openUrlInNewTab(),
                ViewAction::make()
                    ->label('Lihat detail')
                    ->modalHeading(fn (Order $record): string => 'Pesanan ' . ($record->order_number ?: '#' . $record->id))
                    ->schema([
                        TextInput::make('order_number')->label('No. pesanan'),
                        TextInput::make('customer')->label('Pelanggan'),
                        TextInput::make('recipient_name')->label('Nama penerima'),
                        TextInput::make('recipient_phone')->label('No. telepon'),
                        Textarea::make('items_summary')->label('Rincian barang')->rows(5)->columnSpanFull(),
                        TextInput::make('payment_method')->label('Metode pembayaran'),
                        ImageEntry::make('payment_proof_preview')
                            ->label('Foto bukti pembayaran')
                            ->state(fn (Order $record): ?string => $record->hasImagePaymentProof()
                                ? route('admin.orders.payment-proof', ['order' => $record, 'inline' => 1])
                                : null)
                            ->imageHeight(260)
                            ->extraImgAttributes(['class' => 'rounded-lg border object-contain'])
                            ->visible(fn (Order $record): bool => $record->hasImagePaymentProof())
                            ->columnSpanFull(),
                        TextEntry::make('payment_proof')
                            ->label('Bukti pembayaran')
                            ->formatStateUsing(fn (?string $state, Order $record): string => filled($state)
                                ? ($record->hasImagePaymentProof() ? 'Unduh gambar asli' : 'Unduh bukti pembayaran')
                                : 'Belum diunggah')
                            ->url(fn (Order $record): ?string => $record->payment_proof ? route('admin.orders.payment-proof', $record) : null)
                            ->openUrlInNewTab(),
                        TextInput::make('status_label')->label('Status'),
                        TextInput::make('processed_at')->label('Diproses pada'),
                        TextInput::make('shipped_at')->label('Dikirim pada'),
                        TextInput::make('completed_at')->label('Selesai pada'),
                        TextInput::make('total_amount')->label('Total')->prefix('Rp'),
                        TextInput::make('shipping_cost')->label('Ongkos kirim')->prefix('Rp'),
                        Textarea::make('shipping_address')->label('Alamat pengiriman')->rows(3)->columnSpanFull(),
                        TextInput::make('shipping_city')->label('Kota / kecamatan'),
                        TextInput::make('postal_code')->label('Kode pos'),
                        Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
                    ])
                    ->fillForm(fn (Order $record): array => [
                        'order_number' => $record->order_number ?: '#' . $record->id,
                        'customer' => $record->user?->name ?? '-',
                        'recipient_name' => $record->recipient_name,
                        'recipient_phone' => $record->recipient_phone,
                        'payment_proof' => $record->payment_proof,
                        'items_summary' => $record->items()
                            ->with('product')
                            ->get()
                            ->map(fn (OrderItem $item): string => sprintf(
                                '%s × %d — Rp%s / item',
                                $item->product?->name ?? 'Produk dihapus',
                                $item->quantity,
                                number_format((float) $item->price, 0, ',', '.'),
                            ))
                            ->implode("\n"),
                        'payment_method' => $record->payment_method_label,
                        'status_label' => $record->status_label,
                        'processed_at' => $record->processed_at?->format('d M Y H:i') . ($record->processed_at ? ' WIB' : '') ?: '-',
                        'shipped_at' => $record->shipped_at?->format('d M Y H:i') . ($record->shipped_at ? ' WIB' : '') ?: '-',
                        'completed_at' => $record->completed_at?->format('d M Y H:i') . ($record->completed_at ? ' WIB' : '') ?: '-',
                        'total_amount' => number_format((float) $record->total_amount, 0, ',', '.'),
                        'shipping_cost' => number_format((float) $record->shipping_cost, 0, ',', '.'),
                        'shipping_address' => $record->shipping_address,
                        'shipping_city' => $record->shipping_city,
                        'postal_code' => $record->postal_code,
                        'notes' => $record->notes,
                    ]),
            ]);
    }
}