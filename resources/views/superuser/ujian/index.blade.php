@extends('layouts.role', ['role' => 'superuser'])

@section('title', 'Manajemen Ujian & Token')

@section('content')
<div x-data="{ linkModalOpen: {{ $errors->has('links.*') ? 'true' : 'false' }} }"
     @keydown.escape.window="linkModalOpen = false"
     class="max-w-6xl mx-auto space-y-6">

    @if(session('success'))
        <div class="p-4 bg-[#ECFDF5] border border-[#059669]/20 text-[#059669] rounded-2xl text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Seleksi Peserta</p>
                <h1 class="text-xl sm:text-2xl font-bold text-[#0F172A] tracking-tight">Manajemen Ujian &amp; Token</h1>
                <p class="text-sm text-slate-500 mt-1">Berikan token 6 digit kepada pendaftar, atur 4 link acak Tes Kemampuan Dasar, lalu input hasil seleksi.</p>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <span class="px-3 py-1.5 rounded-full theme-soft text-xs font-semibold">
                    {{ $activeLinkCount }}/4 Link Aktif
                </span>
                <button type="button"
                        @click="linkModalOpen = true"
                        class="inline-flex items-center px-4 py-2.5 theme-btn-primary text-xs sm:text-sm font-semibold rounded-xl">
                    Atur Link Ujian
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-slate-600 border-collapse">
                <thead class="text-xs font-semibold text-slate-600 uppercase tracking-wider bg-[#F8FAFC] border-b border-slate-200">
                    <tr>
                        <th class="px-6 py-3.5">Nama Pendaftar</th>
                        <th class="px-6 py-3.5">Token Ujian</th>
                        <th class="px-6 py-3.5">Link TKD Otomatis</th>
                        <th class="px-6 py-3.5">Status Seleksi</th>
                        <th class="px-6 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($permohonan as $row)
                    <tr class="bg-white hover:bg-slate-50/80 transition-colors">
                        <td class="px-6 py-4">
                            <div class="font-semibold text-[#0F172A]">{{ $row->user->name ?? '-' }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">{{ $row->user->email ?? '-' }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2.5">
                                <span class="px-3 py-1.5 theme-soft border theme-border-soft font-mono text-base font-bold rounded-xl tracking-widest tabular-nums">
                                    {{ $row->token_ujian ?? '------' }}
                                </span>
                                <form action="{{ route('superuser.ujian.token', $row->id) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="px-2.5 py-1.5 text-xs font-semibold text-slate-600 bg-white border border-slate-200 rounded-lg theme-hover-soft transition"
                                            title="Buat ulang token 6 digit">
                                        Perbarui
                                    </button>
                                </form>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            @if($row->link_ujian)
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-full theme-soft text-xs font-semibold shrink-0">
                                        Paket {{ $row->link_ujian_slot ?? '-' }}
                                    </span>
                                    <a href="{{ $row->link_ujian }}" target="_blank" rel="noopener noreferrer"
                                       class="text-xs font-medium text-slate-600 theme-hover-text truncate max-w-[180px] underline">
                                        {{ $row->link_ujian }}
                                    </a>
                                </div>
                            @else
                                <span class="text-xs text-slate-400">Belum ada link aktif</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @php
                                $tkdStatus = $row->status_ujian_tulis ?? 'pending';
                                $wawancaraStatus = $row->status_interview ?? 'pending';
                                $lulus = ($tkdStatus === 'lulus' && $wawancaraStatus === 'lulus');
                                $gagal = ($tkdStatus === 'gagal' || $wawancaraStatus === 'gagal');
                                $proses = ($tkdStatus !== 'pending' || $wawancaraStatus !== 'pending');
                            @endphp

                            @if($lulus)
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#059669]">Lulus Semua</span>
                            @elseif($gagal)
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-200 text-[#0F172A]">Tidak Lulus</span>
                            @elseif($proses)
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold theme-soft">Sedang Diproses</span>
                            @else
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600">Belum Ujian</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            <a href="{{ route('superuser.ujian.show', $row->id) }}"
                               class="inline-flex items-center px-4 py-2 theme-btn-primary text-xs font-semibold rounded-xl">
                                Input Nilai
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada pendaftar.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($permohonan->hasPages())
            <div class="p-4 border-t border-slate-100 bg-[#F8FAFC]">
                {{ $permohonan->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Pop-up Pengaturan 4 Link Ujian --}}
    <div x-show="linkModalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
        <div @click.outside="linkModalOpen = false"
             class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg overflow-hidden">

            <div class="px-6 py-4 bg-[#F8FAFC] border-b border-slate-200 flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider theme-text">Tes Kemampuan Dasar</p>
                    <h2 class="text-base sm:text-lg font-bold text-[#0F172A]">Atur 4 Link Soal Ujian</h2>
                </div>
                <button type="button"
                        @click="linkModalOpen = false"
                        class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-500 hover:text-[#0F172A] flex items-center justify-center text-lg leading-none">
                    &times;
                </button>
            </div>

            <form action="{{ route('superuser.ujian.links.update') }}" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PUT')

                <div class="p-3.5 rounded-xl theme-soft border theme-border-soft text-xs leading-relaxed">
                    Isi hingga 4 tautan soal ujian (Google Form / portal soal). Pendaftar baru otomatis menerima 1 link secara acak, dan ketika link diperbarui di sini, link pendaftar langsung mengikuti pembaruan terbaru.
                </div>

                @for($slot = 1; $slot <= 4; $slot++)
                    <div>
                        <label for="link_slot_{{ $slot }}" class="block text-sm font-medium text-[#0F172A] mb-1">
                            Link Ujian {{ $slot }}
                        </label>
                        <input id="link_slot_{{ $slot }}"
                               type="url"
                               name="links[{{ $slot }}]"
                               value="{{ old('links.' . $slot, $examLinks[$slot] ?? '') }}"
                               placeholder="https://docs.google.com/forms/..."
                               class="w-full bg-white border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400">
                        @error('links.' . $slot)
                            <p class="text-xs text-slate-700 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @endfor

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button"
                            @click="linkModalOpen = false"
                            class="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs sm:text-sm font-semibold transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl theme-btn-primary text-xs sm:text-sm font-semibold">
                        Simpan Link Ujian
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
