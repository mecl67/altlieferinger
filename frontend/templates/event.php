<article class="wrap narrow section<?= $event['vergangen'] ? ' event-over' : '' ?>">
    <header class="page-head"><a href="/termine">Termine</a><h1><?= e($event['name']) ?></h1></header>
    <?php if ($event['vergangen']) { ?><p class="notice">Dieser Termin ist vorbei.<?php if ($event['nachbericht']) { ?> <a href="<?= e($event['nachbericht']) ?>">Nachbericht lesen</a><?php } ?></p><?php } ?>
    <dl class="facts"><dt>Wann</dt><dd><?= e(event_time($event)) ?></dd>
        <?php foreach (['Ort' => 'ort', 'Kategorie' => 'kategorie', 'Kontakt' => 'kontakt'] as $label => $key) { if ($event[$key]) { ?><dt><?= $label ?></dt><dd><?= e($event[$key]) ?></dd><?php } } ?></dl>
    <?php if ($event['bild']) { ?><figure><img src="<?= e($event['bild']['url']) ?>" alt="<?= e($event['bild']['alt']) ?>"></figure><?php } ?>
    <div class="prose"><?= article_html((string) $event['beschreibung'], [], $event['url']) ?></div>
</article>
