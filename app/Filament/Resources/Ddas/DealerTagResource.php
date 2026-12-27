<?php

namespace App\Filament\Resources\Ddas;

use App\Filament\Resources\Ddas\DealerTagResource\Pages;
use App\Filament\Resources\Ddas\DealerTagResource\RelationManagers\DealerTagRelationManager;
use App\Filament\Resources\DealerResource\RelationManagers\DealerTagResourceRelationManager;
use App\Models\Ddas\DealerTag;
use App\Settings\DealerSettings;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class DealerTagResource extends Resource
{
    protected static ?string $model = DealerTag::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-tag';

    protected static string | \UnitEnum | null $navigationGroup = 'Dealer\'s Den';

    protected static ?int $navigationSort = 320;

    public static function getPluralLabel(): ?string {
        return __('Tags');
    }

    public static function getLabel(): ?string {
        return __("Tag");
    }

    public static function canAccess(): bool {
        return parent::canAccess() AND app(DealerSettings::class)->enabled;
    }


    public static function getSchema() {
        return [
            Forms\Components\TextInput::make('name')
                  ->label('Tag Name')
                  ->translateLabel()
                  ->required()
                  ->maxLength(255),
            Forms\Components\TextInput::make('name_en')
                  ->label('Tag Name (English)')
                  ->translateLabel()
                  ->required()
                  ->maxLength(255),
        ];
    }
    public static function form(Schema $schema): Schema {
        return $schema
            ->components(
                self::getSchema()
            );
    }

    public static function table(Table $table): Table {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name_en')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array {
        return [
            DealerTagRelationManager::class,
        ];
    }

    public static function getPages(): array {
        return [
            'index' => Pages\ListDealerTags::route('/'),
            'create' => Pages\CreateDealerTag::route('/create'),
            'edit' => Pages\EditDealerTag::route('/{record}/edit'),
        ];
    }
}
