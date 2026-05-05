<?php foreach ($flashSuccess ?? [] as $msg): ?>
<div class="mb-4 flex items-center gap-3 bg-green-50 border border-green-300 text-green-800 px-4 py-3 rounded-lg">
    <i class="fa-solid fa-circle-check text-green-500"></i>
    <span><?= htmlspecialchars($msg) ?></span>
</div>
<?php endforeach; ?>
<?php foreach ($flashError ?? [] as $msg): ?>
<div class="mb-4 flex items-center gap-3 bg-red-50 border border-red-300 text-red-800 px-4 py-3 rounded-lg">
    <i class="fa-solid fa-triangle-exclamation text-red-500"></i>
    <span><?= htmlspecialchars($msg) ?></span>
</div>
<?php endforeach; ?>
