<?php

namespace Tests\Feature\Filament\Crud;

use App\Enums\Approval;
use App\Enums\Rating;
use App\Filament\Resources\Ddas\ArtshowPickups\Pages\CreateArtshowPickup;
use App\Filament\Resources\Ddas\ArtshowPickups\Pages\EditArtshowPickup;
use App\Filament\Resources\Ddas\ArtshowPickups\Pages\ListArtshowPickups;
use App\Filament\Resources\Ddas\ArtshowBids\Pages\ListArtshowBids;
use App\Filament\Resources\Ddas\ArtshowItems\Pages\EditArtshowItem;
use App\Filament\Resources\Ddas\Dealers\Pages\CreateDealer;
use App\Filament\Resources\Ddas\Dealers\Pages\EditDealer;
use App\Models\Ddas\ArtshowArtist;
use App\Models\Ddas\ArtshowBid;
use App\Models\Ddas\ArtshowItem;
use App\Models\Ddas\Dealer;
use App\Models\SigLocation;
use App\Models\User;
use Database\Factories\Ddas\ArtshowPickupFactory;
use Database\Factories\Ddas\DealerTagFactory;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Filament\FilamentCrudTestSupport;
use Tests\Support\Filament\FilamentTestSupport;
use Tests\TestCase;

class DdasResourceCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_completes_ddas_crud_cycles_for_create_edit_resources(): void
    {
        FilamentTestSupport::actingAsAdmin($this);

        $failures = [];

        foreach (self::ddasPageCrudCases() as $label => $case) {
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

    public function test_completes_ddas_list_action_crud_cycles_where_resources_use_modal_actions(): void
    {
        FilamentTestSupport::actingAsAdmin($this);

        $failures = [];

        foreach (self::ddasActionCrudCases() as $label => $case) {
            try {
                FilamentCrudTestSupport::runListActionCrudCycle([
                    ...$case,
                    'label' => $label,
                ]);
            } catch (\Throwable $throwable) {
                $failures[] = $label . ': ' . $throwable->getMessage();
            }
        }

        self::assertEmpty($failures, implode(PHP_EOL, $failures));
    }

    public function test_updates_and_deletes_edit_only_ddas_resources(): void
    {
        FilamentTestSupport::actingAsAdmin($this);

        $failures = [];

        foreach (self::ddasEditOnlyCases() as $label => $case) {
            try {
                FilamentCrudTestSupport::runEditOnlyCycle($case);
            } catch (\Throwable $throwable) {
                $failures[] = $label . ': ' . $throwable->getMessage();
            }
        }

        self::assertEmpty($failures, implode(PHP_EOL, $failures));
    }

    public function test_keeps_artshow_pickup_resource_pages_inaccessible(): void
    {
        FilamentTestSupport::actingAsAdmin($this);

        $pickup = ArtshowPickupFactory::new()->create();

        \Livewire\Livewire::test(ListArtshowPickups::class)
            ->assertForbidden();

        \Livewire\Livewire::test(CreateArtshowPickup::class)
            ->assertForbidden();

        \Livewire\Livewire::test(EditArtshowPickup::class, ['record' => $pickup->getRouteKey()])
            ->assertForbidden();
    }

    private static function ddasPageCrudCases(): array
    {
        return [
            'dealer' => [
                'create_page' => CreateDealer::class,
                'edit_page' => EditDealer::class,
                'create_data' => function () {
                    $user = User::factory()->create();
                    $location = SigLocation::factory()->create();
                    $tag = DealerTagFactory::new()->create();

                    return [
                        'user_id' => $user->id,
                        'approval' => Approval::PENDING->value,
                        'name' => 'Feature Dealer',
                        'gallery_link' => 'https://example.test/dealer',
                        'sig_location_id' => $location->id,
                        'info' => 'Dealer info',
                        'info_en' => 'Dealer info en',
                        'additional_info' => 'Dealer additional info',
                        'icon_file' => null,
                        'tags' => [$tag->id],
                    ];
                },
                'record_lookup' => fn () => Dealer::query()->where('name', 'Feature Dealer')->first(),
                'edit_data' => function (Dealer $record) {
                    return [
                        'user_id' => $record->user_id,
                        'approval' => Approval::APPROVED->value,
                        'name' => 'Feature Dealer Updated',
                        'gallery_link' => 'https://example.test/dealer-updated',
                        'sig_location_id' => $record->sig_location_id,
                        'info' => 'Dealer info updated',
                        'info_en' => 'Dealer info en updated',
                        'additional_info' => 'Dealer additional info updated',
                        'icon_file' => null,
                        'tags' => $record->tags->pluck('id')->all(),
                    ];
                },
                'assert_updated' => function (?Dealer $record): void {
                    self::assertSame('Feature Dealer Updated', $record?->name);
                    self::assertSame(Approval::APPROVED, $record?->approval);
                },
                'assert_deleted' => fn () => self::assertFalse(Dealer::query()->where('name', 'Feature Dealer Updated')->exists()),
            ],
        ];
    }

    private static function ddasActionCrudCases(): array
    {
        return [
            'artshow-bid' => [
                'list_page' => ListArtshowBids::class,
                'create_data' => function () {
                    $artistOwner = User::factory()->create();
                    $bidder = User::factory()->create();
                    $artist = ArtshowArtist::factory()->create([
                        'user_id' => $artistOwner->id,
                    ]);
                    $item = ArtshowItem::factory()->create([
                        'artshow_artist_id' => $artist->id,
                        'approval' => Approval::APPROVED->value,
                        'auction' => true,
                        'locked' => false,
                        'sold' => false,
                        'starting_bid' => 10,
                    ]);

                    return [
                        'artshow_item_id' => $item->id,
                        'user_id' => $bidder->id,
                        'value' => 15,
                    ];
                },
                'record_lookup' => fn () => ArtshowBid::query()->where('value', 15)->first(),
                'edit_data' => function (ArtshowBid $record) {
                    return [
                        'artshow_item_id' => $record->artshow_item_id,
                        'user_id' => $record->user_id,
                        'value' => 20,
                    ];
                },
                'assert_updated' => function (?ArtshowBid $record): void {
                    self::assertSame(20, (int) $record?->value);
                },
                'delete_action' => null,
                'bulk_delete_action' => DeleteBulkAction::class,
                'assert_deleted' => fn () => self::assertFalse(ArtshowBid::query()->where('value', 20)->exists()),
            ],
        ];
    }

    private static function ddasEditOnlyCases(): array
    {
        return [
            'artshow-item' => [
                'record_factory' => fn () => ArtshowItem::factory()->create([
                    'approval' => Approval::PENDING->value,
                    'auction' => true,
                    'starting_bid' => 5,
                    'charity_percentage' => 10,
                    'image' => null,
                ]),
                'edit_page' => EditArtshowItem::class,
                'edit_data' => function (ArtshowItem $record) {
                    return [
                        'name' => 'Feature Item Updated',
                        'approval' => Approval::APPROVED->value,
                        'description' => 'Updated item description',
                        'description_en' => 'Updated item description en',
                        'auction' => true,
                        'starting_bid' => 25,
                        'charity_percentage' => 35,
                        'additional_info' => 'Updated additional info',
                        'image' => null,
                        'rating' => Rating::NSFW->value,
                        'locked' => true,
                    ];
                },
                'assert_updated' => function (?ArtshowItem $record): void {
                    self::assertSame('Feature Item Updated', $record?->name);
                    self::assertSame(Approval::APPROVED, $record?->approval);
                    self::assertSame(Rating::NSFW, $record?->rating);
                },
                'delete_action' => DeleteAction::class,
                'assert_deleted' => fn () => self::assertFalse(ArtshowItem::query()->where('name', 'Feature Item Updated')->exists()),
            ],
        ];
    }
}
