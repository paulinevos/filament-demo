<?php

namespace App\Console\Commands;

use App\Models\Species;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

#[Signature('zoo:generate-images
    {--limit= : Generate at most this many images}
    {--only= : Generate only for one species slug, e.g. african-lion}
    {--force : Overwrite images that already exist}')]
#[Description('Generate cartoon illustrations for the zoo species via Gemini')]
class GenerateAnimalImages extends Command
{
    private const array MODELS = ['gemini-3.1-flash-image', 'gemini-2.5-flash-image'];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $key = config('services.gemini.key');

        if (! $key) {
            $this->error('GEMINI_API_KEY is not set in your .env.');

            return self::FAILURE;
        }

        $species = $this->speciesToGenerate();

        if ($species->isEmpty()) {
            $this->warn('No species matched the given options.');

            return self::FAILURE;
        }

        $this->info(sprintf('Generating %d image(s)...', $species->count()));

        $species->each(fn (Species $animal) => $this->generateFor($animal, $key));

        return self::SUCCESS;
    }

    /**
     * @return Collection<int, Species>
     */
    private function speciesToGenerate(): Collection
    {
        $query = Species::query()->orderBy('name');

        if ($only = $this->option('only')) {
            $query->where('name', Str::headline($only));
        }

        if ($limit = $this->option('limit')) {
            $query->limit((int) $limit);
        }

        return $query->get();
    }

    private function generateFor(Species $species, string $key): void
    {
        $targetPath = $this->targetPathFor($species);

        if (file_exists($targetPath) && ! $this->option('force')) {
            $this->line("  skipped {$species->name} (image already exists)");

            return;
        }

        $image = $this->requestImage($this->promptFor($species), $key);

        if ($image === null) {
            $this->warn("  failed {$species->name}");

            return;
        }

        file_put_contents($targetPath, $image);
        $this->line("  generated {$species->name} -> ".basename($targetPath));

        // Stay comfortably inside the free-tier request rate.
        sleep(2);
    }

    private function requestImage(string $prompt, string $key): ?string
    {
        foreach (self::MODELS as $model) {
            $image = $this->requestImageWith($model, $prompt, $key);

            if ($image !== null) {
                return $image;
            }
        }

        return null;
    }

    private function requestImageWith(string $model, string $prompt, string $key): ?string
    {
        $response = Http::withHeaders(['x-goog-api-key' => $key])
            ->timeout(180)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'contents' => [
                    ['parts' => [['text' => $prompt]]],
                ],
                'generationConfig' => ['responseModalities' => ['TEXT', 'IMAGE']],
            ]);

        if ($response->failed()) {
            $this->warn("  {$model}: ".$response->json('error.message', 'request failed'));

            return null;
        }

        return $this->extractImage($response->json());
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function extractImage(array $payload): ?string
    {
        $parts = data_get($payload, 'candidates.0.content.parts', []);

        foreach ($parts as $part) {
            $inline = $part['inlineData'] ?? $part['inline_data'] ?? null;

            if (is_array($inline) && isset($inline['data'])) {
                return base64_decode($inline['data']);
            }
        }

        return null;
    }

    private function promptFor(Species $species): string
    {
        return sprintf(
            "Children's picture book illustration of a cute baby %s, big sparkling eyes, soft rounded shapes, warm pastel colors, hand-painted watercolor style, soft dappled light, lush painterly foliage background, warm nostalgic atmosphere, whimsical Japanese animated film aesthetic, gentle linework, centered full character portrait, no text, no watermark.",
            Str::lower($species->name),
        );
    }

    private function targetPathFor(Species $species): string
    {
        return public_path('images/animals/'.Str::slug($species->name).'.png');
    }
}
