<?php if (!empty($flash)): ?>
<div class="flash <?= htmlspecialchars($flash['type']) ?>">
    <div><?= htmlspecialchars($flash['message']) ?></div>
    <?php if (!empty($flash['details'])): ?>
        <ul><?php foreach ($flash['details'] as $d): ?><li><?= htmlspecialchars($d) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
</div>
<?php endif; ?>
