<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('email_verified_at')
                    ->label('Verifikasi email')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum diverifikasi')
                    ->sortable(),
                TextColumn::make('role')
                    ->label('Jenis akun')
                    ->formatStateUsing(fn (?string $state): string => $state === 'admin' ? 'Administrator' : 'Pelanggan')
                    ->badge(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat detail')
                    ->modalHeading(fn (User $record): string => 'Detail pengguna: ' . $record->name)
                    ->schema([
                        TextInput::make('name')->label('Nama'),
                        TextInput::make('email')->label('Email'),
                        TextInput::make('role')
                            ->label('Jenis akun')
                            ->formatStateUsing(fn (?string $state): string => $state === 'admin' ? 'Administrator' : 'Pelanggan'),
                        TextInput::make('email_verified_at')->label('Email diverifikasi pada'),
                        TextInput::make('created_at')->label('Akun dibuat pada'),
                    ]),
            ]);
    }
}
