<?php

use App\Http\Controllers\CertifikatController;
use App\Http\Controllers\KwitansiController;
use App\Http\Controllers\WorkshopController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Invoice\Transaction;
use App\Http\Controllers\PaymentCallbackController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Auth::routes();

Auth::routes(['verify' => true]);
//Language Translation
// Route::get('index/{locale}', [App\Http\Controllers\HomeController::class, 'lang']);

// Route::get('/', [App\Http\Controllers\HomeController::class, 'root'])->name('root');

//workshop
Route::resource('workshops', App\Http\Controllers\WorkshopController::class);

//sub-user
Route::resource('sub-users', App\Http\Controllers\SubUserController::class);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/', [App\Http\Controllers\ProfileController::class, 'index'])->name('root');
    Route::get('/dashboard', fn() => view('index'))->name('dashboard');
    //Update User Details
    Route::post('/update-profile/{id}', [App\Http\Controllers\HomeController::class, 'updateProfile'])->name('updateProfile');
    Route::post('/update-password/{id}', [App\Http\Controllers\HomeController::class, 'updatePassword'])->name('updatePassword');

    //profile
    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'index'])->name('profile');
    Route::post('/update-fasyankes/{id}', [App\Http\Controllers\ProfileController::class, 'updateFasyankes'])->name('updateFasyankes');
    Route::post('/update-paklaring/{id}', [App\Http\Controllers\ProfileController::class, 'updatePaklaring'])->name('updatePaklaring');

    //members
    Route::resource('members', App\Http\Controllers\MemberController::class);

    Route::get('permissions', [App\Http\Controllers\PermissionController::class, 'index'])->name('permissions.index');

    Route::get('roles', function () {
        return view('admin.roles.index');
    })->name('roles.index');

    Route::get('/list-workshop', fn() => view('admin.workshop.index'))->name('workshop.index');

    Route::get('/workshop/create', fn() => view('workshops.create'))->name('workshop.create');
    Route::post('/workshop/store', [App\Http\Controllers\WorkshopController::class, 'store'])->name('workshop.store');
    Route::get('/workshop/{id}', [App\Http\Controllers\WorkshopController::class, 'show'])->name('workshop.show');
    Route::get('/workshop/{workshop}/edit', [App\Http\Controllers\WorkshopController::class, 'edit'])->name('workshop.edit');
    Route::put('/workshop/{workshop}', [App\Http\Controllers\WorkshopController::class, 'update'])->name('workshop.update');
    Route::get('/paklaring', fn() => view('paklaring.index'))->name('paklaring.index');
    Route::get('/mou', fn() => view('mou.index'))->name('mou.index');
    Route::get('/inhouse-training', fn() => view('inhouse-training.index', ['mode' => 'admin']))->name('inhouse-training.index');
    Route::get('/inhouse-training/permintaan', fn() => view('inhouse-training.index', ['mode' => 'request']))->name('inhouse-training.request');
    // Route::resource('pendaftaran', App\Http\Controllers\PendaftaranController::class);

    Route::get('/transaksi/{id}', [App\Http\Controllers\PendaftaranController::class, 'show'])->name('workshop.peserta');
    Route::get('/workshop/{id}/hadir', [App\Http\Controllers\PendaftaranController::class, 'daftarHadir'])->name('workshop.daftar.hadir');
    Route::get('/workshop/{id}/kwitansi', [KwitansiController::class, 'workshop'])->name('workshop.kwitansi');
    Route::post('/workshop/{id}/kwitansi/download-pdf/start', [KwitansiController::class, 'startBulkDownloadProgress'])->name('workshop.kwitansi.download-pdf.start');
    Route::post('/workshop/{id}/kwitansi/download-pdf/process', [KwitansiController::class, 'processBulkDownloadProgress'])->name('workshop.kwitansi.download-pdf.process');
    Route::get('/workshop/{id}/kwitansi/download-pdf/{token}', [KwitansiController::class, 'downloadPreparedWorkshop'])->name('workshop.kwitansi.download-ready');
    Route::get('/workshop/{id}/kwitansi/download-pdf', [KwitansiController::class, 'downloadWorkshop'])->name('workshop.kwitansi.download-pdf');
    Route::get('/paklaring-cek', [App\Http\Controllers\Api\PaklaringController::class, 'cekPic'])->name('paklaring.cek-pic');
    Route::get('/workshop/sertifikat/{id}', function ($id) {
        return view('workshops.sertifikat', compact('id'));
    })->name('workshop.sertifikat');
    Route::get('/dashboard', fn() => view('dashboard'))->name('dashboard');

    Route::get('/workshop/{id}/setting', [App\Http\Controllers\WorkshopController::class, 'openSetting'])->name('workshop.setting');
    Route::post('/workshop/{id}/setting', [App\Http\Controllers\WorkshopController::class, 'simpanSetting'])->name('workshop.setting.simpan');
    Route::post('/workshop/{id}/setting/hapus-template/{type}', [App\Http\Controllers\WorkshopController::class, 'hapusTemplate'])->name('workshop.setting.hapus-template');
    Route::get('/workshop/{id}/setting/preview', [App\Http\Controllers\WorkshopController::class, 'previewSertifikat'])->name('workshop.setting.preview');
    Route::post('/workshop/{id}/generate-sertifikat', [App\Http\Controllers\WorkshopController::class, 'generateSertifikat'])->name('workshop.generate.sertifikat');
    Route::post('/workshop/{id}/regenerate-sertifikat', [App\Http\Controllers\WorkshopController::class, 'regenerateSertifikat'])->name('workshop.regenerate.sertifikat');
    Route::post('/workshop/{id}/sertifikat-bulk-progress/start', [App\Http\Controllers\WorkshopController::class, 'startBulkSertifikatProgress'])->name('workshop.bulk-progress.start');
    Route::post('/workshop/{id}/sertifikat-bulk-progress/process', [App\Http\Controllers\WorkshopController::class, 'processBulkSertifikatProgress'])->name('workshop.bulk-progress.process');
    Route::post('/workshop/{id}/sertifikat-bulk-download/start', [App\Http\Controllers\WorkshopController::class, 'startBulkSertifikatDownloadProgress'])->name('workshop.bulk-download.start');
    Route::post('/workshop/{id}/sertifikat-bulk-download/process', [App\Http\Controllers\WorkshopController::class, 'processBulkSertifikatDownloadProgress'])->name('workshop.bulk-download.process');
    Route::get('/workshop/{id}/sertifikat-bulk-download/{token}', [App\Http\Controllers\WorkshopController::class, 'downloadPreparedBulkSertifikatPdf'])->name('workshop.download-bulk-pdf.ready');
    Route::get('/workshop/{id}/sertifikat-bulk-pdf', [App\Http\Controllers\WorkshopController::class, 'downloadSertifikatBulkPdf'])->name('workshop.download-bulk-pdf');

    // Materials
    Route::post('/workshop/{id}/material', [App\Http\Controllers\WorkshopController::class, 'storeMaterial'])->name('workshop.material.store');
    Route::delete('/workshop/material/{id}', [App\Http\Controllers\WorkshopController::class, 'destroyMaterial'])->name('workshop.material.destroy');

    // QR Check-in Routes (Petugas)
    Route::post('/workshop/{id}/checkin/generate-token/{peserta}', [App\Http\Controllers\CheckinController::class, 'generateToken'])
        ->name('workshop.checkin.generate-token');
    Route::post('/workshop/{id}/checkin/generate-all-tokens', [App\Http\Controllers\CheckinController::class, 'generateAllTokens'])
        ->name('workshop.checkin.generate-all-tokens');
    Route::get('/workshop/{id}/scanner', [App\Http\Controllers\CheckinController::class, 'scanner'])
        ->name('workshop.scanner');
    Route::post('/workshop/{id}/checkin/scan', [App\Http\Controllers\CheckinController::class, 'processScan'])
        ->name('workshop.checkin.scan');
    Route::get('/checkin/my-qr/{peserta}/{workshop}', [App\Http\Controllers\CheckinController::class, 'showMyQr'])
        ->name('checkin.my-qr');

    // VPS Routes
    Route::get('/vps', fn() => view('vps.index'))->name('vps.index');
    Route::get('/admin/vps', fn() => view('admin.vps.index'))->name('admin.vps.index');
    Route::get('/vps/invoice/{order_id}/download', function ($order_id) {
        $vps = \App\Models\VpsRequest::where('order_id', $order_id)->firstOrFail();
        if ($vps->user_id !== auth()->id() && !auth()->user()->can('view member')) {
            abort(403);
        }
        $path = storage_path('app/public/invoices/' . $order_id . '.pdf');
        if (!file_exists($path)) {
            abort(404, 'File invoice tidak ditemukan.');
        }
        return response()->download($path, 'Invoice-' . $order_id . '.pdf');
    })->name('vps.invoice.download');
});

