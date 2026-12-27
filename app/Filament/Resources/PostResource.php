<?php

namespace App\Filament\Resources;

use App\Filament\Actions\TranslateAction;
use App\Filament\Resources\PostResource\Pages;
use App\Filament\Traits\HasActiveIcon;
use App\Models\Post\Post;
use App\Models\Post\PostChannel;
use App\Models\Post\PostChannelMessage;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

class PostResource extends Resource
{
    use HasActiveIcon;
    protected static ?string $model = Post::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static string | \UnitEnum | null $navigationGroup = "Post";
    protected static ?int $navigationSort = 100;

    public static function getModelLabel(): string {
        return __("post");
    }
    public static function getPluralModelLabel(): string {
        return __("posts");
    }

    public static function form(Schema $schema): Schema {
        $channels = PostChannel::all();

        return $schema
            ->components([
                Forms\Components\Textarea::make('text')
                    ->label("Text")
                    ->maxLength(fn(Get $get) => $get("image") ? 1023 : 4095)
                    ->hint(__("Markdown syntax is supported where the selected channel allows it"))
                    ->helperText(__("Markdown Syntax: *bold*  _italic_  `monospace`"))
                    ->required()
                    ->rows(10)
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('text_en')
                    ->label("Text (English)")
                    ->maxLength(fn(Get $get) => $get("image") ? 1023 : 4095)
                    ->translateLabel()
                    ->rows(10)
                    ->hintAction(
                        fn($operation) => $operation != "view" ? TranslateAction::translateToSecondary("text", "text_en") : null
                    )
                    ->columnSpanFull(),
                Forms\Components\FileUpload::make('image')
                    ->label("Image")
                    ->translateLabel()
                    ->hidden(fn($operation, ?Model $record) => $operation == "edit" AND !$record?->image)
                    ->image()
                    ->preserveFilenames(false)
                    ->disk("public")
                    ->nullable(),
                Forms\Components\CheckboxList::make("channels")
                    ->label("Channels")
                    ->translateLabel()
                    ->visibleOn('create')
                    ->options($channels->pluck("name", "id"))
                    ->formatStateUsing(fn(?Model $record) => $record?->channels?->pluck("id")?->toArray() ?? $channels->where("default")->pluck("id")->toArray())
            ]);
    }

    public static function table(Table $table): Table {
        return $table
            ->modifyQueryUsing(fn(Builder $query) => $query->with("messages.postChannel"))
            ->columns([
                Tables\Columns\IconColumn::make("deleted_at")
                    ->label("")
                    ->boolean()
                    ->visible(fn(Table $table) => $table->getFilters()['trashed']->getActiveCount())
                    ->getStateUsing(fn(Model $record) => $record->deleted_at == null),
                Tables\Columns\TextColumn::make('text')
                    ->label("Text")
                    ->translateLabel()
                    ->formatStateUsing(fn($state) => new HtmlString(nl2br(htmlspecialchars($state))))
                    ->lineClamp(5)
                    ->limit(100),
                Tables\Columns\TextColumn::make('text_en')
                    ->label("Text (English)")
                    ->translateLabel()
                    ->formatStateUsing(fn($state) => new HtmlString(nl2br(htmlspecialchars($state))))
                    ->lineClamp(5)
                    ->limit(100),
                Tables\Columns\TextColumn::make('messages')
                    ->label(__("Channels"))
                    ->getStateUsing(fn($record) => $record->messages->map(fn(PostChannelMessage $m) => $m->postChannel->name))
                    ->badge(),
                Tables\Columns\ImageColumn::make('image')
                    ->label("Image")
                    ->translateLabel(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label("Created")
                    ->translateLabel()
                    ->dateTime()
                    ->formatStateUsing(fn(?Carbon $state) => $state?->diffForHumans())
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label("User")
                    ->translateLabel()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ])
            ])
            ->defaultSort('created_at', 'DESC')
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array {
        return [
            'index' => Pages\ManagePosts::route('/'),
        ];
    }
}
