<nav aria-label="Breadcrumb">
    <ol class="breadcrumb flex-wrap mb-3">
        <?php foreach ($items as $index => $item): ?>
            <?php $current = $item['current'] ?? ($index === array_key_last($items) && !isset($item['url'])); ?>
            <li class="breadcrumb-item<?= $current ? ' active' : '' ?>"<?= $current ? ' aria-current="page"' : '' ?>>
                <?php if (isset($item['url'])): ?>
                    <a class="support-link" href="<?= htmlspecialchars($item['url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($item['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
                <?php else: ?>
                    <?= htmlspecialchars($item['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
