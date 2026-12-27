<?php

namespace Tests\Feature;

use App\Enums\Approval;
use App\Enums\Permission;
use App\Enums\PermissionLevel;
use App\Filament\Resources\Shifts\Widgets\ShiftPlannerWidget;
use App\Filament\Resources\TimetableEntries\Widgets\SigPlannerWidget;
use App\Models\Shift;
use App\Filament\Resources\TimetableEntries\Widgets\UnprocessedSigEvents;
use App\Models\ShiftType;
use App\Models\SigEvent;
use App\Models\SigLocation;
use App\Models\TimetableEntry;
use App\Models\User;
use App\Models\UserRole;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlannerTest extends TestCase
{
    use RefreshDatabase;

    private UserRole $role;

    protected function setUp(): void
    {
        parent::setUp();

        $this->role = UserRole::create(['name' => 'Planning']);
        $this->role->permissions()->create([
            'permission' => Permission::MANAGE_ADMIN,
            'level' => PermissionLevel::ADMIN,
        ]);
        $user = User::factory()->create();
        $user->roles()->attach($this->role);
        $this->actingAs($user->fresh());
        Filament::setCurrentPanel('admin');
        $this->withoutVite();
    }

    public function test_schedule_widget_opens_an_existing_entry_and_a_new_selection(): void
    {
        $location = SigLocation::factory()->create();
        $event = SigEvent::factory()->create([
            'approval' => Approval::APPROVED,
            'private_group_ids' => [$this->role->id],
        ]);
        $entry = TimetableEntry::factory()->create([
            'sig_event_id' => $event->id,
            'sig_location_id' => $location->id,
        ]);

        Livewire::test(SigPlannerWidget::class)
            ->call('onEventClick', ['id' => $entry->id])
            ->assertActionMounted('view');

        Livewire::test(SigPlannerWidget::class)
            ->call('onDateSelect', $entry->start->toIso8601String(), $entry->end->toIso8601String(), false, null, ['id' => $location->id])
            ->assertActionMounted('create')
            ->assertSchemaStateSet(['sig_location_id' => $location->id]);
    }

    public function test_an_unprocessed_sig_is_preselected_when_scheduling_it(): void
    {
        $event = SigEvent::factory()->create([
            'approval' => Approval::APPROVED,
            'duration' => 45,
            'private_group_ids' => null,
        ]);
        $location = SigLocation::factory()->create();
        $start = now()->addDay()->setTime(16, 0);

        Livewire::test(UnprocessedSigEvents::class)
            ->mountTableAction('create', $event)
            ->assertTableActionDataSet(['sig_event_id' => $event->id])
            ->setTableActionData([
                'sig_location_id' => $location->id,
                'entries' => [[
                    'start' => $start->toDateTimeString(),
                    'end' => $start->copy()->addMinutes(45)->toDateTimeString(),
                ]],
            ])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertSame($location->id, $event->timetableEntries()->sole()->sig_location_id);
    }

    public function test_shift_calendar_shows_the_department_and_preserves_local_time(): void
    {
        $type = ShiftType::create(['name' => 'Setup', 'user_role_id' => $this->role->id]);
        $start = now()->startOfDay()->addHours(10);
        $shift = Shift::create([
            'shift_type_id' => $type->id,
            'start' => $start,
            'end' => $start->copy()->addHour(),
        ]);

        $widget = Livewire::test(ShiftPlannerWidget::class)->assertOk()->instance();
        $events = $widget->getEventsJs([
            'startStr' => $start->copy()->startOfDay()->toIso8601String(),
            'endStr' => $start->copy()->endOfDay()->toIso8601String(),
            'tzOffset' => $start->utcOffset(),
        ]);

        $this->assertCount(1, $events);
        $this->assertSame((string) $shift->id, $events[0]['extendedProps']['key']);
        $this->assertEquals([$type->id], $events[0]['resourceIds']);
        $this->assertSame($start->toIso8601String(), $events[0]['start']);
    }

    public function test_private_events_are_limited_to_members_of_a_matching_role(): void
    {
        $other = UserRole::create(['name' => 'Other']);
        $member = User::factory()->create();
        $member->roles()->attach($this->role);
        $this->actingAs($member->fresh());

        $public = SigEvent::factory()->create(['private_group_ids' => null]);
        $shared = SigEvent::factory()->create(['private_group_ids' => [$other->id, $this->role->id]]);
        SigEvent::factory()->create(['private_group_ids' => [$other->id]]);

        $this->assertEqualsCanonicalizing([$public->id, $shared->id], SigEvent::pluck('id')->all());
        auth()->logout();
        $this->assertSame([$public->id], SigEvent::pluck('id')->all());
    }
}
