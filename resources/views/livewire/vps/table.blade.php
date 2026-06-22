<div class="card">
    <div class="card-body">
        <!-- Panduan Alert -->
        <div class="alert alert-info border-0 d-flex align-items-center mb-4 p-3" role="alert" style="background-color: rgba(53, 162, 235, 0.1); border-left: 4px solid #35a2eb !important; border-radius: 4px;">
            <i class="bx bx-file-blank font-size-24 text-info me-3"></i>
            <div class="flex-grow-1">
                <h6 class="alert-heading fw-bold mb-1 text-info">Panduan Setting Bridging Client YASKI</h6>
                <p class="mb-0 text-muted" style="font-size: 13px;">
                    Silakan baca dokumen panduan untuk melakukan konfigurasi bridging client. File dilindungi sandi: <strong class="text-dark font-size-14">SIMKESKhanza</strong>
                </p>
            </div>
            <div>
                <a href="{{ asset('assets/docs/SETTING_BRIDGING_CLIENT_YASKI.pdf') }}" target="_blank" class="btn btn-info btn-sm waves-effect waves-light text-white">
                    <i class="bx bx-show me-1"></i> Lihat Panduan
                </a>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: 15px;">
            <div>
                <button type="button" wire:click="openRequestModal" class="btn btn-primary waves-effect waves-light">
                    <i class="bx bx-plus me-1"></i> Buat Permintaan VPS
                </button>
            </div>
            <div class="col-md-5">
                <div class="d-flex flex-row gap-2">
                    <div class="col-md-5">
                        <select id="jenis" wire:model='jenis' class="form-select" name="jenis">
                            <option value="all">Semua Status</option>
                            <option value="pending">Menunggu Pembayaran</option>
                            <option value="dibayar">Lunas (Menunggu ACC)</option>
                            <option value="aktif">Aktif</option>
                            <option value="batal">Batal</option>
                            <option value="kadaluarsa">Kadaluarsa</option>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <input type="text" placeholder="Cari..." wire:model.debounce.500ms='search' class="form-control">
                    </div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tanggal</th>
                        <th>ID Pesanan</th>
                        <th>Winbox (User / Pass)</th>
                        <th>cPanel (User / Pass)</th>
                        <th>IP Tunnel</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($vpsRequests as $req)
                    <tr>
                        <td>{{ $loop->iteration + ($vpsRequests->currentPage() - 1) * $vpsRequests->perPage() }}</td>
                        <td>{{ $req->created_at->format('d/m/Y H:i') }}</td>
                        <td><span class="fw-bold">{{ $req->order_id }}</span></td>
                        <td>
                            <div class="font-size-13">
                                <div><span class="text-muted">User:</span> {{ $req->username_winbox }}</div>
                                <div><span class="text-muted">Pass:</span> <code class="text-dark">{{ $req->password_winbox }}</code></div>
                            </div>
                        </td>
                        <td>
                            <div class="font-size-13">
                                <div><span class="text-muted">User:</span> {{ $req->username_cpanel }}</div>
                                <div><span class="text-muted">Pass:</span> <code class="text-dark">{{ $req->password_cpanel }}</code></div>
                            </div>
                        </td>
                        <td>
                            @if($req->ip_tunnel)
                            <span class="badge bg-soft-info text-info font-size-12">{{ $req->ip_tunnel }}</span>
                            @else
                            <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if($req->stts == 'aktif')
                                @if($req->trial_ends_at && now()->lt($req->trial_ends_at))
                                    <span class="badge bg-success">Aktif (Trial s.d. {{ $req->trial_ends_at->format('d/m/Y') }})</span>
                                @elseif($req->expired_at)
                                    <span class="badge bg-success">Aktif (s.d. {{ $req->expired_at->format('d/m/Y') }})</span>
                                @else
                                    <span class="badge bg-success">Aktif</span>
                                @endif
                            @elseif($req->stts == 'dibayar')
                                <span class="badge bg-info">Lunas (Menunggu ACC)</span>
                            @elseif($req->stts == 'pending')
                                @if($req->snap_token)
                                    <span class="badge bg-warning text-dark">Menunggu Pembayaran</span>
                                @else
                                    <span class="badge bg-soft-warning text-warning">Menunggu ACC Admin (Trial)</span>
                                @endif
                            @elseif($req->stts == 'batal')
                                <span class="badge bg-danger">Batal</span>
                            @elseif($req->stts == 'kadaluarsa')
                                <span class="badge bg-secondary">Kadaluarsa</span>
                            @else
                                <span class="badge bg-light text-dark">{{ $req->stts }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="btn-group">
                                @if($req->stts == 'pending' && $req->snap_token)
                                    <a href="{{ $req->snap_token }}" target="_blank" class="btn btn-sm btn-warning">
                                        <i class="bx bx-credit-card me-1"></i> Bayar
                                    </a>
                                    @if(app()->environment('local') || config('app.env') === 'local')
                                        <button type="button" wire:click="bypassPayment({{ $req->id }})" class="btn btn-sm btn-outline-danger">
                                            <i class="bx bx-bolt-circle me-1"></i> Bypass Bayar (Dev)
                                        </button>
                                    @endif
                                @endif

                                @if($req->stts == 'aktif' || $req->stts == 'kadaluarsa')
                                    <button type="button" wire:click="payExtension({{ $req->id }})" class="btn btn-sm btn-primary">
                                        <i class="bx bx-credit-card me-1"></i> Bayar Langganan
                                    </button>
                                    @if(app()->environment('local') || config('app.env') === 'local')
                                        <button type="button" wire:click="bypassPayment({{ $req->id }})" class="btn btn-sm btn-outline-danger">
                                            <i class="bx bx-bolt-circle me-1"></i> Bypass Bayar (Dev)
                                        </button>
                                    @endif
                                @endif

                                @if(($req->stts == 'dibayar' || $req->stts == 'aktif') && $req->expired_at)
                                    <a href="{{ route('vps.invoice.download', $req->order_id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                        <i class="bx bx-download me-1"></i> Invoice
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td class="text-center" colspan="8">
                            <div class="py-4">
                                <i class="bx bx-server text-muted" style="font-size: 3rem;"></i>
                                <h6 class="text-muted mt-2">Belum ada data permintaan VPS</h6>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="d-flex justify-content-center mt-3">
                {{ $vpsRequests->links() }}
            </div>
        </div>
    </div>

    <!-- Modal Form VPS Request -->
    <div wire:ignore.self id="request-vps-modal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="request-vps-modal-label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="request-vps-modal-label">Form Permintaan VPS Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form wire:submit.prevent="submitRequest">
                    <div class="modal-body">
                        <div class="alert alert-info alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-information-outline me-2"></i>
                            Biaya aktivasi VPS adalah <strong>Rp 3.000.000 / Tahun</strong>. Pembayaran akan diproses via gerbang pembayaran Midtrans.
                        </div>

                        <h6 class="fw-bold mb-3 mt-2 text-primary"><i class="bx bx-cog me-1"></i> Kredensial Winbox</h6>
                        <div class="mb-3">
                            <label for="username_winbox" class="form-label">Username Winbox</label>
                            <input type="text" id="username_winbox" wire:model.defer="username_winbox" class="form-control @error('username_winbox') is-invalid @enderror" placeholder="Contoh: admin_winbox">
                            @error('username_winbox')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="password_winbox" class="form-label">Password Winbox</label>
                            <input type="text" id="password_winbox" wire:model.defer="password_winbox" class="form-control @error('password_winbox') is-invalid @enderror" placeholder="Minimal 6 karakter">
                            @error('password_winbox')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <hr class="my-4">

                        <h6 class="fw-bold mb-3 text-primary"><i class="bx bx-layout me-1"></i> Kredensial cPanel</h6>
                        <div class="mb-3">
                            <label for="username_cpanel" class="form-label">Username cPanel</label>
                            <input type="text" id="username_cpanel" wire:model.defer="username_cpanel" class="form-control bg-light @error('username_cpanel') is-invalid @enderror" readonly>
                            @error('username_cpanel')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="password_cpanel" class="form-label">Password cPanel</label>
                            <input type="text" id="password_cpanel" wire:model.defer="password_cpanel" class="form-control @error('password_cpanel') is-invalid @enderror" placeholder="Minimal 6 karakter">
                            @error('password_cpanel')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary waves-effect" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary waves-effect waves-light">
                            <span wire:loading.remove wire:target="submitRequest">Kirim & Bayar</span>
                            <span wire:loading wire:target="submitRequest">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
