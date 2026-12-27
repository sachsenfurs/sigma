<?php

namespace Tests\Feature\Filament\Crud;

use App\Filament\Resources\Ddas\ArtshowArtists\Pages\CreateArtshowArtist;
use App\Filament\Resources\Ddas\ArtshowArtists\Pages\EditArtshowArtist;
use App\Filament\Resources\Ddas\DealerTags\Pages\CreateDealerTag;
use App\Filament\Resources\Ddas\DealerTags\Pages\EditDealerTag;
use App\Filament\Resources\SigLocations\Pages\CreateSigLocation;
use App\Filament\Resources\SigLocations\Pages\EditSigLocation;
use App\Filament\Resources\SigTags\Pages\CreateSigTag;
use App\Filament\Resources\SigTags\Pages\EditSigTag;
use App\Filament\Resources\Socials\Pages\CreateSocial;
use App\Filament\Resources\Socials\Pages\EditSocial;
use App\Filament\Resources\UserRoles\Pages\CreateUserRole;
use App\Filament\Resources\UserRoles\Pages\EditUserRole;
use App\Models\Ddas\ArtshowArtist;
use App\Models\Ddas\DealerTag;
use App\Models\Info\Enums\ShowMode;
use App\Models\Info\Social;
use App\Models\SigLocation;
use App\Models\SigTag;
use App\Models\User;
use App\Models\UserRole;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Filament\FilamentCrudTestSupport;
use Tests\Support\Filament\FilamentTestSupport;
use Tests\TestCase;

class SimpleResourceCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_completes_crud_cycles_for_simple_filament_resources(): void
    {
        FilamentTestSupport::actingAsAdmin($this);
        $failures = [];

        foreach (self::simpleCrudCases() as $label => $case) {
            try {
                FilamentCrudTestSupport::runPageCrudCycle([
                    ...$case,
                    'label' => $label,
                    'delete_action' => DeleteAction::class,
                ]);
            } catch (\Throwable $throwable) {
                $failures[] = $label . ': ' . $throwable->getMessage();
            }
        }

        self::assertEmpty($failures, implode(PHP_EOL, $failures));
    }

    private static function simpleCrudCases(): array
    {
        return [
            'sig-tag' => [
                'create_page' => CreateSigTag::class,
                'edit_page' => EditSigTag::class,
                'create_data' => fn () => [
                    'name' => 'feature-tag',
                    'description' => 'Feature tag description',
                    'description_en' => 'Feature tag description en',
                    'icon' => 'bi-lightning',
                ],
                'record_lookup' => fn () => SigTag::query()->where('name', 'feature-tag')->first(),
                'edit_data' => fn (SigTag $record) => [
                    'name' => $record->name,
                    'description' => 'Updated feature tag description',
                    'description_en' => 'Updated feature tag description en',
                    'icon' => 'bi-stars',
                ],
                'assert_updated' => function (?SigTag $record): void {
                    self::assertSame('Updated feature tag description', $record?->description);
                    self::assertSame('bi-stars', $record?->icon);
                },
                'assert_deleted' => fn () => self::assertFalse(SigTag::query()->where('name', 'feature-tag')->exists()),
            ],
            'sig-location' => [
                'create_page' => CreateSigLocation::class,
                'edit_page' => EditSigLocation::class,
                'create_data' => fn () => [
                    'name' => 'Feature Hall',
                    'name_en' => 'Feature Hall EN',
                    'description' => 'Main hall',
                    'description_en' => 'Main hall EN',
                    'render_ids' => ['hall-a', 'hall-b'],
                    'floor' => '1',
                    'room' => 'A101',
                    'roomsize' => 'large',
                    'seats' => '120',
                    'infodisplay' => true,
                    'essential' => false,
                    'essential_description' => null,
                    'essential_description_en' => null,
                ],
                'record_lookup' => fn () => SigLocation::query()->where('name', 'Feature Hall')->first(),
                'edit_data' => fn (SigLocation $record) => [
                    'name' => $record->name,
                    'name_en' => 'Feature Hall Updated',
                    'description' => $record->description,
                    'description_en' => $record->description_en,
                    'render_ids' => ['hall-c'],
                    'floor' => '2',
                    'room' => 'B202',
                    'roomsize' => 'medium',
                    'seats' => '80',
                    'infodisplay' => false,
                    'essential' => true,
                    'essential_description' => 'Important location',
                    'essential_description_en' => 'Important location EN',
                ],
                'assert_updated' => function (?SigLocation $record): void {
                    self::assertSame('Feature Hall Updated', $record?->name_en);
                    self::assertTrue($record?->essential);
                    self::assertSame(['hall-c'], $record?->render_ids);
                },
                'assert_deleted' => fn () => self::assertFalse(SigLocation::query()->where('name', 'Feature Hall')->exists()),
            ],
            'user-role' => [
                'create_page' => CreateUserRole::class,
                'edit_page' => EditUserRole::class,
                'create_data' => fn () => [
                    'name' => 'Feature Role',
                    'name_en' => 'Feature Role EN',
                    'registration_system_key' => 'feature-role',
                    'chat_activated' => true,
                    'fore_color' => '#101010',
                    'border_color' => '#202020',
                    'background_color' => '#EFEFEF',
                    'permissions' => [],
                ],
                'record_lookup' => fn () => UserRole::query()->where('name', 'Feature Role')->first(),
                'edit_data' => fn (UserRole $record) => [
                    'name' => $record->name,
                    'name_en' => 'Feature Role Updated',
                    'registration_system_key' => 'feature-role-updated',
                    'chat_activated' => false,
                    'fore_color' => '#303030',
                    'border_color' => '#404040',
                    'background_color' => '#DDDDDD',
                    'permissions' => [],
                ],
                'assert_updated' => function (?UserRole $record): void {
                    self::assertSame('Feature Role Updated', $record?->name_en);
                    self::assertFalse((bool) $record?->chat_activated);
                },
                'assert_deleted' => fn () => self::assertFalse(UserRole::query()->where('name', 'Feature Role')->exists()),
            ],
            'dealer-tag' => [
                'create_page' => CreateDealerTag::class,
                'edit_page' => EditDealerTag::class,
                'create_data' => fn () => [
                    'name' => 'Feature Dealer Tag',
                    'name_en' => 'Feature Dealer Tag EN',
                ],
                'record_lookup' => fn () => DealerTag::query()->where('name', 'Feature Dealer Tag')->first(),
                'edit_data' => fn (DealerTag $record) => [
                    'name' => $record->name,
                    'name_en' => 'Feature Dealer Tag Updated',
                ],
                'assert_updated' => function (?DealerTag $record): void {
                    self::assertSame('Feature Dealer Tag Updated', $record?->name_en);
                },
                'assert_deleted' => fn () => self::assertFalse(DealerTag::query()->where('name', 'Feature Dealer Tag')->exists()),
            ],
            'artshow-artist' => [
                'create_page' => CreateArtshowArtist::class,
                'edit_page' => EditArtshowArtist::class,
                'create_data' => function () {
                    $user = User::factory()->create();

                    return [
                        'user_id' => $user->id,
                        'name' => 'Feature Artist',
                        'social' => 'https://example.test/artist',
                    ];
                },
                'record_lookup' => fn () => ArtshowArtist::query()->where('name', 'Feature Artist')->first(),
                'edit_data' => fn (ArtshowArtist $record) => [
                    'user_id' => $record->user_id,
                    'name' => $record->name,
                    'social' => 'https://example.test/artist-updated',
                ],
                'assert_updated' => function (?ArtshowArtist $record): void {
                    self::assertSame('https://example.test/artist-updated', $record?->social);
                },
                'assert_deleted' => fn () => self::assertFalse(ArtshowArtist::query()->where('name', 'Feature Artist')->exists()),
            ],
            'social' => [
                'create_page' => CreateSocial::class,
                'edit_page' => EditSocial::class,
                'create_data' => fn () => [
                    'description' => 'Feature Social',
                    'description_en' => 'Feature Social EN',
                    'link_name' => 'Feature Link',
                    'link' => 'https://example.test/social',
                    'link_name_en' => 'Feature Link EN',
                    'link_en' => 'https://example.test/social-en',
                    'icon' => 'bi-globe',
                    'image' => null,
                    'image_en' => null,
                    'order' => 5,
                    'show_on' => [ShowMode::SIGNAGE->value, ShowMode::FOOTER_TEXT->value],
                ],
                'record_lookup' => fn () => Social::query()->where('description', 'Feature Social')->first(),
                'edit_data' => fn (Social $record) => [
                    'description' => $record->description,
                    'description_en' => 'Feature Social Updated',
                    'link_name' => $record->link_name,
                    'link' => 'https://example.test/social-updated',
                    'link_name_en' => $record->link_name_en,
                    'link_en' => $record->link_en,
                    'icon' => 'bi-stars',
                    'image' => null,
                    'image_en' => null,
                    'order' => 9,
                    'show_on' => [ShowMode::FOOTER_ICON->value],
                ],
                'assert_updated' => function (?Social $record): void {
                    self::assertSame('Feature Social Updated', $record?->description_en);
                    self::assertSame([ShowMode::FOOTER_ICON], $record?->show_on);
                },
                'assert_deleted' => fn () => self::assertFalse(Social::query()->where('description', 'Feature Social')->exists()),
            ],
        ];
    }
}
