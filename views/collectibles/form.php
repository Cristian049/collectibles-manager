<?php $isEdit = !empty($item); ?>
<div class="max-w-3xl mx-auto">
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow p-8">
        <h1 class="text-2xl font-bold mb-6">
            <i class="fa-solid fa-<?= $isEdit ? 'pen' : 'plus-circle' ?> text-amber-500 mr-2"></i>
            <?= $isEdit ? "Edit — " . htmlspecialchars($item['name']) : 'Add New Collectible' ?>
        </h1>

        <form action="<?= $isEdit ? "/collectibles/{$item['id']}/update" : '/collectibles' ?>" method="POST"
              enctype="multipart/form-data" class="space-y-5">

            <div class="grid md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required maxlength="200"
                        value="<?= htmlspecialchars($item['name'] ?? '') ?>"
                        class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Category <span class="text-red-500">*</span></label>
                    <select name="category_id" required class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <option value="">Select category…</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($item['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Condition <span class="text-red-500">*</span></label>
                    <select name="condition" required class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <?php foreach (['Poor','Fair','Good','Very Good','Excellent','Mint'] as $c): ?>
                        <option value="<?= $c ?>" <?= ($item['condition'] ?? 'Good') === $c ? 'selected' : '' ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Year</label>
                    <input type="number" name="year" min="1000" max="<?= date('Y') ?>"
                        value="<?= $item['year'] ?? '' ?>"
                        class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Manufacturer</label>
                    <input type="text" name="manufacturer" maxlength="150"
                        value="<?= htmlspecialchars($item['manufacturer'] ?? '') ?>"
                        class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                </div>
            </div>

            <div class="grid md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Purchase Price ($)</label>
                    <input type="number" name="purchase_price" min="0" step="0.01"
                        value="<?= $item['purchase_price'] ?? '' ?>"
                        class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Estimated Value ($)</label>
                    <input type="number" name="estimated_value" min="0" step="0.01"
                        value="<?= $item['estimated_value'] ?? '' ?>"
                        class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Collection</label>
                    <select name="collection_id" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <option value="">None</option>
                        <?php foreach ($userCollections as $col): ?>
                        <option value="<?= $col['id'] ?>" <?= ($item['collection_id'] ?? '') == $col['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($col['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- For Sale / Trade -->
            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl p-4 grid md:grid-cols-2 gap-4">
                <div>
                    <label class="flex items-center gap-2 mb-3 cursor-pointer">
                        <input type="checkbox" name="is_for_sale" value="1" id="forSaleCheck"
                            class="rounded accent-green-500 w-4 h-4"
                            <?= !empty($item['is_for_sale']) ? 'checked' : '' ?>
                            onchange="document.getElementById('askingPriceWrap').classList.toggle('hidden', !this.checked)">
                        <span class="font-semibold text-sm">List for Sale</span>
                    </label>
                    <div id="askingPriceWrap" class="<?= empty($item['is_for_sale']) ? 'hidden' : '' ?>">
                        <input type="number" name="asking_price" min="0" step="0.01" placeholder="Asking price ($)"
                            value="<?= $item['asking_price'] ?? '' ?>"
                            class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-400">
                    </div>
                </div>
                <div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_for_trade" value="1"
                            class="rounded accent-blue-500 w-4 h-4"
                            <?= !empty($item['is_for_trade']) ? 'checked' : '' ?>>
                        <span class="font-semibold text-sm">Open for Trade</span>
                    </label>
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5">Tags <span class="text-gray-400 dark:text-gray-500 font-normal">(comma-separated)</span></label>
                <input type="text" name="tags" placeholder="vintage, rare, sealed…"
                    value="<?= htmlspecialchars(implode(', ', $item['tags'] ?? [])) ?>"
                    class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="text-sm font-semibold">Description</label>
                    <button type="button" id="aiDescBtn"
                        onclick="aiGenerateDescription()"
                        class="flex items-center gap-1.5 text-xs px-3 py-1.5 bg-violet-50 dark:bg-violet-500/10 text-violet-700 dark:text-violet-300 border border-violet-200 dark:border-violet-700 rounded-lg hover:bg-violet-100 dark:hover:bg-violet-500/20 transition font-semibold">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                        <span id="aiDescBtnText">AI Generate</span>
                    </button>
                </div>
                <textarea name="description" id="descriptionField" rows="4" maxlength="2000"
                    class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400 resize-none"
                    placeholder="Describe condition, provenance, notable details…"><?= htmlspecialchars($item['description'] ?? '') ?></textarea>
                <p id="aiDescError" class="text-xs text-red-500 mt-1 hidden"></p>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5">Images <span class="text-gray-400 dark:text-gray-500 font-normal">(up to 8)</span></label>
                <?php if ($isEdit && !empty($item['images'])): ?>
                <div class="flex flex-wrap gap-3 mb-3">
                    <?php foreach ($item['images'] as $img): ?>
                    <div class="relative">
                        <img src="<?= htmlspecialchars($img['url']) ?>" class="w-24 h-20 object-cover rounded-lg border">
                        <label class="absolute top-1 left-1 bg-red-500 text-white text-xs px-1.5 py-0.5 rounded cursor-pointer flex items-center gap-1">
                            <input type="checkbox" name="delete_images[]" value="<?= htmlspecialchars($img['public_id']) ?>" class="sr-only">
                            <i class="fa-solid fa-trash text-xs"></i>
                        </label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <input type="file" name="images[]" multiple accept="image/*"
                    class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100">
            </div>

            <div class="flex gap-3 pt-2">
                <button type="submit" class="px-8 py-2.5 bg-amber-400 text-gray-900 font-bold rounded-lg hover:bg-amber-300 transition">
                    <?= $isEdit ? 'Save Changes' : 'Add Collectible' ?>
                </button>
                <a href="<?= $isEdit ? "/collectibles/{$item['id']}" : '/collectibles' ?>"
                   class="px-6 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-semibold hover:bg-gray-50 dark:hover:bg-gray-700 transition">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
async function aiGenerateDescription() {
    const btn     = document.getElementById('aiDescBtn');
    const btnText = document.getElementById('aiDescBtnText');
    const errEl   = document.getElementById('aiDescError');
    const textarea = document.getElementById('descriptionField');

    const name         = document.querySelector('[name="name"]')?.value?.trim();
    const categoryEl   = document.querySelector('[name="category_id"]');
    const category     = categoryEl?.options[categoryEl.selectedIndex]?.text?.trim();
    const condition    = document.querySelector('[name="condition"]')?.value?.trim();
    const year         = document.querySelector('[name="year"]')?.value?.trim();
    const manufacturer = document.querySelector('[name="manufacturer"]')?.value?.trim();
    const tags         = document.querySelector('[name="tags"]')?.value?.trim();

    if (!name || !category || category === 'Select category…') {
        errEl.textContent = 'Please fill in Name and Category first.';
        errEl.classList.remove('hidden');
        return;
    }

    errEl.classList.add('hidden');
    btn.disabled = true;
    btnText.textContent = 'Generating…';

    try {
        const res = await fetch('/api/ai/generate-description', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ name, category, condition, year, manufacturer, tags }),
        });
        const data = await res.json();
        if (data.error) throw new Error(data.error);
        textarea.value = data.description;
    } catch (e) {
        errEl.textContent = e.message || 'AI request failed. Try again.';
        errEl.classList.remove('hidden');
    } finally {
        btn.disabled = false;
        btnText.textContent = 'AI Generate';
    }
}
</script>
