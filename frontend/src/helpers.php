<?php

declare(strict_types=1);

const MONTHS = [1 => 'Jänner', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];
const DAYS = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function local(string $iso): DateTimeImmutable
{
    return (new DateTimeImmutable($iso))->setTimezone(new DateTimeZone('Europe/Vienna'));
}

function day(?string $iso): string
{
    if (! $iso) {
        return '';
    }
    $date = local($iso);

    return $date->format('j. ').MONTHS[(int) $date->format('n')].$date->format(' Y');
}

/** @param array<string, mixed> $event */
function event_time(array $event): string
{
    $start = local($event['beginnzeit']);
    $text = DAYS[(int) $start->format('w')].', '.day($event['beginnzeit']).', '.$start->format('H:i').' Uhr';
    if ($event['ende']) {
        $end = local($event['ende']);
        $text .= $end->format('Ymd') === $start->format('Ymd')
            ? ' bis '.$end->format('H:i').' Uhr' : ' bis '.day($event['ende']).', '.$end->format('H:i').' Uhr';
    }

    return $text;
}

/** @param array<string, mixed> $data */
function view(string $template, array $data = []): string
{
    extract($data, EXTR_SKIP);
    ob_start();
    require __DIR__.'/../templates/'.$template.'.php';

    return (string) ob_get_clean();
}

/**
 * Setzt Galerien ein. Sprungmarken brauchen den vollen Pfad, weil <base href="/"> gesetzt ist;
 * nur so funktionieren die unveraendert importierten Links auf "images/...".
 *
 * @param  array<string, mixed>  $galleries
 */
function article_html(string $html, array $galleries, string $path): string
{
    $html = (string) preg_replace('~(\bhref\s*=\s*["\'])#~i', '${1}'.e($path).'#', $html);

    return (string) preg_replace_callback('~\[\[galerie:(\d+)\]\]~', function (array $m) use ($galleries): string {
        $gallery = $galleries[$m[1]] ?? null;

        return $gallery && $gallery['images'] ? view('slideshow', ['gallery' => $gallery]) : '';
    }, $html);
}
