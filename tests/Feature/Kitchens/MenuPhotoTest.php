<?php

namespace Tests\Feature\Kitchens;

use App\Ai\Agents\FoodPhotoQueryAgent;
use App\Models\MenuItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The AI turns a dish into Unsplash searches, and a picked photo is kept
 * as an Unsplash link with its photographer's credit (Unsplash's terms).
 */
class MenuPhotoTest extends TestCase
{
    use CreatesKitchens, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.food_photos.unsplash_key' => 'unsplash-key']);
    }

    private function fakeUnsplash(): void
    {
        Http::fake([
            'api.unsplash.com/search/photos*' => Http::response(['results' => [
                ['id' => 'abc-1', 'urls' => ['small' => 'https://images.unsplash.com/abc-1-small'], 'user' => ['name' => 'Wanjiku']],
                ['id' => 'def_2', 'urls' => ['small' => 'https://images.unsplash.com/def-2-small'], 'user' => ['name' => 'Otieno']],
            ]]),
            'api.unsplash.com/photos/abc-1/download*' => Http::response(['url' => 'https://images.unsplash.com/abc-1-full']),
            'api.unsplash.com/photos/abc-1' => Http::response([
                'id' => 'abc-1',
                'urls' => ['regular' => 'https://images.unsplash.com/abc-1-regular'],
                'user' => ['name' => 'Wanjiku', 'links' => ['html' => 'https://unsplash.com/@wanjiku']],
                'links' => ['download_location' => 'https://api.unsplash.com/photos/abc-1/download?ixid=1'],
            ]),
        ]);
    }

    public function test_the_ai_turns_the_dish_into_unsplash_searches(): void
    {
        FoodPhotoQueryAgent::fake([['queries' => ['beef stew with rice']]]);
        $this->fakeUnsplash();
        $owner = $this->owner();
        $this->kitchenFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/menu-items/photos/suggest', [
                'name' => 'Beef',
                'category' => 'Main course',
                'subcategory' => 'Rice',
            ])
            ->assertOk()
            ->assertJsonPath('data.queries', ['beef stew with rice'])
            ->assertJsonCount(2, 'data.photos')
            ->assertJsonPath('data.photos.0.id', 'unsplash:abc-1')
            ->assertJsonPath('data.photos.0.thumbnail', 'https://images.unsplash.com/abc-1-small')
            ->assertJsonPath('data.photos.1.photographer', 'Otieno');

        FoodPhotoQueryAgent::assertPrompted(fn ($prompt) => $prompt->contains('Rice'));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'search/photos')
            && $request['query'] === 'beef stew with rice'
            && $request->hasHeader('Authorization', 'Client-ID unsplash-key'));
    }

    public function test_without_the_ai_the_dish_name_is_searched(): void
    {
        FoodPhotoQueryAgent::fake(fn () => throw new \RuntimeException('Gemini is down'));
        $this->fakeUnsplash();
        $owner = $this->owner();
        $this->kitchenFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/menu-items/photos/suggest', ['name' => 'Beef', 'subcategory' => 'Rice'])
            ->assertOk()
            ->assertJsonPath('data.queries', ['Beef with Rice']);
    }

    public function test_a_picked_photo_is_kept_as_a_credited_unsplash_link(): void
    {
        $this->fakeUnsplash();
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/menu-items', [
                'kitchenId' => $kitchen->id,
                'name' => 'Beef',
                'price' => 400,
                'suggestedPhotoId' => 'unsplash:abc-1',
            ])
            ->assertCreated()
            ->assertJsonPath('data.image', 'https://images.unsplash.com/abc-1-regular')
            ->assertJsonPath('data.imageCredit.name', 'Wanjiku');

        // Unsplash is told the photo was used.
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'photos/abc-1/download'));

        $this
            ->getJson("/api/public/kitchens/{$kitchen->id}")
            ->assertJsonPath('data.menuItems.0.image', 'https://images.unsplash.com/abc-1-regular')
            ->assertJsonPath('data.menuItems.0.imageCredit.url', 'https://unsplash.com/@wanjiku?utm_source=black_pepper&utm_medium=referral');
    }

    public function test_only_unsplash_photo_ids_are_accepted(): void
    {
        Http::fake();
        $owner = $this->owner();
        $kitchen = $this->kitchenFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/menu-items', [
                'kitchenId' => $kitchen->id,
                'name' => 'Beef',
                'price' => 400,
                'suggestedPhotoId' => 'https://evil.example/x.jpg',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['suggestedPhotoId']);

        Http::assertNothingSent();
        $this->assertDatabaseCount(MenuItem::class, 0);
    }

    public function test_people_without_a_kitchen_cannot_search(): void
    {
        $this->actingAs($this->owner(), 'sanctum')
            ->postJson('/api/menu-items/photos/suggest', ['name' => 'Beef'])
            ->assertForbidden();
    }
}
