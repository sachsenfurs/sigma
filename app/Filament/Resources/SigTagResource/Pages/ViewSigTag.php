<?php

namespace App\Filament\Resources\SigTagResource\Pages;

use App\Filament\Resources\SigTagResource;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

class ViewSigTag extends ViewRecord
{
    protected static string $resource = SigTagResource::class;

    public function getHeading(): string|Htmlable {
        return $this->record->description_localized;
    }

    public function infolist(Schema $schema): Schema {
        return $schema->components([
            TextEntry::make("name"),
        ]);
    }
}
