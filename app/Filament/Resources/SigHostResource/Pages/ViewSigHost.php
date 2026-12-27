<?php

namespace App\Filament\Resources\SigHostResource\Pages;

use App\Filament\Resources\SigHostResource;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

class ViewSigHost extends ViewRecord
{
    protected static string $resource = SigHostResource::class;

    public function getHeading(): string|Htmlable {
        return $this->record->name;
    }

    public function infolist(Schema $schema): Schema {
        return $schema->components([
            TextEntry::make('reg_id')
                ->label("Reg Number")
                ->translateLabel()
                ->placeholder(__("None")),
            TextEntry::make('description')
                ->placeholder(__("None")),
            IconEntry::make('hide')
                ->label("Hide name on schedule")
                ->translateLabel()
                ->hidden(fn($state) => !$state),
        ]);
    }
}
