<?php

namespace App\Filament\Resources;

use App\Filament\Clusters\Settings;
use App\Filament\Resources\SocialResource\Pages;
use App\Filament\Traits\HasActiveIcon;
use App\Models\Info\Enums\ShowMode;
use App\Models\Info\Social;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class SocialResource extends Resource
{
    use HasActiveIcon;
    protected static ?string $model = Social::class;
    protected static ?string $cluster = Settings::class;
    protected static ?int $navigationSort = 1900;
    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-share';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make()
                    ->schema([
                        Forms\Components\TextInput::make('description')
                            ->label("Description")
                            ->translateLabel()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('description_en')
                            ->label("Description (English)")
                            ->translateLabel()
                            ->maxLength(255)
                            ->default(null),
                    ]),
                Fieldset::make()
                    ->schema([
                            Forms\Components\TextInput::make('link_name')
                                ->label("Link Name")
                                ->required()
                                ->maxLength(255),
                            Forms\Components\TextInput::make('link')
                                ->label("Link")
                                ->maxLength(255)
                                ->default(null),
                            Forms\Components\TextInput::make('link_name_en')
                                ->label("Link Name (English)")
                                ->translateLabel()
                                ->required()
                                ->maxLength(255),
                            Forms\Components\TextInput::make('link_en')
                                ->label("Link (English)")
                                ->maxLength(255)
                                ->default(null),
                ]),
                Fieldset::make()
                     ->schema([
                           Forms\Components\TextInput::make('icon')
                               ->maxLength(255)
                               ->default(null),
                           Grid::make()
                               ->columns(2)
                               ->schema([
                                   Forms\Components\FileUpload::make('image')
                                       ->label("Image")
                                       ->translateLabel(),
                                   Forms\Components\FileUpload::make('image_en')
                                       ->label("Image (English)")
                                       ->translateLabel(),
                           ]),
                ]),
                Forms\Components\TextInput::make('order')
                    ->label("Order")
                    ->translateLabel()
                    ->integer()
                    ->default(0),
                Forms\Components\CheckboxList::make("show_on")
                    ->label("Show on..")
                    ->translateLabel()
                    ->options(ShowMode::class),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('description')
                    ->label("Description")
                    ->translateLabel()
                    ->searchable(),
                Tables\Columns\TextColumn::make('link_name')
                    ->label("Link Name")
                    ->searchable(),
                Tables\Columns\TextColumn::make('link')
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->after(fn() => Social::clearCache()),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSocials::route('/'),
            'create' => Pages\CreateSocial::route('/create'),
            'edit' => Pages\EditSocial::route('/{record}/edit'),
        ];
    }
}
