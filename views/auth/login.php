<div class="min-h-[70vh] flex items-center justify-center">
    <div class="w-full max-w-md">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-8">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-14 h-14 bg-amber-100 dark:bg-amber-500/15 rounded-full mb-4">
                    <i class="fa-solid fa-box-open text-2xl text-amber-600 dark:text-amber-400"></i>
                </div>
                <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">Welcome back</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Sign in to your CollectHub account</p>
            </div>

            <form action="/auth/login" method="POST" class="space-y-5">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Email address
                    </label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                            <i class="fa-solid fa-envelope text-sm"></i>
                        </span>
                        <input type="email" name="email" required autocomplete="email"
                            class="w-full pl-9 pr-3 py-2.5 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent"
                            placeholder="you@example.com">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-sm font-semibold text-gray-700 dark:text-gray-300">Password</label>
                    </div>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
                            <i class="fa-solid fa-lock text-sm"></i>
                        </span>
                        <input type="password" name="password" required autocomplete="current-password"
                            class="w-full pl-9 pr-3 py-2.5 border border-gray-300 dark:border-gray-600 dark:bg-gray-700 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-amber-400 focus:border-transparent"
                            placeholder="••••••••">
                    </div>
                </div>

                <button type="submit"
                    class="w-full py-2.5 bg-amber-400 text-gray-900 font-bold rounded-lg hover:bg-amber-300 active:bg-amber-500 transition text-sm">
                    Sign In
                </button>
            </form>

            <p class="text-center text-sm text-gray-500 dark:text-gray-400 mt-6">
                Don't have an account?
                <a href="/auth/register" class="font-semibold text-amber-600 dark:text-amber-400 hover:text-amber-700">Create one free</a>
            </p>
        </div>
    </div>
</div>
