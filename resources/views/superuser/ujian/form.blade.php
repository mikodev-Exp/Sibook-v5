@extends('layouts.role', ['role' => 'superuser'])

@section('title', 'Input Nilai Ujian')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center gap-4 mb-2">
        <a href="{{ route('superuser.ujian.index') }}" class="p-2 bg-white rounded-lg shadow-sm border border-gray-200 hover:bg-gray-50">
            <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Input Nilai Ujian</h2>
            <p class="text-sm text-gray-500">Pendaftar: <span class="font-bold text-gray-800">{{ $permohonan->user->name }}</span></p>
        </div>
    </div>

    <form action="{{ route('superuser.ujian.update', $permohonan->id) }}" method="POST" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-8">
        @csrf
        @method('PUT')

        <!-- Ujian Esai -->
        <div class="space-y-3">
            <h3 class="font-bold text-gray-800 border-b pb-2">1. Ujian Esai</h3>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nilai (0-100)</label>
                    <input type="number" name="nilai_esai" value="{{ old('nilai_esai', $permohonan->nilai_esai) }}" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500" placeholder="Contoh: 85">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status Kelulusan</label>
                    <select name="status_ujian_esai" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="pending" {{ $permohonan->status_ujian_esai == 'pending' ? 'selected' : '' }}>Pending (Belum Dinilai)</option>
                        <option value="lulus" {{ $permohonan->status_ujian_esai == 'lulus' ? 'selected' : '' }}>Lulus</option>
                        <option value="gagal" {{ $permohonan->status_ujian_esai == 'gagal' ? 'selected' : '' }}>Gagal</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Ujian Tulis -->
        <div class="space-y-3">
            <h3 class="font-bold text-gray-800 border-b pb-2">2. Ujian Tulis</h3>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nilai (0-100)</label>
                    <input type="number" name="nilai_tulis" value="{{ old('nilai_tulis', $permohonan->nilai_tulis) }}" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500" placeholder="Contoh: 90">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status Kelulusan</label>
                    <select name="status_ujian_tulis" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="pending" {{ $permohonan->status_ujian_tulis == 'pending' ? 'selected' : '' }}>Pending (Belum Dinilai)</option>
                        <option value="lulus" {{ $permohonan->status_ujian_tulis == 'lulus' ? 'selected' : '' }}>Lulus</option>
                        <option value="gagal" {{ $permohonan->status_ujian_tulis == 'gagal' ? 'selected' : '' }}>Gagal</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Wawancara -->
        <div class="space-y-3">
            <h3 class="font-bold text-gray-800 border-b pb-2">3. Wawancara Kurasi</h3>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nilai (0-100)</label>
                    <input type="number" name="nilai_interview" value="{{ old('nilai_interview', $permohonan->nilai_interview) }}" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500" placeholder="Contoh: 80">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status Kelulusan</label>
                    <select name="status_interview" class="w-full border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="pending" {{ $permohonan->status_interview == 'pending' ? 'selected' : '' }}>Pending (Belum Dinilai)</option>
                        <option value="lulus" {{ $permohonan->status_interview == 'lulus' ? 'selected' : '' }}>Lulus</option>
                        <option value="gagal" {{ $permohonan->status_interview == 'gagal' ? 'selected' : '' }}>Gagal</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-4 border-t">
            <button type="submit" class="px-6 py-3 bg-orange-500 hover:bg-orange-600 text-white font-bold rounded-xl transition-colors shadow-md">
                Simpan Hasil Ujian
            </button>
        </div>
    </form>
</div>
@endsection