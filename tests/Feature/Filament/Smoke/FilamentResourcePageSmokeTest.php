<?php

namespace Tests\Feature\Filament\Smoke;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Tests\Support\Filament\FilamentTestSupport;
use Tests\TestCase;

class FilamentResourcePageSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_mounts_every_non_shift_filament_resource_page(): void
    {
        FilamentTestSupport::actingAsAdmin($this);
        $failures = [];

        $pages = FilamentTestSupport::resourcePages();
        self::assertNotEmpty($pages);

        foreach ($pages as [$pageClass, $params, $record, $expectsAccess]) {
            try {
                $component = \Livewire\Livewire::test($pageClass, $params);

                if (! $expectsAccess) {
                    $component->assertForbidden();
                    continue;
                }

                $component->assertStatus(200);

                if (($record !== null) && is_subclass_of($pageClass, EditRecord::class)) {
                    $component->assertFormExists();
                }

                if (is_subclass_of($pageClass, CreateRecord::class)) {
                    $component->assertFormExists();
                }
            } catch (\Throwable $throwable) {
                $failures[] = $pageClass . ': ' . $throwable->getMessage();
            }
        }

        self::assertEmpty($failures, implode(PHP_EOL, $failures));
    }
}
