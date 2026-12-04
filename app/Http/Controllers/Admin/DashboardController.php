<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InformasiKantor;
use App\Models\Percakapan;
use App\Models\Pesan;
use App\Models\PertanyaanTakTerjawab;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'totalInformasi' => InformasiKantor::count(),
            'totalPercakapan' => Percakapan::count(),
            'totalDiambilAlih' => Percakapan::where('ai_aktif', false)->count(),
            'totalPesan' => Pesan::count(),
            'totalTakTerjawab' => PertanyaanTakTerjawab::where('sudah_ditangani', false)->count(),
        ]);
    }
}
