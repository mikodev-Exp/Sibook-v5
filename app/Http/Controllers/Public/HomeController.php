<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PersyaratanMagangService;
use Illuminate\Support\Facades\File;

class HomeController extends Controller
{
    public function index(PersyaratanMagangService $service)
    {
        $requirementData = $service->getLandingData();

        $fotoDir = public_path('Foto_Magang');
        $fotoMagang = [];

        if (File::isDirectory($fotoDir)) {
            $files = collect(File::files($fotoDir))
                ->filter(fn ($file) => in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp'], true))
                ->sortBy(fn ($file) => $file->getFilename(), SORT_NATURAL | SORT_FLAG_CASE)
                ->values();

            foreach ($files as $file) {
                $fotoMagang[] = asset('Foto_Magang/' . rawurlencode($file->getFilename()));
            }
        }

        if (empty($fotoMagang)) {
            $fotoMagang[] = asset('images/hero-image.jpeg');
        }

        return view('public.home', compact('requirementData', 'fotoMagang'));
    }
}
