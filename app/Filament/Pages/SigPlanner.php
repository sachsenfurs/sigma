<?php

namespace App\Filament\Pages;

use App\Filament\Clusters\SigPlanning\SigPlanningCluster;
use App\Filament\Resources\TimetableEntries\Widgets\SigPlannerWidget;
use App\Filament\Resources\TimetableEntries\Widgets\UnprocessedSigEvents;
use App\Filament\Traits\HasActiveIcon;
use App\Models\TimetableEntry;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;

class SigPlanner extends Page
{
    use HasActiveIcon;
    protected static ?int $navigationSort = 2;
    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-table-cells';

    protected string $view = 'filament.resources.timetable-entry-resource.pages.sig-planner';
    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    protected static ?string $cluster = SigPlanningCluster::class;

    public function getHeading(): string|Htmlable {
        return __("Planner View");
    }
    public static function getNavigationLabel(): string {
        return __("Planner View");
    }

    public static function canAccess(): bool {
        return Gate::allows("viewAny", TimetableEntry::class);
    }

    protected function getHeaderWidgets(): array {
        return [
            UnprocessedSigEvents::class,
            SigPlannerWidget::class,
        ];
    }

    public function getMaxContentWidth(): Width|string|null {
        return Width::Full;
    }
}
