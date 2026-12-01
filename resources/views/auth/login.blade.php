<x-guest-layout>
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-sm">
        {{-- Header Form --}}
        <div class="mb-6 pb-4 border-b border-slate-100">
            <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Portal Masuk</p>
            <h1 class="text-2xl font-bold text-[#0F172A] tracking-tight">Masuk ke Akun</h1>
            <p class="text-sm text-slate-600 mt-1">Masukkan email dan kata sandi yang sudah terdaftar.</p>
        </div>

        <x-auth-session-status class="mb-5" :status="session('status')" />

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-[#0F172A] mb-1.5">Alamat Email</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       autocomplete="username"
                       placeholder="nama@email.com"
                       class="block w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-[#0F172A] placeholder-slate-400 transition" />
                <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-slate-700" />
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-sm font-medium text-[#0F172A]">Kata Sandi</label>
                    @if (Route::has('password.request'))
                        <a class="text-xs font-medium text-slate-500 theme-hover-text transition" href="{{ route('password.request') }}">
                            Lupa kata sandi?
                        </a>
                    @endif
                </div>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       placeholder="Masukkan kata sandi"
                       class="block w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-[#0F172A] placeholder-slate-400 transition" />
                <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-slate-700" />
            </div>

            <div class="pt-1">
                <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
                    <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-[#0F172A] focus:ring-0" name="remember">
                    <span class="text-sm text-slate-600">Ingat saya di perangkat ini</span>
                </label>
            </div>

            <div class="pt-2">
                <button type="submit"
                        class="w-full py-3 px-4 rounded-xl theme-btn-primary font-semibold text-sm">
                    Masuk
                </button>
            </div>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 text-center">
            <p class="text-sm text-slate-600">
                Belum punya akun magang?
                <a href="{{ route('pendaftar.register') }}" class="font-semibold theme-text hover:underline">
                    Daftar Sekarang
                </a>
            </p>
        </div>
    </div>
</x-guest-layout>
