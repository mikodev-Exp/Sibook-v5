<?php

namespace App\Http\Controllers\Pendaftar;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $permohonan = $user->permohonanMagang;
        
        return view('pendaftar.dashboard', compact('user', 'permohonan'));
    }
}