Route::get('/get-kabupaten/{id}', [App\Http\Controllers\ProfileController::class, 'getKabupaten'])->name('getKabupaten');
Route::get('/workshop', fn() => view('workshops.daftar'))->name('workshop.list');
Route::get('/workshop/detail/{slug}', fn() => view('workshops.detail'))->name('workshop.detail');
Route::get('/workshop/materi/{material}/buka', [WorkshopController::class, 'openMaterial'])->name('workshop.material.open');
Route::get('/workshop/materi/{material}/download', [WorkshopController::class, 'downloadMaterial'])->name('workshop.material.download');
Route::get('/workshop/{workshop}/materi', [WorkshopController::class, 'publicMaterials'])->name('workshop.material.public');
Route::get('/pendaftaran/{id}', [App\Http\Controllers\PendaftaranController::class, 'index'])->name('pendaftaran.index');
Route::post('/pendaftaran', [App\Http\Controllers\PendaftaranController::class, 'store'])->name('pendaftaran.store');
Route::post('/transaksi', [App\Http\Controllers\PendaftaranController::class, 'createSnapToken'])->name('pendaftaran.transaksi');
Route::get('/transaksi-sukses', fn() => view('workshops.transaction-success'))->name('pendaftaran.success');
Route::get('/sertifikat/{id}/validasi', [App\Http\Controllers\WorkshopController::class, 'cekValidasi'])->name('sertifikat.validasi');
Route::get('/inhouse-training/surat/{requestInhouse}/{type}/validasi', function ($requestInhouse, $type) {
    $requestInhouse = \App\Models\InhouseTrainingRequest::with('user.fasyankes')->find($requestInhouse);
    $allowedTypes = ['balasan', 'tugas'];
    $fileField = $type === 'tugas' ? 'file_tugas' : 'file_balasan';
    $isValid = $requestInhouse
        && in_array($type, $allowedTypes)
        && $requestInhouse->stts === 'disetujui'
        && !empty($requestInhouse->{$fileField});
    $folder = $type === 'tugas' ? 'inhouse-training-tugas' : 'inhouse-training-balasan';
    $documentUrl = $isValid ? asset('storage/' . $folder . '/' . $requestInhouse->{$fileField}) : null;
    $documentName = $type === 'tugas' ? 'Surat-Tugas-Inhouse-Training.pdf' : 'Surat-Balasan-Inhouse-Training.pdf';

    return view('inhouse-training.validasi', compact('requestInhouse', 'type', 'isValid', 'documentUrl', 'documentName'));
})->name('inhouse-training.surat.validasi');

