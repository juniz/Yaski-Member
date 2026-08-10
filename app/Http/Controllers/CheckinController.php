<?php

namespace App\Http\Controllers;

use App\Models\CheckinToken;
use App\Models\Peserta;
use App\Models\Workshop;
use App\Services\CheckinService;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class CheckinController extends Controller
{
    private $checkinService;

    public function __construct(CheckinService $checkinService)
    {
        $this->checkinService = $checkinService;
    }

    /**
     * Halaman QR pass peserta — publik, tidak perlu login.
     * Peserta buka URL ini dan menunjukkan QR ke petugas saat scan.
     */
    public function showPass(string $token)
    {
        $checkinToken = CheckinToken::with(['peserta.transaction.workshop', 'workshop'])
            ->where('token', $token)
            ->firstOrFail();

        $peserta = $checkinToken->peserta;
        $workshop = $checkinToken->workshop;

        // Generate QR — isi hanya token, bukan URL
        $qrSvg = QrCode::format('svg')
            ->size(280)
            ->margin(2)
            ->errorCorrection('H')
            ->generate($token);

        return view('checkin.pass', compact('checkinToken', 'peserta', 'workshop', 'qrSvg'));
    }

    /**
     * Tampilkan QR pass untuk peserta yang login.
     * Peserta login → profil → riwayat workshop → klik "Tampilkan QR".
     */
    public function showMyQr(int $pesertaId, int $workshopId)
    {
        $peserta = Peserta::with(['transaction.workshop'])->findOrFail($pesertaId);

        if (!$peserta->transaction || (int) $peserta->transaction->workshop_id !== $workshopId) {
            abort(404);
        }

        if (!auth()->user()->can('view member')) {
            $fasyankes = auth()->user()->fasyankes;

            if (
                !$fasyankes
                || $peserta->transaction->kd_rs !== ($fasyankes->kode ?? null)
                || $peserta->transaction->stts !== 'dibayar'
            ) {
                abort(403);
            }
        }

        $checkinToken = $this->checkinService->getOrCreateToken($pesertaId, $workshopId);

        $qrSvg = QrCode::format('svg')
            ->size(280)
            ->margin(2)
            ->errorCorrection('H')
            ->generate($checkinToken->token);

        $workshop = $peserta->transaction->workshop;

        return view('checkin.pass', compact('checkinToken', 'peserta', 'workshop', 'qrSvg'));
    }

    /**
     * Admin: generate token untuk satu peserta, return JSON berisi URL pass.
     */
    public function generateToken(int $workshopId, int $pesertaId)
    {
        $this->authorize('view member');

        $checkinToken = $this->checkinService->getOrCreateToken($pesertaId, $workshopId);

        return response()->json([
            'token' => $checkinToken->token,
            'url' => route('checkin.pass', $checkinToken->token),
        ]);
    }

    /**
     * Admin: generate token untuk semua peserta dalam satu workshop.
     */
    public function generateAllTokens(int $workshopId)
    {
        $this->authorize('view member');

        $count = $this->checkinService->generateAllTokens($workshopId);

        return response()->json([
            'message' => "Token berhasil dibuat untuk {$count} peserta.",
            'count' => $count,
        ]);
    }

    /**
     * Halaman scanner QR untuk petugas — wajib login + permission.
     */
    public function scanner(int $workshopId)
    {
        $this->authorize('view member');

        $workshop = Workshop::findOrFail($workshopId);

        return view('checkin.scanner', compact('workshop'));
    }

    /**
     * API endpoint: proses token dari scan QR.
     * Dipanggil via AJAX dari halaman scanner.
     */
    public function processScan(Request $request, int $workshopId)
    {
        $this->authorize('view member');

        $request->validate(['token' => 'required|string']);

        $result = $this->checkinService->processQrScan(
            $request->token,
            $workshopId,
            auth()->id()
        );

        $statusCode = 422;
        if (in_array($result['status'], ['success', 'already'], true)) {
            $statusCode = 200;
        }

        $peserta = $result['peserta'];

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
            'peserta' => $peserta ? [
                'id' => $peserta->id,
                'nama' => $peserta->nama,
                'instansi' => optional($peserta->transaction)->nama_rs ?: 'Pribadi',
                'stts' => $peserta->stts,
            ] : null,
        ], $statusCode);
    }
}
