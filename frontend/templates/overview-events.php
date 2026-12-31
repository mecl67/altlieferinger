<?php
$all = [...$overview['upcoming'], ...$overview['past']];
$wanted = (string) ($_GET['monat'] ?? '');
$month = new DateTimeImmutable((preg_match('~^20\d\d-(0[1-9]|1[0-2])$~', $wanted) ? $wanted : date('Y-m')).'-01');
$from = $month->modify('-'.((int) $month->format('N') - 1).' days');
$until = $month->modify('last day of this month');
$until = $until->modify('+'.(7 - (int) $until->format('N')).' days');
$byDay = [];
foreach ($all as $event) {
    $last = local($event['ende'] ?: $event['beginnzeit'])->format('Y-m-d');
    for ($d = local($event['beginnzeit']), $n = 0; $d->format('Y-m-d') <= $last && $n < 60; $d = $d->modify('+1 day'), $n++) {
        $byDay[$d->format('Y-m-d')][] = $event;
    }
}
$first = array_shift($overview['upcoming']);
?>
<div class="wrap section">
    <header class="page-head"><h1><?= e($overview['title']) ?></h1><?php if ($overview['intro']) { ?><p><?= e($overview['intro']) ?></p><?php } ?>
        <p><a href="/termine.ics">Kalender abonnieren (ICS)</a></p></header>
    <?php if ($first) { ?><section class="event-feature">
        <?php if ($first['bild']) { ?><img src="<?= e($first['bild']['url']) ?>" alt="<?= e($first['bild']['alt']) ?>"><?php } ?>
        <div><h2><a href="<?= e($first['url']) ?>"><?= e($first['name']) ?></a></h2><p><?= e(event_time($first)) ?></p><?php if ($first['ort']) { ?><p><?= e($first['ort']) ?></p><?php } ?></div>
    </section><?php } else { ?><p>Derzeit sind keine Termine eingetragen.</p><?php } ?>
    <div class="event-columns">
        <div><?php if ($overview['upcoming']) { ?><h2>Weitere Termine</h2><?php foreach ($overview['upcoming'] as $event) { ?><?= view('event-row', ['event' => $event]) ?><?php } ?><?php } ?>
            <?php if ($overview['past']) { ?><h2>Vergangene Termine</h2><?php foreach ($overview['past'] as $event) { ?><?= view('event-row', ['event' => $event]) ?><?php } ?><?php } ?></div>
        <section class="calendar" id="kalender" aria-label="Monatskalender">
            <header><a href="/termine?monat=<?= $month->modify('-1 month')->format('Y-m') ?>#kalender" aria-label="Voriger Monat">&larr;</a>
                <h2><?= e(MONTHS[(int) $month->format('n')].' '.$month->format('Y')) ?></h2>
                <a href="/termine?monat=<?= $month->modify('+1 month')->format('Y-m') ?>#kalender" aria-label="Nächster Monat">&rarr;</a></header>
            <table><thead><tr><?php foreach (['Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa', 'So'] as $name) { ?><th scope="col"><?= $name ?></th><?php } ?></tr></thead><tbody>
            <?php for ($d = $from; $d <= $until; $d = $d->modify('+1 day')) { $events = $byDay[$d->format('Y-m-d')] ?? []; ?>
                <?= $d->format('N') === '1' ? '<tr>' : '' ?>
                <td class="<?= $d->format('m') === $month->format('m') ? '' : 'outside' ?><?= $d->format('Y-m-d') === date('Y-m-d') ? ' today' : '' ?>">
                    <?php if ($events) { ?><a class="<?= $events[0]['vergangen'] ? 'is-past' : '' ?>" href="<?= e($events[0]['url']) ?>" title="<?= e(implode(', ', array_column($events, 'name'))) ?>"><?= $d->format('j') ?></a><?php } else { ?><?= $d->format('j') ?><?php } ?></td>
                <?= $d->format('N') === '7' ? '</tr>' : '' ?>
            <?php } ?></tbody></table>
        </section>
    </div>
</div>
