<?php $isEdit = !empty($collection); ?>
<div class="max-w-2xl mx-auto">
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow p-8">
        <h1 class="text-2xl font-bold mb-6">
            <i class="fa-solid fa-<?= $isEdit ? 'pen' : 'folder-plus' ?> text-amber-500 mr-2"></i>
            <?= $isEdit ? "Edit — " . htmlspecialchars($collection['name']) : 'New Collection' ?>
        </h1>
        <form action="<?= $isEdit ? "/collections/{$collection['id']}/update" : '/collections' ?>" method="POST"
              enctype="multipart/form-data" class="space-y-5">
            <div>
                <label class="block text-sm font-semibold mb-1.5">Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" required maxlength="150"
                    value="<?= htmlspecialchars($collection['name'] ?? '') ?>"
                    class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1.5">Description</label>
                <textarea name="description" rows="3"
                    class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400 resize-none"><?= htmlspecialchars($collection['description'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1.5">Cover Image</label>
                <?php if (!empty($collection['cover_image'])): ?>
                <img src="<?= htmlspecialchars($collection['cover_image']) ?>" class="w-32 h-24 object-cover rounded-lg mb-2 border">
                <?php endif; ?>
                <input type="file" name="cover_image" accept="image/*"
                    class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100">
            </div>
            <div>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_public" value="1" class="rounded accent-amber-500 w-4 h-4"
                        <?= !empty($collection['is_public']) || !$isEdit ? 'checked' : '' ?>>
                    <span class="font-semibold text-sm">Make this collection public</span>
                </label>
            </div>
            <div class="flex gap-3">
                <button type="submit" class="px-8 py-2.5 bg-amber-400 text-gray-900 font-bold rounded-lg hover:bg-amber-300">
                    <?= $isEdit ? 'Save Changes' : 'Create Collection' ?>
                </button>
                <a href="<?= $isEdit ? "/collections/{$collection['id']}" : '/collections' ?>" class="px-6 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-semibold hover:bg-gray-50 dark:hover:bg-gray-700">Cancel</a>
            </div>
        </form>
    </div>
</div>
