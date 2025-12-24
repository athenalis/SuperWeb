<?php

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Route;
use App\Exports\KoordinatorTemplate;
use App\Exports\RelawanTemplate;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RelawanController;
use App\Http\Controllers\Api\WilayahController;
use App\Http\Controllers\Api\KunjunganController;
use App\Http\Controllers\Api\CoordinatorController;
use App\Http\Controllers\Api\RelawanHistoryController;
use App\Http\Controllers\Api\PetaSuaraController;
use App\Http\Controllers\Api\OrmasController;
use App\Http\Controllers\Api\SuaraController;
use App\Http\Controllers\Api\PetaPartaiController;
use App\Http\Controllers\Api\DptController;
use App\Http\Controllers\Api\AnalisisPaslonController;
use App\Http\Controllers\Api\Analisis;
use App\Http\Controllers\Api\HistoryController;
use App\Http\Controllers\Api\TicketVoteController;


Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::middleware('auth:sanctum')->get('/me', function (Request $request) {
    return $request->user();
});

Route::get('/analysis/straight-ticket/jakarta-utara', [StraightTicketController::class, 'jakartaUtara']);

Route::get('/straight/jakarta-utara', [TicketVoteController::class, 'jakartaUtaraPerKecamatan']);


Route::prefix('peta/partai')->group(function () {
    Route::get('/kecamatan', [PetaPartaiController::class, 'perKecamatan']);
});

Route::prefix('analisis')->group(function () {
    Route::get(
        '/straight-ticket/district',
        [Analisis::class, 'straightTicketByDistrict']
    );
});
Route::get('/peta/paslon', [PetaSuaraController::class, 'perKelurahan']);
Route::get('/peta/dpt-villages', [DptController::class, 'dptVillage']);
Route::get('/peta/dpt-district', [DptController::class, 'dptDistrict']);
Route::middleware(['auth:sanctum', 'role:koordinator'])->get('/me/wilayah', [AuthController::class, 'wilayah']);

Route::prefix('wilayah')->group(function () {
    Route::get('/', [WilayahController::class, 'index']);
    Route::get('cities/{province}', [WilayahController::class, 'cities']);
    Route::get('districts/{city}', [WilayahController::class, 'districts']);
    Route::get('villages/{district}', [WilayahController::class, 'villages']);
    Route::get('pekerjaan', [WilayahController::class, 'pekerjaan']);
});
Route::post('/kunjungan/ocr-ktp', [KunjunganController::class, 'ocrKtp']);

// Route OCR tanpa auth (karena dipanggil sebelum submit)

Route::middleware(['auth:sanctum', 'role:admin|koordinator|relawan'])->prefix('kunjungan')->group(function () {
    // CRUD Kunjungan
    Route::post('/', [KunjunganController::class, 'store']);
    Route::get('/', [KunjunganController::class, 'index']);
    Route::get('/{id}', [KunjunganController::class, 'show']);
    Route::put('/{id}', [KunjunganController::class, 'update']);
    Route::delete('/{id}', [KunjunganController::class, 'destroy']);

    // Anggota Keluarga
    Route::post('/{kunjungan_id}/anggota', [KunjunganController::class, 'tambahAnggota']);
    Route::put('/anggota/{anggota_id}', [KunjunganController::class, 'updateAnggota']);
    Route::delete('/anggota/{anggota_id}', [KunjunganController::class, 'hapusAnggota']);

    // Selesaikan kunjungan
    Route::post('/{kunjungan_id}/selesai', [KunjunganController::class, 'selesaikanKunjungan']);
});

Route::prefix('suara')->group(function () {
    Route::get('/paslon', [SuaraController::class, 'paslonCard']);
    Route::get('/diagram-paslon', [SuaraController::class, 'diagramPaslon']);
    Route::get('/diagram-partai', [SuaraController::class, 'diagramPartai']);
});

Route::get('/koordinator/template', function () {
    return Excel::download(
        new KoordinatorTemplate,
        'template_koordinator.xlsx'
    );
});

Route::get('/relawan/template', function () {
    return Excel::download(
        new RelawanTemplate,
        'template_relawan.xlsx'
    );
});
Route::get('/ormas', [OrmasController::class, 'index']);

Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::prefix('koordinator')->name('koordinator.')->group(function () {
        Route::get('/export', [CoordinatorController::class, 'exportAll']);
        Route::get('/', [CoordinatorController::class, 'index']);
        Route::get('/{id}', [CoordinatorController::class, 'show']);
        Route::post('/', [CoordinatorController::class, 'store']);
        Route::put('/{id}', [CoordinatorController::class, 'update']);
        Route::delete('/{id}', [CoordinatorController::class, 'destroy']);
        Route::get('/{id}/history', [CoordinatorController::class, 'history']);
        Route::post('/import', [CoordinatorController::class, 'import']);
    });
});



Route::middleware(['auth:sanctum', 'role:koordinator'])->group(function () {
    Route::prefix('relawan')->group(function () {
        Route::post('/import', [RelawanController::class, 'import']);
        // Route::get('/export/{id}', [RelawanController::class, 'exportDetail']);
        Route::get('/history/{id}', [RelawanHistoryController::class, 'index']);
        Route::post('/', [RelawanController::class, 'store']);
        Route::put('/{id}', [RelawanController::class, 'update']);
        Route::delete('/{id}', [RelawanController::class, 'destroy']);
    });
});


Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('relawan')->group(function () {
        Route::get('/export', [RelawanController::class, 'exportAll']);
        Route::get('/', [RelawanController::class, 'index']);
        Route::get('/{id}', [RelawanController::class, 'show']);
    });
});

Route::get('/activity-logs', [HistoryController::class, 'index']);

// Route::middleware(['auth:sanctum', 'role:koordinator'])->group(function () {
//     Route::prefix('relawan')->group(function () {
//         Route::get('/ormas', [OrmasController::class, 'index']);
//         Route::post('/import', [RelawanController::class, 'import']);
//         Route::get('/export', [RelawanController::class, 'exportAll']);
//         Route::get('/export/{id}', [RelawanController::class, 'exportDetail']);
//         Route::get('/', [RelawanController::class, 'index']);
//         Route::get('/{id}', [RelawanController::class, 'show']);
//         Route::get('/history/{id}', [RelawanHistoryController::class, 'index']);
//         Route::post('/', [RelawanController::class, 'store']);
//         Route::put('/{id}', [RelawanController::class, 'update']);
//         Route::delete('/{id}', [RelawanController::class, 'destroy']);
//     });
// });

// Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
//     Route::prefix('admin/relawan')->group(function () {
//         Route::get('/', [RelawanController::class, 'adminIndex']);
//         Route::get('/{id}', [RelawanController::class, 'adminShow']);
//     });
// });


// Route::middleware('role:relawan')->group(function () {
//     Route::prefix('kunjungan')->name('kunjungan.')->group(function () {
//         Route::get('/anggota', [KunjunganController::class, 'create'])->name('create');
//         Route::post('/anggota', [KunjunganController::class, 'store'])->name('store');
//         Route::get('/check-nik/{nik}', [KunjunganController::class, 'checkNik'])->name('check-nik');
//         Route::post('/{id}/anggota/store', [KunjunganController::class, 'tambahAnggota'])->name('anggota.store');
//         Route::delete('/anggota/{id}/delete', [KunjunganController::class, 'hapusAnggota'])->name('anggota.delete');
//     });
// });