
<?php

use App\Http\Controllers\Admin\DataMaster\BulanController;
use App\Http\Controllers\Admin\DataMaster\JamKerjaController;
use App\Http\Controllers\Admin\DataMaster\KaryawanController;
use App\Http\Controllers\Admin\DataMaster\KategoriController;
use App\Http\Controllers\Admin\Fasilitas\FasilitasController;
use App\Http\Controllers\Admin\Inventaris\AsetController;
use App\Http\Controllers\Admin\Kegiatan\KegiatanLembagaController;
use App\Http\Controllers\Admin\Master\DataBarangController;
use App\Http\Controllers\Admin\Master\GedungController;
use App\Http\Controllers\Admin\Master\KategoriController as MasterKategoriController;
use App\Http\Controllers\Admin\Master\RuanganController;
use App\Http\Controllers\Admin\Presensi\PresensiController;
use App\Http\Controllers\Admin\RapotKinerja\RapotKinerjaController;
use App\Http\Controllers\Admin\SuratKeputusan\SuratKeputusanController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SSOController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/sso/login', [SSOController::class, 'getLogin'])->name('sso.login');
Route::get('/callback', [SSOController::class, 'getCallback'])->name('sso.callback');
Route::get('/sso/authuser', [SSOController::class, 'connectUser'])->name('sso.authuser');

Auth::routes();

Route::middleware(['auth', 'sso.check', 'nocache'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::resource('/data-master/kategori', KategoriController::class);
    Route::resource('/data-master/jam-kerja', JamKerjaController::class);
    Route::resource('/data-master/bulan', BulanController::class);
    Route::get('/data-master/karyawan/unit/{unit}', [KaryawanController::class, 'byUnit'])->name('karyawan.unit');
    Route::resource('/data-master/karyawan', KaryawanController::class);

    // Modul Presensi Karyawan
    Route::get('/presensi/statistik-tahunan', [PresensiController::class, 'statistikTahunan'])->name('presensi.statistik-tahunan');
    Route::get('/presensi/rekap', [PresensiController::class, 'rekap'])->name('presensi.rekap');
    Route::post('/presensi/bulk', [PresensiController::class, 'storeBulk'])->name('presensi.store-bulk');
    Route::resource('/presensi', PresensiController::class);

    // Modul Kegiatan Lembaga & Presensi QR Code
    Route::get('/kegiatan-scanner', [KegiatanLembagaController::class, 'scannerUser'])->name('kegiatan.scanner');
    Route::get('/kegiatan/presensi-qr/{token}', [KegiatanLembagaController::class, 'presensiDirect'])->name('kegiatan.presensi-direct');
    Route::post('/kegiatan/scan', [KegiatanLembagaController::class, 'scanQr'])->name('kegiatan.scan');
    Route::get('/kegiatan/{kegiatan}/qr', [KegiatanLembagaController::class, 'showQr'])->name('kegiatan.qr');
    Route::post('/kegiatan/{kegiatan}/regenerate-qr', [KegiatanLembagaController::class, 'regenerateQr'])->name('kegiatan.regenerate-qr');
    Route::post('/kegiatan/{kegiatan}/toggle-status', [KegiatanLembagaController::class, 'toggleStatus'])->name('kegiatan.toggle-status');
    Route::post('/kegiatan/{kegiatan}/manual', [KegiatanLembagaController::class, 'storeManual'])->name('kegiatan.store-manual');
    Route::resource('/kegiatan', KegiatanLembagaController::class);

    // Modul Fasilitas Karyawan
    Route::post('/fasilitas/{fasilitas}/toggle-status', [FasilitasController::class, 'toggleStatus'])->name('fasilitas.toggle-status');
    Route::resource('/fasilitas', FasilitasController::class);

    // Modul Surat Keputusan (SK) Karyawan
    Route::get('/surat-keputusan/{surat_keputusan}/download', [SuratKeputusanController::class, 'download'])->name('surat-keputusan.download');
    Route::resource('/surat-keputusan', SuratKeputusanController::class);

    // Modul Rapot Kinerja Karyawan
    Route::get('/rapot-kinerja/{rapot_kinerja}/download', [RapotKinerjaController::class, 'download'])->name('rapot-kinerja.download');
    Route::resource('/rapot-kinerja', RapotKinerjaController::class);

    // Modul Master Sarpras
    Route::prefix('admin/master')
        ->name('admin.master.')
        ->group(function () {
            Route::patch('gedung/{gedung}/toggle-active', [GedungController::class, 'toggleActive'])
                ->name('gedung.toggle-active');
            Route::resource('gedung', GedungController::class)
                ->except(['show']);

            Route::patch('ruangan/{ruangan}/toggle-active', [RuanganController::class, 'toggleActive'])
                ->name('ruangan.toggle-active');
            Route::resource('ruangan', RuanganController::class)
                ->except(['show']);

            Route::resource('kategori', MasterKategoriController::class)
                ->except(['show']);

            Route::resource('data-barang', DataBarangController::class)
                ->except(['show']);
        });

    // Modul Inventaris Aset Tetap
    Route::prefix('admin/inventaris')
        ->name('admin.inventaris.')
        ->group(function () {
            Route::post('aset/bulk-action', [AsetController::class, 'bulkAction'])
                ->name('aset.bulk-action');
            Route::get('aset/print-kir', [AsetController::class, 'printKir'])
                ->name('aset.print-kir');
            Route::get('aset/print-labels', [AsetController::class, 'printLabels'])
                ->name('aset.print-labels');
            Route::resource('aset', AsetController::class);
        });
});
