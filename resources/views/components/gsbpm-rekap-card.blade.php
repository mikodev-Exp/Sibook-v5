@props([
    'items' => collect(),
    'logbookUrl' => null,
])

<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider theme-text mb-1">Monitoring Logbook</p>
            <h3 class="text-base sm:text-lg font-semibold text-[#0F172A]">Rekap Capaian Fase GSBPM Mahasiswa</h3>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Jumlah jenis GSBPM yang sudah dijalani beserta total kemunculan masing-masing fase per mahasiswa.
            </p>
        </div>

        @if($logbookUrl)
            <a href="{{ $logbookUrl }}" class="text-sm font-semibold theme-text hover:opacity-80 shrink-0">
                Lihat logbook &rarr;
            </a>
        @endif
    </div>

    <div class="overflow-x-auto overflow-y-auto max-h-[360px]">
        <table class="w-full text-left border-collapse text-sm">
            <thead class="sticky top-0 z-10 bg-[#F8FAFC] border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase tracking-wider">
                <tr>
                    <th class="py-3.5 px-5 sm:px-6">Mahasiswa</th>
                    <th class="py-3.5 px-4 whitespace-nowrap">Macam GSBPM</th>
                    <th class="py-3.5 px-5 sm:px-6">Rincian Hitungan GSBPM</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse($items as $row)
                    <tr class="hover:bg-slate-50/80 transition">
                        <td class="py-3.5 px-5 sm:px-6 whitespace-nowrap">
                            <div class="font-semibold text-[#0F172A]">{{ $row['user']->name }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">Tim: {{ $row['tim'] }}</div>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold tabular-nums {{ $row['total_macam'] > 0 ? 'theme-soft' : 'bg-slate-100 text-slate-500' }}">
                                {{ $row['total_macam'] }} / {{ $row['total_opsi'] }} Fase
                            </span>
                        </td>
                        <td class="py-3.5 px-5 sm:px-6">
                            @if(!empty($row['counts']))
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($row['counts'] as $gsbpm => $count)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F8FAFC] border border-slate-200 text-xs">
                                            <span class="font-medium text-slate-700">{{ $gsbpm }}</span>
                                            <strong class="font-bold theme-text tabular-nums">{{ $count }}</strong>
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-xs text-slate-400">Belum ada catatan GSBPM</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="py-10 text-center text-sm text-slate-500">
                            Belum ada mahasiswa magang terdaftar.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