// Route::get('/email/verify', function () {
//     return view('auth.verify');
// })->middleware('auth')->name('verification.notice');

// Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
//     $request->fulfill();

//     return redirect('/profile');
// })->middleware(['auth', 'signed'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();

    return back()->with('message', 'Verification link sent!');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

// Route::middleware('guest')->group(function () {
//     Route::get('/login', fn () => view('auth.login'))->name('login');
//     Route::get('/register', fn () => view('auth.register'))->name('register');
//     Route::get('/forgot-password', fn () => view('auth.forgot-password'))->name('password.request');
//     Route::get('/reset-password/{token}', fn () => view('auth.reset-password'))->name('password.reset');
//     Route::get('/verify-email', fn () => view('auth.verify'))->name('verification.notice');
//     Route::get('/verify-email/{id}/{hash}', fn () => view('auth.verify-email'))->name('verification.verify');
//     Route::get('/confirm-password', fn () => view('auth.confirm-password'))->name('password.confirm');
// });

Route::post('payments/midtrans-notification', [PaymentCallbackController::class, 'receive']);

// QR pass peserta — URL dapat dibuka tanpa login, token acak menjadi identitas QR.
Route::get('/checkin/pass/{token}', [App\Http\Controllers\CheckinController::class, 'showPass'])
    ->name('checkin.pass');

Route::get('/sertifikat/{id}', [CertifikatController::class, 'formSertifikat']);
Route::post('/sertifikat/{id}', [CertifikatController::class, 'simpanSertifikat'])->name('sertifikat.simpan');
Route::get('/sertifikat/{id}/preview', [CertifikatController::class, 'previewSertifikat'])->name('sertifikat.preview');
Route::get('/sertifikat/{id}/preview-back', [CertifikatController::class, 'previewSertifikatBack'])->name('sertifikat.preview-back');
Route::get('/sertifikat/{id}/download', [CertifikatController::class, 'downloadSertifikat'])->name('sertifikat.download');
Route::get('/kwitansi', [KwitansiController::class, 'index'])->name('kwitansi');
Route::get('/kwitansi/{id}/cetak', [KwitansiController::class, 'cetak'])->name('kwitansi.cetak');
Route::get('/kwitansi/{id}/validasi', [KwitansiController::class, 'validasi'])->name('kwitansi.validasi');
