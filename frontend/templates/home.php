<section class="hero"><div class="wrap">
    <div><h1><?= e($title) ?></h1><p><?= e($intro) ?></p></div>
    <?php if ($events) { ?><div class="hero-events"><h2>Nächste Termine</h2>
        <?php foreach ($events as $event) { ?><?= view('event-row', ['event' => $event]) ?><?php } ?>
        <a href="/termine">Alle Termine</a></div><?php } ?>
</div></section>
<section class="wrap section"><header class="section-head"><h2>Neues</h2><a href="/news">Alle Beiträge</a></header>
    <div class="cards cards-lead"><?php foreach ($articles as $article) { ?><?= view('article-card', ['article' => $article]) ?><?php } ?></div></section>
<?php if ($galleries) { ?><section class="wrap section"><header class="section-head"><h2>Galerien</h2><a href="/galerien">Alle Galerien</a></header>
    <div class="gallery-grid"><?php foreach ($galleries as $gallery) { ?><?= view('gallery-card', ['gallery' => $gallery]) ?><?php } ?></div></section><?php } ?>
