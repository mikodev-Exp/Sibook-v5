@extends('layouts.role', ['role' => 'superuser'])

@section('title', 'Manajemen Ujian')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    @if(session('success'))
        <div class="p-4 bg-green-100 border border-green-300 text-green-800 rounded-xl">{{ session('success') }}</div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 border-b border-gray-100 bg-gray-50 flex justify-between items-center">
            <div>
                <h2 class="text-xl font-bold text-gray-800">Manajemen Ujian Kompetensi</h2>
                <p class="text-sm text-gray-500 mt-1">Berikan token ke mahasiswa yang hadir offline, dan input hasil ujiannya.</p>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-gray-500">
                <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                    <tr>
                        <th class="px-6 py-4">Nama Pendaftar</th>
                        <th class="px-6 py-4">Token Ujian</th>
                        <th class="px-6 py-4">Status Ujian</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($permohonan as $row)
                    <tr class="bg-white border-b hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="font-bold text-gray-900">{{ $row->user->name }}</div>
                            <div class="text-xs text-gray-500">{{ $row->user->email }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <span class="px-3 py-1 bg-gray-800 text-yellow-400 font-mono text-lg font-bold rounded tracking-widest">
                                    {{ $row->token_ujian ?? '------' }}
                                </span>
                                <form action="{{ route('superuser.ujian.token', $row->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-xs text-indigo-600 hover:underline" title="Generate Ulang Token">↻</button>
                                </form>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            @php
                                $lulus = ($row->status_ujian_esai === 'lulus' && $row->status_ujian_tulis === 'lulus' && $row->status_interview === 'lulus');
                                $proses = ($row->status_ujian_esai !== 'pending' || $row->status_ujian_tulis !== 'pending' || $row->status_interview !== 'pending');
                            @endphp
                            
                            @if($lulus)
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">Lulus Semua</span>
                            @elseif($proses)
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">Sedang Diproses</span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800">Belum Ujian</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            <a href="{{ route('superuser.ujian.show', $row->id) }}" class="px-4 py-2 bg-orange-100 text-orange-700 font-bold rounded-lg hover:bg-orange-200 transition-colors">
                                Input Nilai
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-gray-500">Belum ada pendaftar.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-100">
            {{ $permohonan->links() }}
        </div>
    </div>
</div>
@endsection