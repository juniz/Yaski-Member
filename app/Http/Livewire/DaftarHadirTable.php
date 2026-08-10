<?php

namespace App\Http\Livewire;

use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;
use Illuminate\Support\Facades\Date;
use App\Models\Peserta;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Models\Sertifikat;
use Barryvdh\DomPDF\Facade\Pdf as FacadePdf;
use Illuminate\Support\Carbon;
use Spatie\Browsershot\Browsershot;
use PDF;
use App\Services\CertificateGeneratorService;
use App\Services\CheckinService;

class DaftarHadirTable extends DataTableComponent
{
    protected $listeners = [
        'simpanNamaSertifikat' => 'simpanNamaSertifikat',
        'generateAllTokens' => 'generateAllTokens',
    ];
    public string $idWorkshop;
    public string $status = '';
    protected $model = Peserta::class;

    public function mount($idWorkshop)
    {
        $this->idWorkshop = $idWorkshop;
    }

    public function generateAllTokens()
    {
        $count = app(CheckinService::class)->generateAllTokens((int) $this->idWorkshop);

        $this->emit('qrTokensGenerated', [
            'message' => "Token QR berhasil dibuat untuk {$count} peserta.",
        ]);
        $this->emit('alert', ['type' => 'success', 'message' => "Token QR berhasil dibuat untuk {$count} peserta."]);
    }

    public function copyQrLink($pesertaId)
    {
        $token = app(CheckinService::class)->getOrCreateToken((int) $pesertaId, (int) $this->idWorkshop);
        $url = route('checkin.pass', $token->token);

        $this->emit('copyToClipboard', [
            'text' => $url,
            'message' => 'Link QR Pass berhasil disalin!'
        ]);
    }

    public function shareQrToWhatsapp($pesertaId)
    {
        $peserta = Peserta::find($pesertaId);
        $phone = $this->normalizeWhatsappNumber($peserta->telp ?? '');

        if (!$peserta || !$phone) {
            $this->emit('alert', [
                'type' => 'error',
                'message' => 'Nomor WhatsApp peserta tidak ditemukan atau tidak valid.',
            ]);
            return;
        }

        $token = app(CheckinService::class)->getOrCreateToken((int) $peserta->id, (int) $this->idWorkshop);
        $url = route('checkin.pass', $token->token);
        $message = 'Halo ini adalah tiket workshop YASKI 2026 ' . $peserta->nama
            . ', silahkan simpan QR Code ini untuk check-in petugas di lokasi:'
            . "\n\n*" . $url . '*';

        $this->dispatchBrowserEvent('openWa', [
            'url' => 'https://api.whatsapp.com/send?phone=' . $phone . '&text=' . rawurlencode($message),
        ]);
    }

