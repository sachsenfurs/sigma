<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SigLocationResource\Pages;
use App\Filament\Resources\TimetableEntryResource\RelationManagers\TimetableEntriesRelationManager;
use App\Filament\Traits\HasActiveIcon;
use App\Models\SigLocation;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SigLocationResource extends Resource
{
    use HasActiveIcon;
    protected static ?string $model = SigLocation::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-building-office';

    protected static string | \UnitEnum | null $navigationGroup = 'SIG';
    protected static ?int $navigationSort = 60;

    public static function getLabel(): ?string {
        return __('Location');
    }

    public static function getPluralLabel(): ?string {
        return __('Locations');
    }

    public static function form(Schema $schema): Schema {
        return $schema
            ->components([
                Section::make(__("Location Details"))
                    ->collapsible()
                    ->collapsed(fn($operation) => $operation == "view")
                    ->schema([
                    self::getNameField(),
                    self::getNameEnField(),
                    self::getDescriptionField(),
                    self::getDescriptionEnField(),

                    Fieldset::make()
                        ->label("Physical Information")
                        ->translateLabel()
                        ->columns(4)
                        ->schema([
                            self::getFloorField(),
                            self::getRoomField(),
                            self::getRoomSizeField(),
                            self::getSeatsField(),
                        ]),
                    Fieldset::make()
                        ->columns(4)
                        ->label("Signage Info")
                        ->translateLabel()
                        ->schema([
                            self::getRenderIdField()->columnSpan(2),
                            self::getInfodisplayField(),
                            self::getEssentialField(),
                            Grid::make()
                                 ->schema([
                                     self::getEssentialDescriptionField(),
                                     self::getEssentialDescriptionEnField(),
                                 ])
                        ]),
                ]),

            ]);
    }

    public static function table(Table $table): Table {
        return $table
            ->columns(self::getTableColumns())
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array {
        return [
            TimetableEntriesRelationManager::class,
        ];
    }

    public static function getPages(): array {
        return [
            'index' => Pages\ListSigLocations::route('/'),
            'create' => Pages\CreateSigLocation::route('/create'),
            'view' => Pages\ViewSigLocation::route('/{record}'),
            'edit' => Pages\EditSigLocation::route('/{record}/edit'),
        ];
    }

    private static function getTableColumns(): array {
        return [
            Tables\Columns\TextColumn::make('name_localized')
                 ->label('Name')
                 ->translateLabel()
                 ->searchable(['name', 'name_en'])
                 ->sortable(query: function(Builder $query, string $direction) {
                     return $query
                         ->selectRaw("COALESCE(`name_en`, `name`) AS name_en2")
                         ->orderBy(app()->getLocale() == "en" ? 'name_en2' : 'name', $direction);
                 }),
            Tables\Columns\TextColumn::make('description_localized')
                 ->label('Description')
                 ->translateLabel()
                 ->searchable(['description', 'description_en']),
            Tables\Columns\TextColumn::make('floor')
                 ->label('Floor')
                 ->translateLabel()
                 ->searchable()
                 ->sortable(),
            Tables\Columns\TextColumn::make('room')
                 ->label('Room')
                 ->translateLabel()
                 ->searchable()
                 ->sortable(),
            Tables\Columns\TextColumn::make('sig_events_count')
                 ->label('Event count')
                 ->translateLabel()
                 ->counts('sigEvents')
                 ->sortable(),
            Tables\Columns\IconColumn::make("essential")
                ->label("Essential")
                ->translateLabel()
                ->boolean()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            Tables\Columns\IconColumn::make('infodisplay')
                 ->label('Info Display')
                 ->translateLabel()
                 ->boolean()
                 ->sortable(),
        ];
    }

    private static function getNameField(): Component {
        return Forms\Components\TextInput::make('name')
             ->label('Name')
             ->translateLabel()
             ->required()
             ->maxLength(255);
    }

    private static function getNameEnField(): Component {
        return Forms\Components\TextInput::make('name_en')
             ->label('Name (English) (optional, defaults to Name)')
             ->translateLabel()
             ->nullable()
             ->maxLength(255);
    }

    private static function getDescriptionField(): Component {
        return Forms\Components\TextInput::make('description')
             ->label('Functional Description ("Main Stage", ..) used for Signage etc.')
             ->nullable()
             ->translateLabel()
             ->maxLength(255);
    }

    private static function getDescriptionEnField(): Component {
        return Forms\Components\TextInput::make('description_en')
             ->label('Functional Description (English)')
             ->nullable()
             ->translateLabel()
             ->maxLength(255);
    }

    private static function getRenderIdField(): Component {
        return Forms\Components\TagsInput::make('render_ids');
    }

    private static function getFloorField(): Component {
        return Forms\Components\TextInput::make('floor')
             ->label('Floor')
             ->translateLabel()
             ->nullable()
             ->maxLength(255);
    }

    private static function getRoomField(): Component {
        return Forms\Components\TextInput::make('room')
             ->label('Room')
             ->translateLabel()
             ->nullable()
             ->maxLength(255);
    }

    private static function getInfodisplayField(): Component {
        return Forms\Components\Toggle::make('infodisplay')
             ->label('Digital display in front of the door?')
             ->translateLabel()
             ->inline(false);
    }

    private static function getRoomSizeField(): Component {
        return Forms\Components\TextInput::make('roomsize')
            ->label('Room Size')
            ->translateLabel()
            ->nullable()
            ->maxLength(255);
    }

    private static function getSeatsField(): Component {
        return Forms\Components\TextInput::make('seats')
            ->label('Seats')
            ->translateLabel()
            ->nullable()
            ->maxLength(255);
    }

    private static function getEssentialDescriptionField(): Component {
        return Forms\Components\Textarea::make('essential_description')
            ->label('Essential Description')
            ->translateLabel()
            ->nullable()
            ->rows(5);
    }

    private static function getEssentialDescriptionEnField(): Component {
        return Forms\Components\Textarea::make('essential_description_en')
            ->label('Essential Description (English)')
            ->translateLabel()
            ->nullable()
            ->rows(5);
    }

    private static function getEssentialField(): Component {
        return Forms\Components\Toggle::make("essential")
            ->label("Show in Essentials (Signage)")
            ->translateLabel()
            ->inline(false)
            ->default(false);
    }
}
