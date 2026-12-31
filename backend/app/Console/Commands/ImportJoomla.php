<?php

namespace App\Console\Commands;

use App\Import\JoomlaImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class ImportJoomla extends Command
{
    protected $signature = 'joomla:import
        {--source= : URL oder Dateipfad der Exportdatei}
        {--dry-run : Alles pruefen, nichts speichern}
        {--force : Auch im CMS bearbeitete Artikel ueberschreiben}';

    protected $description = 'Importiert den Joomla-Export (wiederholbar)';

    public function handle(JoomlaImporter $importer): int
    {
        $source = $this->option('source') ?: config('cms.joomla.source');
        $this->info('Quelle: '.$source);
        if (preg_match('~^https?://~i', $source)) {
            $json = Http::timeout(60)->retry(2, 1000)->get($source)->throw()->body();
        } elseif (is_file($source)) {
            $json = (string) file_get_contents($source);
        } else {
            $this->error('Datei nicht gefunden.');

            return self::FAILURE;
        }
        $records = json_decode((string) preg_replace('/^\\xEF\\xBB\\xBF/', '', $json), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($records) || ! array_is_list($records)) {
            $this->error('Die Datei enthaelt keine Liste von Artikeln.');

            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        $report = $importer->run($records, $dry, (bool) $this->option('force'));

        $this->table(['Ergebnis', 'Anzahl'], [['Datensaetze gelesen', count($records)],
            ...array_map(fn ($key, $n) => [$key, $n], array_keys($report->counts), $report->counts)]);
        foreach ($report->warnings as $warning) {
            $this->warn('- '.$warning);
        }

        $log = storage_path('logs/joomla-import-'.now()->format('Y-m-d_His').($dry ? '-dry-run' : '').'.json');
        file_put_contents($log, json_encode([
            'quelle' => $source, 'dry_run' => $dry, 'zeit' => now()->toIso8601String(),
            'datensaetze' => count($records), 'zaehler' => $report->counts, 'warnungen' => $report->warnings,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->info(($dry ? 'Probelauf beendet, nichts gespeichert. ' : 'Import gespeichert. ').'Protokoll: '.$log);

        return self::SUCCESS;
    }
}
