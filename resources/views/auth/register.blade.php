<x-guest-layout>
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-sm">
        {{-- Header Form --}}
        <div class="mb-6 pb-4 border-b border-slate-100">
            <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Pendaftaran Akun</p>
            <h1 class="text-2xl font-bold text-[#0F172A] tracking-tight">Buat Akun Baru</h1>
            <p class="text-sm text-slate-600 mt-1">Daftarkan akun untuk mengajukan magang di BPS Kota Surabaya.</p>
        </div>

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="block text-sm font-medium text-[#0F172A] mb-1.5">Nama Lengkap</label>
                <input id="name"
                       type="text"
                       name="name"
                       value="{{ old('name') }}"
                       required
                       autofocus
                       autocomplete="name"
                       placeholder="Masukkan nama lengkap"
                       class="block w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-[#0F172A] transition" />
                <x-input-error :messages="$errors->get('name')" class="mt-1.5 text-xs text-slate-700" />
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-[#0F172A] mb-1.5">Alamat Email</label>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autocomplete="username"
                       placeholder="nama@email.com"
                       class="block w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-[#0F172A] transition" />
                <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs text-slate-700" />
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-[#0F172A] mb-1.5">Kata Sandi</label>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="new-password"
                       placeholder="Minimal 8 karakter"
                       class="block w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-[#0F172A] transition" />
                <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs text-slate-700" />
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-[#0F172A] mb-1.5">Ulangi Kata Sandi</label>
                <input id="password_confirmation"
                       type="password"
                       name="password_confirmation"
                       required
                       autocomplete="new-password"
                       placeholder="Ketik ulang kata sandi"
                       class="block w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm text-[#0F172A] transition" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5 text-xs text-slate-700" />
            </div>

            <div class="pt-2">
                <button type="submit"
                        class="w-full py-3 px-4 rounded-xl theme-btn-primary font-semibold text-sm">
                    Daftar Sekarang
                </button>
            </div>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 text-center">
            <p class="text-sm text-slate-600">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-semibold theme-text hover:underline">
                    Masuk di sini
                </a>
            </p>
        </div>
    </div>
</x-guest-layout>
