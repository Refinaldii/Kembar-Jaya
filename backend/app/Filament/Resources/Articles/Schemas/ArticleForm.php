<?php

namespace App\Filament\Resources\Articles\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Judul Artikel')
                    ->required()
                    ->maxLength(255),
                TextInput::make('slug')
                    ->label('Slug (otomatis jika kosong)')
                    ->maxLength(255),
                Select::make('category')
                    ->label('Kategori')
                    ->options([
                        'Budidaya Tanaman' => 'Budidaya Tanaman',
                        'Perawatan' => 'Perawatan',
                        'Penggunaan Pupuk' => 'Penggunaan Pupuk',
                        'Tips Dasar' => 'Tips Dasar',
                    ])
                    ->default('Budidaya Tanaman')
                    ->required(),
                Select::make('author_id')
                    ->label('Penulis')
                    ->relationship('author', 'name')
                    ->default(fn () => auth()->id())
                    ->searchable()
                    ->preload()
                    ->required(),
                Textarea::make('excerpt')
                    ->label('Ringkasan Singkat')
                    ->rows(2)
                    ->columnSpanFull(),
                RichEditor::make('content')
                    ->label('Isi Artikel')
                    ->required()
                    ->columnSpanFull(),
                FileUpload::make('image')
                    ->label('Gambar Utama')
                    ->image()
                    ->disk('public')
                    ->directory('articles'),
                Toggle::make('is_published')
                    ->label('Terbitkan Artikel')
                    ->default(true),
            ]);
    }
}
