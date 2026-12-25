<?php

namespace Database\Seeders;

use App\Models\Blog;
use App\Models\Payvoice;
use Illuminate\Database\Seeder;

class PayvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $blogIds = Blog::query()->pluck('id');

        if ($blogIds->isEmpty()) {
            $this->command?->warn('No blogs found. Skipping PayvoiceSeeder.');

            return;
        }

        foreach ($blogIds as $blogId) {
            // Create varying daily volumes so the chart looks realistic.
            for ($day = 29; $day >= 0; $day--) {
                $count = fake()->numberBetween(0, 12);

                if ($count === 0) {
                    continue;
                }

                Payvoice::factory()
                    ->count($count)
                    ->create([
                        'blog_id' => $blogId,
                        'created_at' => now()->subDays($day)->setTime(fake()->numberBetween(0, 23), fake()->numberBetween(0, 59)),
                    ]);
            }
        }
    }
}
