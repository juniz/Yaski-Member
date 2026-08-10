<?php

namespace App\Services;

use App\Models\CheckinToken;
use App\Models\Peserta;
use App\Models\Sertifikat;
use App\Services\CertificateGeneratorService;
use Illuminate\Support\Facades\Log;

class CheckinService
{
    /**
     * Check-in peserta. Satu pintu masuk untuk semua jalur check-in:
     * scanner QR, tombol admin, self check-in peserta.
     *
     * @return array ['status' => 'success'|'already'|'error', 'message' => string, 'peserta' => Peserta|null, 'sertifikat' => Sertifikat|null]
     */
    public function checkin(int $pesertaId, int $workshopId, ?int $userId = null): array
    {
        $peserta = Peserta::with(['transaction.workshop'])->find($pesertaId);

        if (!$peserta || !$peserta->transaction) {
            return [
                'status' => 'error',
                'message' => 'Data peserta tidak ditemukan.',
                'peserta' => null,
                'sertifikat' => null,
            ];
        }

        // Validasi transaksi dibayar dan workshop cocok
        if ($peserta->transaction->stts !== 'dibayar' || (int) $peserta->transaction->workshop_id !== $workshopId) {
            return [
                'status' => 'error',
                'message' => 'Transaksi belum dibayar atau workshop tidak cocok.',
                'peserta' => $peserta,
                'sertifikat' => null,
            ];
        }

        // Sudah hadir
        if ($peserta->stts === 'hadir') {
            $sertifikat = Sertifikat::where('workshop_id', $workshopId)
                ->where('peserta_id', $pesertaId)
                ->first();

            return [
                'status' => 'already',
                'message' => $peserta->nama . ' sudah check-in.',
                'peserta' => $peserta,
                'sertifikat' => $sertifikat,
            ];
        }

        // Set hadir
        $peserta->stts = 'hadir';
        $peserta->save();

        // Buat/ambil sertifikat
        $sertifikat = $this->getOrCreateSertifikat($pesertaId, $workshopId, $peserta);

        return [
            'status' => 'success',
            'message' => 'Check-in berhasil untuk ' . $peserta->nama . '.',
            'peserta' => $peserta,
            'sertifikat' => $sertifikat,
        ];
    }

    /**
     * Generate atau ambil existing token untuk peserta
     */
    public function getOrCreateToken(int $pesertaId, int $workshopId): CheckinToken
    {
        return CheckinToken::generateFor($pesertaId, $workshopId);
    }

    /**
     * Generate token untuk semua peserta dalam workshop
     *
     * @return int jumlah token yang dibuat
     */
    public function generateAllTokens(int $workshopId): int
    {
        $pesertaIds = Peserta::query()
            ->join('transaction', 'transaction.id', '=', 'peserta.transaction_id')
            ->where('transaction.workshop_id', $workshopId)
            ->where('transaction.stts', 'dibayar')
            ->pluck('peserta.id');

        $count = 0;
        foreach ($pesertaIds as $pesertaId) {
            CheckinToken::generateFor($pesertaId, $workshopId);
            $count++;
        }

        return $count;
    }

    /**
     * Proses scan QR: validasi token, panggil checkin()
     */
    public function processQrScan(string $token, int $workshopId, int $userId): array
    {
        $checkinToken = CheckinToken::where('token', $token)->first();

        if (!$checkinToken) {
            return [
                'status' => 'error',
                'message' => 'Token tidak valid.',
                'peserta' => null,
                'sertifikat' => null,
            ];
        }

        // Validasi token milik workshop yang benar
        if ((int) $checkinToken->workshop_id !== $workshopId) {
            return [
                'status' => 'error',
                'message' => 'Token bukan untuk workshop ini.',
                'peserta' => null,
                'sertifikat' => null,
            ];
        }

        $result = $this->checkin($checkinToken->peserta_id, $workshopId, $userId);

        // Update token metadata
        if ($result['status'] === 'success') {
            $checkinToken->update([
                'used_at' => now(),
                'checked_in_by' => $userId,
            ]);
        }

        return $result;
    }

    /**
     * Buat atau ambil sertifikat existing.
     * Konsolidasi dari DaftarHadirTable::getOrCreateSertifikat() dan RiwayatWorkshop::checkInPeserta()
     */
    private function getOrCreateSertifikat(int $pesertaId, int $workshopId, ?Peserta $peserta = null): ?Sertifikat
    {
        $sertifikat = Sertifikat::where('workshop_id', $workshopId)
            ->where('peserta_id', $pesertaId)
            ->first();

        if ($sertifikat) {
            return $sertifikat;
        }

        $peserta = $peserta ?: Peserta::with('transaction')->findOrFail($pesertaId);
        $noUrut = (int) Sertifikat::where('workshop_id', $workshopId)->max('no_urut') + 1;
        $no = sprintf('%03d', $noUrut);
        $noSertifikat = date('Y') . '/YASKI/' . date('m') . '/' . $no;

        $sertifikat = Sertifikat::create([
            'workshop_id' => $workshopId,
            'peserta_id' => $pesertaId,
            'no_sertifikat' => $noSertifikat,
            'no_urut' => $no,
            'nama' => $peserta->nama,
            'instansi' => optional($peserta->transaction)->nama_rs,
        ]);

        try {
            (new CertificateGeneratorService())->generate($sertifikat->id);
        } catch (\Throwable $e) {
            Log::warning('Gagal generate sertifikat saat check-in: ' . $e->getMessage());
        }

        return $sertifikat;
    }
}
