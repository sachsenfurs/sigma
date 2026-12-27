<?php

namespace Tests\Feature;

use App\Models\SigEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SigEventLanguagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_languages_are_stored_as_json_lists_on_create_and_update(): void
    {
        $event = SigEvent::factory()->create(['languages' => [1 => 'de']]);
        $stored = fn () => json_decode($event->refresh()->getRawOriginal('languages'));
        self::assertSame(['de'], $stored());

        $event->update(['languages' => [2 => 'en', 5 => 'de']]);
        self::assertSame(['en', 'de'], $stored());
        self::assertSame(['de', 'en'], $event->languages);

        $event->update(['languages' => null]);
        self::assertSame([], $stored());
    }

    public function test_legacy_language_objects_are_read_as_lists(): void
    {
        $event = SigEvent::factory()->create();
        DB::table('sig_events')->where('id', $event->id)->update(['languages' => '{"1":"de"}']);

        self::assertSame(['de'], $event->refresh()->languages);
    }
}
