<?php $start = local($event['beginnzeit']); ?>
<article class="event<?= $event['vergangen'] ? ' is-past' : '' ?>">
    <time class="event-date" datetime="<?= e($event['beginnzeit']) ?>"><b><?= $start->format('j') ?></b><?= e(mb_substr(MONTHS[(int) $start->format('n')], 0, 3)) ?> <?= $start->format('Y') ?></time>
    <div><h3><a href="<?= e($event['url']) ?>"><?= e($event['name']) ?></a></h3>
        <p><?= e(implode(', ', array_filter([$start->format('H:i').' Uhr', $event['ort'], $event['kategorie']]))) ?></p>
        <?php if ($event['nachbericht']) { ?><p><a href="<?= e($event['nachbericht']) ?>">Nachbericht lesen</a></p><?php } ?></div>
</article>
