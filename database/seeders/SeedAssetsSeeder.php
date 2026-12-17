<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class SeedAssetsSeeder extends Seeder
{
    public function run(): void
    {
        $source = base_path('seeders_images');
        $destination = storage_path('app/public');

        if (! File::isDirectory($source)) {
            throw new \RuntimeException("Seed asset directory not found: {$source}");
        }

        File::copyDirectory($source, $destination);
    }
}
