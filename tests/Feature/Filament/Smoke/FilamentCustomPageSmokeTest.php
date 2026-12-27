<?php

namespace Tests\Feature\Filament\Smoke;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Filament\FilamentTestSupport;
use Tests\TestCase;

class FilamentCustomPageSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_mounts_every_non_shift_filament_custom_page(): void
    {
        FilamentTestSupport::actingAsAdmin($this);
        $failures = [];

        foreach (FilamentTestSupport::customPages() as [$pageClass, $params]) {
            try {
                $component = FilamentTestSupport::mountPage($pageClass, $params);

                if (method_exists($component->instance(), 'getForms')) {
                    $component->assertFormExists();
                }
            } catch (\Throwable $throwable) {
                $failures[] = $pageClass . ': ' . $throwable->getMessage();
            }
        }

        self::assertEmpty($failures, implode(PHP_EOL, $failures));
    }
}
