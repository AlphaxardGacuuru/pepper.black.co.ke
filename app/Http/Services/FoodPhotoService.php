<?php

namespace App\Http\Services;

use App\Ai\Agents\FoodPhotoQueryAgent;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Suggests photos for a dish: the AI turns its name into searches, which
 * run on Unsplash (gallery's app). Unsplash's API terms require showing
 * the photo from Unsplash, crediting the photographer and telling Unsplash
 * when a photo is used, so a picked photo is kept as a link, not a file.
 */
class FoodPhotoService extends Service
{
    /**
     * Photos to pick from, each as `id` ("unsplash:abc"), `thumbnail` and
     * `photographer`, plus the searches that found them.
     *
     * @return array{queries: array<int, string>, photos: array<int, array<string, string>>}
     */
    public function suggest(string $name, ?string $category = null, ?string $subcategory = null, ?string $description = null): array
    {
        $queries = $this->queries($name, $category, $subcategory, $description);

        $photos = collect($queries)
            ->flatMap(fn (string $query) => $this->search($query))
            ->unique("id")
            ->take(config("services.food_photos.limit"))
            ->values()
            ->all();

        return ["queries" => $queries, "photos" => $photos];
    }

    /**
     * The picked photo's link and credit, once Unsplash has been told it's
     * used. Null when the id isn't a photo Unsplash knows.
     *
     * @return array{url: string, credit: array{name: string, url: string}}|null
     */
    public function use(string $id): ?array
    {
        $photoId = str($id)->after("unsplash:");

        if (! str($id)->startsWith("unsplash:") || ! preg_match('/^[A-Za-z0-9_-]+$/', $photoId)) {
            return null;
        }

        try {
            $photo = $this->client()
                ->get("/photos/{$photoId}")
                ->throw()
                ->json();

            $this->client()
                ->get($photo["links"]["download_location"])
                ->throw();
        } catch (Throwable $exception) {
            Log::warning("Using Unsplash photo {$photoId} failed: {$exception->getMessage()}");

            return null;
        }

        return [
            "url" => $photo["urls"]["regular"],
            "credit" => [
                "name" => $photo["user"]["name"],
                "url" => $photo["user"]["links"]["html"] . "?utm_source=black_pepper&utm_medium=referral",
            ],
        ];
    }

    /**
     * The AI's searches for the dish, or its plain name when the AI is
     * unavailable.
     *
     * @return array<int, string>
     */
    protected function queries(string $name, ?string $category, ?string $subcategory, ?string $description): array
    {
        $fallback = collect([$subcategory ? "{$name} with {$subcategory}" : $name]);

        try {
            $agent = new FoodPhotoQueryAgent($name, $category, $subcategory, $description);
            $response = $agent->prompt($agent->dishPrompt());
        } catch (Throwable $exception) {
            Log::warning("Food photo searches failed for \"{$name}\": {$exception->getMessage()}");

            return $fallback->all();
        }

        return collect($response["queries"] ?? [])
            ->map(fn ($query) => str((string) $query)
                ->squish()
                ->limit(60, "")
                ->toString())
            ->filter()
            ->whenEmpty(fn () => $fallback)
            ->unique()
            ->take(3)
            ->values()
            ->all();
    }

    /**
     * Unsplash's photos for the search, kept for a day. A failed search
     * finds nothing and isn't kept.
     *
     * @return Collection<int, array<string, string>>
     */
    protected function search(string $query): Collection
    {
        if (! config("services.food_photos.unsplash_key")) {
            return collect();
        }

        try {
            return Cache::remember("food-photos:unsplash:" . md5($query), now()->addDay(), fn () => collect($this->client()
                ->get("/search/photos", [
                    "query" => $query,
                    "per_page" => 9,
                    "content_filter" => "high",
                ])
                ->throw()
                ->json("results", []))
                ->map(fn (array $photo) => [
                    "id" => "unsplash:{$photo["id"]}",
                    "thumbnail" => $photo["urls"]["small"],
                    "photographer" => $photo["user"]["name"] ?? "",
                ]));
        } catch (Throwable $exception) {
            Log::warning("Unsplash search for \"{$query}\" failed: {$exception->getMessage()}");

            return collect();
        }
    }

    protected function client(): PendingRequest
    {
        return Http::baseUrl("https://api.unsplash.com")
            ->timeout(10)
            ->withHeaders([
                "Authorization" => "Client-ID " . config("services.food_photos.unsplash_key"),
                "Accept-Version" => "v1",
            ]);
    }
}
