<?php

namespace App\Console\Commands;

use App\Models\Gallery;
use App\Services\ImageStore;
use Illuminate\Console\Command;

class SyncGalleries extends Command
{
    protected $signature = 'galleries:sync {--thumbs : Fehlende Vorschaubilder erzeugen}';

    protected $description = 'Gleicht Galerien mit den Bilderordnern ab';

    public function handle(ImageStore $images): int
    {
        if (! $images->available()) {
            $this->error('Bilderordner fehlt: '.config('filesystems.disks.images.root'));

            return self::FAILURE;
        }
        $thumbs = 0;
        foreach (Gallery::all() as $gallery) {
            $this->line("{$gallery->path}: {$images->syncGallery($gallery)} Bilder");
            if ($this->option('thumbs')) {
                foreach ($gallery->images()->pluck('path') as $path) {
                    $thumbs += (int) $images->makeThumb($path);
                }
            }
        }
        $this->info("Neue Vorschaubilder: {$thumbs}");

        return self::SUCCESS;
    }
}