    private function normalizeWhatsappNumber($phone)
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $phone);

        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        }

        if (substr($phone, 0, 2) !== '62' || strlen($phone) < 10 || strlen($phone) > 15) {
            return null;
        }

        return $phone;
    }

    public function configure(): void
    {
        $this->setPrimaryKey('id')
            ->setTrAttributes(function ($model) {
                if ($model->stts == 'hadir') {
                    return ['class' => 'table-success'];
                } else {
                    return [];
                }
            });
        $this->setFiltersStatus(true);
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('Status')
                ->options([
                    '' => 'Semua',
                    'hadir' => 'Hadir',
                    'belum hadir' => 'Belum Hadir',
                    'tidak hadir' => 'Tidak Hadir',
                ])
                ->filter(function (Builder $builder, $value) {
                    $this->status = $value;
                    if ($value === '') {
                        return;
                    } else {
                        $builder->where('peserta.stts', $value);
                    }
                }),
        ];
    }

    public function builder(): Builder
    {
        return Peserta::query()
            ->join('transaction', 'transaction.id', '=', 'peserta.transaction_id')
            // ->leftJoin('daftar_hadir', 'daftar_hadir.peserta_id', '=', 'peserta.id')
            ->where('transaction.workshop_id', $this->idWorkshop)
            ->where('transaction.stts', 'dibayar')
            ->orderBy('transaction.order_id', 'asc')
            ->select('peserta.*', 'transaction.order_id', 'transaction.nama_rs', 'transaction.kd_rs');
    }

    public function hadir($data)
    {
        $result = app(CheckinService::class)->checkin(
            (int) $data['id'],
            (int) $this->idWorkshop,
            auth()->id()
        );

        if ($result['status'] === 'error') {
            $this->emit('alert', ['type' => 'error', 'message' => $result['message']]);
            return;
        }

        $peserta = $result['peserta'];
        $sertifikat = $result['sertifikat'];

        if (!$peserta || !$sertifikat) {
            $this->emit('alert', ['type' => 'error', 'message' => 'Sertifikat peserta tidak ditemukan.']);
            return;
        }

        $workshop = \App\Models\Workshop::findOrFail($this->idWorkshop);
        $pdf = PDF::loadView('prints.labels.peserta', [
            'data' => $data,
            'url' => url('sertifikat/' . $sertifikat->id),
            'workshop' => $workshop->nama,
            'no_urut' => $sertifikat->no_urut,
        ]);

        Storage::makeDirectory('public/labels/' . $this->idWorkshop);
        Storage::put('public/labels/' . $this->idWorkshop . '/' . $peserta->nama . '.pdf', $pdf->output());

        $this->emit('refreshDatatable');
        $this->emit('openLabel', [
            'nama' => $peserta->nama,
            'url' => url('storage/labels/' . $this->idWorkshop . '/' . $peserta->nama . '.pdf'),
        ]);
    }

    public function editNamaSertifikat($pesertaId)
    {
        $peserta = Peserta::findOrFail($pesertaId);
        $sertifikat = $this->getOrCreateSertifikat($pesertaId, $peserta);
        $this->dispatchBrowserEvent('editNamaSertifikatAdmin', [
            'component' => 'daftar-hadir-table',
            'sertifikat_id' => $sertifikat->id,
            'nama' => $sertifikat->nama ?: $peserta->nama ?: '',
        ]);
    }

    public function simpanNamaSertifikat($sertifikatId, $nama)
    {
        $sertifikat = Sertifikat::where('workshop_id', $this->idWorkshop)->findOrFail($sertifikatId);
        $sertifikat->nama = trim((string) $nama);
        $sertifikat->save();

        try {
            $certService = new CertificateGeneratorService();
            $certService->generate($sertifikat->id);
        } catch (\Throwable $e) {
            \Log::warning('Gagal regenerate sertifikat setelah ubah nama: ' . $e->getMessage());
        }

        $this->emit('refreshDatatable');
        $this->emit('alert', ['type' => 'success', 'message' => 'Nama sertifikat berhasil diperbarui']);
    }

    public function penyebut($nilai)
    {
        $nilai = abs($nilai);
        $huruf = array("", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas");
        $temp = "";
        if ($nilai < 12) {
            $temp = " " . $huruf[$nilai];
        } else if ($nilai < 20) {
            $temp = $this->penyebut($nilai - 10) . " belas";
        } else if ($nilai < 100) {
            $temp = $this->penyebut($nilai / 10) . " puluh" . $this->penyebut($nilai % 10);
        } else if ($nilai < 200) {
            $temp = " seratus" . $this->penyebut($nilai - 100);
        } else if ($nilai < 1000) {
            $temp = $this->penyebut($nilai / 100) . " ratus" . $this->penyebut($nilai % 100);
        } else if ($nilai < 2000) {
            $temp = " seribu" . $this->penyebut($nilai - 1000);
        } else if ($nilai < 1000000) {
            $temp = $this->penyebut($nilai / 1000) . " ribu" . $this->penyebut($nilai % 1000);
        } else if ($nilai < 1000000000) {
            $temp = $this->penyebut($nilai / 1000000) . " juta" . $this->penyebut($nilai % 1000000);
        } else if ($nilai < 1000000000000) {
            $temp = $this->penyebut($nilai / 1000000000) . " milyar" . $this->penyebut(fmod($nilai, 1000000000));
        } else if ($nilai < 1000000000000000) {
            $temp = $this->penyebut($nilai / 1000000000000) . " trilyun" . $this->penyebut(fmod($nilai, 1000000000000));
        }
        return $temp;
    }

    public function terbilang($nilai)
    {
        if ($nilai < 0) {
            $hasil = "minus " . trim($this->penyebut($nilai));
        } else {
            $hasil = trim($this->penyebut($nilai));
        }
        return $hasil;
    }

    public function cetakKwitansi($data)
    {
        $workshop = \App\Models\Workshop::find($this->idWorkshop);
        // dd($workshop);
        $data = [
            'id' => $data['id'],
            'no_kwitansi' => 'KWT/' . date('Y') . '/' . str_pad($workshop->id, 3, '0', STR_PAD_LEFT) . '/' . str_pad($data['id'], 5, '0', STR_PAD_LEFT),
            'order_id' => $data['order_id'],
            'nama' => $data['nama'],
            'penerima' => $data['nama_rs'] ?: $data['nama'],
            'terbilang' => $this->terbilang($data['harga']),
            'harga' => $data['harga'],
            'workshop' => $this->plainText($workshop->nama),
            'tgl_mulai' => Carbon::parse($workshop->tgl_mulai)->translatedFormat('d F Y'),
            'tgl_selesai' => Carbon::parse($workshop->tgl_selesai)->translatedFormat('d F Y'),
            'lokasi' => $this->plainText($workshop->lokasi)
        ];
        $imagePath = public_path('assets/images/logo.png');
        $imageType = pathinfo($imagePath, PATHINFO_EXTENSION);
        $imageData = file_get_contents($imagePath);

        $template = view('prints.kwitansi.peserta', [
            'logo' => 'data:image/' . $imageType . ';base64,' . base64_encode($imageData),
            'qr' => QrCode::format('svg')
                ->size(180)
                ->margin(2)
                ->errorCorrection('H')
                ->generate(route('kwitansi.validasi', $data['id'])),
            'data' => $data,
        ])->render();
        // FacadePdf::loadHTML($template)
        //     ->setPaper('A4', 'landscape')
        //     ->save(storage_path('app/public/kwitansi.pdf'));
        // Browsershot::html($template)
        //     ->setNodeBinary('/home/yaskimember.org/node/v22.13.0/bin/node')
        //     ->setNpmBinary('/home/yaskimember.org/node/v22.13.0/bin/npm')
        //     ->setChromePath('/home/yaskimember.org/puppeteer/chrome/linux-133.0.6943.98/chrome-linux64/chrome')
        //     ->showBackground()
        //     ->format('A5')
        //     ->pages('1')
        //     ->landscape()
        //     ->setOption('args', ['--disable-web-security'])
        //     ->ignoreHttpsErrors()
        //     ->noSandbox()
        //     ->save(storage_path('app/public/kwitansi.pdf'));
        // dd($this->terbilang($data['harga']));
        $this->emit('openKwitansi', [
            // 'nama' => $data['nama'],
            'template' => $template,
            'url' => url('storage/kwitansi.pdf'),
        ]);
        // return response()->file(storage_path('app/public/kwitansi.pdf'));
    }

    private function plainText($value): string
    {
        $value = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/<\s*br\s*\/?\s*>/i', ' ', $value);
        $value = strip_tags($value);

        return trim(preg_replace('/\s+/', ' ', $value));
    }

    public function tidakHadir($data)
    {
        $peserta = Peserta::find($data['id']);
        $peserta->stts = 'tidak hadir';
        $peserta->save();
        $cek = Sertifikat::where('workshop_id', $this->idWorkshop)->where('peserta_id', $data['id'])->first();
        if ($cek) {
            $cek->delete();
            @unlink(storage_path('app/public/labels/' . $this->idWorkshop . '/' . $peserta->nama . '-' . $cek->no_urut . '.pdf'));
        }
        $this->emit('refreshDatatable');
    }

    private function getOrCreateSertifikat($pesertaId, $peserta = null)
    {
        $sertifikat = Sertifikat::where('workshop_id', $this->idWorkshop)
            ->where('peserta_id', $pesertaId)
            ->first();

        if ($sertifikat) {
            return $sertifikat;
        }

        $peserta = $peserta ?: Peserta::findOrFail($pesertaId);
        $noUrut = (int) Sertifikat::where('workshop_id', $this->idWorkshop)->max('no_urut') + 1;
        $no = sprintf("%03d", $noUrut);
        $noSertifikat = date('Y') . '/' . 'YASKI' . '/' . date('m') . '/' . $no;

        $sertifikat = Sertifikat::create([
            'workshop_id' => $this->idWorkshop,
            'peserta_id' => $pesertaId,
            'no_sertifikat' => $noSertifikat,
            'no_urut' => $no,
            'nama' => $peserta->nama,
        ]);

        try {
            $certService = new CertificateGeneratorService();
            $certService->generate($sertifikat->id);
        } catch (\Exception $e) {
            \Log::warning('Gagal generate sertifikat: ' . $e->getMessage());
        }

        return $sertifikat;
    }

    public function columns(): array
    {
        return [
            Column::make("Order ID", "transaction.order_id")
                ->sortable()
                ->searchable(),
            Column::make("Nama", "nama")
                ->sortable()
                ->searchable(),
            Column::make("Nama RS", "transaction.nama_rs")
                ->format(function ($value, $row, Column $column) {
                    if ($row->transaction->kd_rs) {
                        $fasyankes = \App\Models\Fasyankes::where('kode', $row->transaction->kd_rs)->first();
                        $paklaring = \App\Models\Paklaring::where('user_id', $fasyankes->belongUser->id ?? '-')->where('stts', 'disetujui')->first();
                        $mou = \App\Models\Mou::where('user_id', $fasyankes->belongUser->id ?? '-')->where('stts', 'disetujui')->first();
                        if ($paklaring && $mou) {
                            return '
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="blue" class="bi bi-patch-check-fill" viewBox="0 0 16 16">
                                    <path d="M10.067.87a2.89 2.89 0 0 0-4.134 0l-.622.638-.89-.011a2.89 2.89 0 0 0-2.924 2.924l.01.89-.636.622a2.89 2.89 0 0 0 0 4.134l.637.622-.011.89a2.89 2.89 0 0 0 2.924 2.924l.89-.01.622.636a2.89 2.89 0 0 0 4.134 0l.622-.637.89.011a2.89 2.89 0 0 0 2.924-2.924l-.01-.89.636-.622a2.89 2.89 0 0 0 0-4.134l-.637-.622.011-.89a2.89 2.89 0 0 0-2.924-2.924l-.89.01zm.287 5.984-3 3a.5.5 0 0 1-.708 0l-1.5-1.5a.5.5 0 1 1 .708-.708L7 8.793l2.646-2.647a.5.5 0 0 1 .708.708"/>
                                  </svg>
                            ' . $value;
                        } else {
                            return $value;
                        }
                    }
                    return 'Pribadi';
                })
                ->html()
                ->sortable()
                ->searchable(),
            Column::make("Jns kelamin", "jns_kelamin")
                ->sortable(),
            Column::make("Email", "email")
                ->sortable(),
            Column::make("Telp", "telp")
                ->sortable(),
            Column::make("Baju", "baju")
                ->sortable(),
            Column::make("Paket", "paket")
                ->sortable(),
            Column::make("Harga", "harga")
                ->sortable(),
            Column::make("Stts", "stts")
                ->sortable()
                ->format(function ($value, $row) {
                    if ($value === 'hadir') {
                        $date = $row->updated_at ? Carbon::parse($row->updated_at)->translatedFormat('d F Y H:i') : '-';

                        return 'Hadir<br><small class="text-muted">' . e($date) . '</small>';
                    }

                    return $value ?? 'Belum Hadir';
                })
                ->html(),
            Column::make("Aksi", "id")
                ->format(function ($value, $row, Column $column) {
                    $nama = "'" . $row->nama . "'";
                    $url = url('sertifikat/' . $row->nama);
                    $kwitansiUrl = route('kwitansi.cetak', $value);
                    $validasiKwitansiUrl = route('kwitansi.validasi', $value);
                    return '
                    <div class="dropdown">
                        <button class="btn btn-link font-size-16 shadow-none text-muted dropdown-toggle" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bx bx-dots-horizontal-rounded font-size-20"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><button type="button" class="dropdown-item" data-bs-toggle="modal" wire:click.prevent="hadir(' . $row . ')">Check In</button></li>
                            <li><button type="button" class="dropdown-item" wire:click.prevent="editNamaSertifikat(' . $value . ')">Edit Nama Sertifikat</button></li>
                            <li><button type="button" class="dropdown-item" data-bs-toggle="modal" wire:click.prevent="cetakKwitansi(' . $row . ')">Kwitansi</button></li>
                            <li><a class="dropdown-item" target="_blank" href="' . $kwitansiUrl . '">Cetak Kwitansi</a></li>
                            <li><a class="dropdown-item" target="_blank" href="' . $validasiKwitansiUrl . '">Validasi Kwitansi</a></li>
                            <li><button type="button" class="dropdown-item" wire:click.prevent="copyQrLink(' . $value . ')">Copy Link QR</button></li>
                            <li><button type="button" class="dropdown-item" wire:click.prevent="shareQrToWhatsapp(' . $value . ')"><i class="bx bxl-whatsapp text-success me-1"></i> Kirim WA QR</button></li>
                            <li><button type="button" class="dropdown-item" data-bs-toggle="modal" wire:click.prevent="tidakHadir(' . $row . ')">Batal</button></li>
                        </ul>
                    </div>
                    ';
                })
                ->html(),
        ];
    }
}
