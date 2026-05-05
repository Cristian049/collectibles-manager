<div class="max-w-2xl mx-auto">
    <h1 class="text-2xl font-bold mb-6">My Profile</h1>
    <div class="bg-white rounded-2xl shadow p-8">
        <form action="/dashboard/profile" method="POST" enctype="multipart/form-data" class="space-y-6">
            <!-- Avatar -->
            <div class="flex items-center gap-6">
                <?php if ($user['avatar']): ?>
                <img src="<?= htmlspecialchars($user['avatar']) ?>" class="w-24 h-24 rounded-full object-cover border-4 border-amber-400">
                <?php else: ?>
                <div class="w-24 h-24 rounded-full bg-gray-200 flex items-center justify-center text-gray-400 text-4xl"><i class="fa-solid fa-user"></i></div>
                <?php endif; ?>
                <div>
                    <label class="block text-sm font-semibold mb-1.5">Profile Photo</label>
                    <input type="file" name="avatar" accept="image/*"
                        class="text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100">
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5">Username</label>
                <input type="text" value="<?= htmlspecialchars($user['username']) ?>" disabled
                    class="w-full border rounded-lg px-3 py-2.5 text-sm bg-gray-50 text-gray-400 cursor-not-allowed">
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5">Email</label>
                <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled
                    class="w-full border rounded-lg px-3 py-2.5 text-sm bg-gray-50 text-gray-400 cursor-not-allowed">
            </div>

            <div>
                <label class="block text-sm font-semibold mb-1.5">Bio</label>
                <textarea name="bio" rows="4"
                    class="w-full border rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400 resize-none"
                    placeholder="Tell other collectors about yourself…"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
            </div>

            <!-- Stats summary -->
            <div class="grid grid-cols-3 gap-4 bg-gray-50 rounded-xl p-4">
                <div class="text-center"><p class="text-2xl font-bold text-amber-600"><?= $user['total_collectibles'] ?></p><p class="text-xs text-gray-500">Collectibles</p></div>
                <div class="text-center"><p class="text-2xl font-bold text-amber-600"><?= $user['total_collections'] ?></p><p class="text-xs text-gray-500">Collections</p></div>
                <div class="text-center"><p class="text-2xl font-bold text-amber-600">$<?= number_format($user['total_value'], 0) ?></p><p class="text-xs text-gray-500">Est. Value</p></div>
            </div>

            <div class="flex gap-3">
                <button type="submit" class="px-8 py-2.5 bg-amber-400 text-gray-900 font-bold rounded-lg hover:bg-amber-300 transition">Save Profile</button>
                <a href="/dashboard" class="px-6 py-2.5 border border-gray-300 rounded-lg text-sm font-semibold hover:bg-gray-50 transition">Back</a>
            </div>
        </form>
    </div>
</div>
