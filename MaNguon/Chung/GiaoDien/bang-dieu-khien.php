<header class="dashboard-heading">
    <h1>Xin chào, <?= $escape($user['ten_hien_thi']) ?></h1>
</header>
<?php if (isset($workOverview)): ?>
    <?php require $src.'/'.$workOverview; ?>
<?php elseif (isset($workItems)): ?>
    <?php $activeWork=array_filter($workItems); ?>
    <section class="quick-access work-items">
        <h2>Việc cần theo dõi</h2>
        <?php if (!$activeWork): ?><p class="empty-state">Hiện chưa có việc cần xử lý.</p><?php else: ?>
        <div class="quick-grid">
            <?php foreach ($activeWork as $group=>$items): ?>
            <article class="card">
                <h3><?= $escape($group) ?></h3>
                <ul class="work-list"><?php foreach ($items as [$label,$href,$detail]): ?>
                    <li><a href="<?= $escape($href) ?>"><?= $escape($label) ?></a><p><?= $escape($detail) ?></p></li>
                <?php endforeach ?></ul>
            </article>
            <?php endforeach ?>
        </div>
        <?php endif ?>
    </section>
<?php endif ?>
<div class="metrics" aria-label="Tóm tắt hoạt động">
<?php foreach ($metrics as [$key,$label,$glyph,$href]): ?>
    <a class="metric" href="<?= $escape($href) ?>">
        <span class="metric-symbol"><?= $icon($glyph) ?></span>
        <span class="metric-copy"><strong><?= $escape(number_format((int)$counts[$key],0,',','.')) ?></strong><span><?= $escape($label) ?></span></span>
        <?= $icon('arrow-up-right') ?>
    </a>
<?php endforeach ?>
</div>