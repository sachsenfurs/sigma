<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\Settings\AppSettingsPage;
use App\Filament\Pages\Settings\ArtShowSettingsPage;
use App\Filament\Pages\Settings\ChatSettingsPage;
use App\Filament\Pages\Settings\DealerSettingsPage;
use App\Filament\Pages\Settings\PageHookSettingsPage;
use App\Filament\Pages\SendMassMail;
use App\Filament\Pages\SigPlanner;
use App\Models\User;
use App\Settings\AppSettings;
use App\Settings\ArtShowSettings;
use App\Settings\ChatSettings;
use App\Settings\DealerSettings;
use App\Settings\PageHookSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\Filament\FilamentCrudTestSupport;
use Tests\Support\Filament\FilamentTestSupport;
use Tests\TestCase;

class FilamentPageFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_saves_all_filament_settings_pages(): void
    {
        FilamentTestSupport::actingAsAdmin($this);

        $failures = [];

        foreach (self::settingsPageCases() as $label => $case) {
            try {
                $component = Livewire::test($case['page'])
                    ->assertStatus(200);

                FilamentCrudTestSupport::setFormData($component, $case['data']());

                $component
                    ->call('save')
                    ->assertHasNoFormErrors();

                $case['assert']();
            } catch (\Throwable $throwable) {
                $failures[] = $label . ': ' . $throwable->getMessage();
            }
        }

        self::assertEmpty($failures, implode(PHP_EOL, $failures));
    }

    public function test_restricts_chat_settings_to_super_admins(): void
    {
        FilamentTestSupport::enableFeatureSettings();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create());

        Livewire::test(ChatSettingsPage::class)
            ->assertForbidden();
    }

    public function test_restricts_mass_mail_to_chat_admins(): void
    {
        FilamentTestSupport::enableFeatureSettings();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(User::factory()->create());

        Livewire::test(SendMassMail::class)
            ->assertForbidden();
    }

    public function test_renders_the_sig_planner_page_for_admins(): void
    {
        FilamentTestSupport::actingAsAdmin($this);

        Livewire::test(SigPlanner::class)
            ->assertStatus(200);
    }

    private static function settingsPageCases(): array
    {
        return [
            'app-settings' => [
                'page' => AppSettingsPage::class,
                'data' => fn () => [
                    'event_name' => 'Feature Con',
                    'event_start' => '2026-06-01 10:00:00',
                    'event_end' => '2026-06-03 18:00:00',
                    'show_schedule_date' => '2026-05-20 09:00:00',
                    'sig_application_deadline' => '2026-05-01 12:00:00',
                    'short_domain' => 'feature.test/con/',
                    'accept_sigs_after_deadline' => true,
                    'paid_only' => false,
                    'lassie_api_key' => 'lassie-key',
                    'lassie_con_id' => 101,
                    'lassie_con_event_id' => 202,
                    'lost_found_enabled' => true,
                    'telegram_bot_name' => 'feature_bot',
                    'telegram_bot_token' => 'telegram-token',
                    'deepl_api_key' => 'deepl-key',
                    'deepl_source_lang' => 'DE',
                    'deepl_target_lang' => 'EN',
                ],
                'assert' => function (): void {
                    $settings = app(AppSettings::class);

                    self::assertSame('Feature Con', $settings->event_name);
                    self::assertSame('feature.test/con/', $settings->short_domain);
                    self::assertSame('feature_bot', $settings->telegram_bot_name);
                    self::assertSame('EN', $settings->deepl_target_lang);
                },
            ],
            'artshow-settings' => [
                'page' => ArtShowSettingsPage::class,
                'data' => fn () => [
                    'enabled' => true,
                    'item_deadline' => '2026-05-10 18:00:00',
                    'show_items_date' => '2026-05-15 12:00:00',
                    'charity_min_percentage' => 20,
                    'paid_only' => true,
                    'bid_start_date' => '2026-05-20 08:00:00',
                    'bid_end_date' => '2026-06-02 20:00:00',
                    'max_bids_per_item' => 7,
                    'require_checkin' => true,
                ],
                'assert' => function (): void {
                    $settings = app(ArtShowSettings::class);

                    self::assertSame(20, $settings->charity_min_percentage);
                    self::assertSame(7, $settings->max_bids_per_item);
                    self::assertTrue($settings->require_checkin);
                },
            ],
            'dealer-settings' => [
                'page' => DealerSettingsPage::class,
                'data' => fn () => [
                    'enabled' => true,
                    'signup_deadline' => '2026-05-12 18:00:00',
                    'show_dealers_date' => '2026-05-20 11:00:00',
                    'paid_only' => true,
                    'image_mandatory' => true,
                ],
                'assert' => function (): void {
                    $settings = app(DealerSettings::class);

                    self::assertTrue($settings->paid_only);
                    self::assertTrue($settings->image_mandatory);
                },
            ],
            'chat-settings' => [
                'page' => ChatSettingsPage::class,
                'data' => fn () => [
                    'enabled' => false,
                ],
                'assert' => function (): void {
                    $settings = app(ChatSettings::class);

                    self::assertFalse($settings->enabled);
                },
            ],
            'pagehook-settings' => [
                'page' => PageHookSettingsPage::class,
                'data' => fn () => [
                    'show_in_source' => true,
                ],
                'assert' => function (): void {
                    $settings = app(PageHookSettings::class);

                    self::assertTrue($settings->show_in_source);
                },
            ],
        ];
    }
}
