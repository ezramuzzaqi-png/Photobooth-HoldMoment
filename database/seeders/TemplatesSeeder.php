<?php

namespace Database\Seeders;

use App\Models\Template;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class TemplatesSeeder extends Seeder
{
    public function run(): void
    {
        $rows = json_decode(file_get_contents(database_path('seeders/templates_export.json')), true);
        $disk = Storage::disk('public');

        foreach ($rows as $row) {
            $frame = $row['frame_image'];
            $transparent = preg_replace('/\.png$/', '-transparent.png', $frame);

            foreach ([$frame, $transparent] as $target) {
                if (! $disk->exists($target)) {
                    $source = database_path('seeders/assets/frames/' . basename($target));
                    if (is_file($source)) {
                        $disk->put($target, fopen($source, 'r'));
                    }
                }
            }

            $template = Template::firstOrNew([
                'name' => $row['name'],
                'layout_type' => $row['layout_type'],
            ]);
            $template->forceFill($row)->save();
        }
    }
}