<x-guest-layout>
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <div class="mb-6">
            <span class="inline-block py-1 px-3 rounded-full theme-soft text-xs font-semibold mb-3">
                Portal Pendaftar
            </span>
            <h1 class="text-2xl font-bold text-[#0F172A] tracking-tight mb-1.5">Cek Status Magang</h1>
            <p class="text-sm text-slate-500 leading-relaxed">
                Masuk dengan email dan password yang Anda gunakan saat mendaftar magang.
            </p>
        </div>

        <x-auth-session-status class="mb-4" :status="session('status')" />

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="login_source" value="pendaftar">

            <div>
                <label for="email" class="block text-sm font-medium text-[#0F172A] mb-1.5">Email Terdaftar</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm text-[#0F172A] placeholder-slate-400"
                       placeholder="nama@email.com">
                <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-slate-700" />
            </div>

            <div>
                <div class="flex justify-between items-center mb-1.5">
                    <label for="password" class="block text-sm font-medium text-[#0F172A]">Password</label>
                    @if (Route::has('password.request'))
                        <a class="text-xs font-semibold theme-text hover:opacity-80 transition" href="{{ route('password.request') }}">
                            Lupa Password?
                        </a>
                    @endif
                </div>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-sm text-[#0F172A] placeholder-slate-400"
                       placeholder="••••••••">
                <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-slate-700" />
            </div>

            <div class="flex items-center justify-between pt-1">
                <label for="remember_me" class="inline-flex items-center cursor-pointer">
                    <input id="remember_me" type="checkbox" class="rounded border-slate-300 theme-text" name="remember">
                    <span class="ml-2 text-sm text-slate-600">Ingat saya</span>
                </label>
            </div>

            <button type="submit" class="w-full py-3 px-4 rounded-xl text-sm font-semibold theme-btn-primary">
                Lihat Status Pendaftaran
            </button>

            <p class="text-center text-sm text-slate-600 pt-2">
                Belum mendaftar magang?
                <a href="{{ route('pendaftar.register') }}" class="font-semibold theme-text hover:opacity-80 transition">Ajukan Sekarang</a>
            </p>
        </form>
    </div>
</x-guest-layout>
