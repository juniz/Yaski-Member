<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: 15px;">
            <h5 class="card-title mb-0">Daftar Permintaan VPS (Admin)</h5>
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
                        <th>Fasyankes</th>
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
                        <td>
                            <div class="fw-bold">{{ $req->user->fasyankes->nama ?? $req->user->name ?? '-' }}</div>
                            <small class="text-muted">{{ $req->user->email }}</small>
                        </td>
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
                                <span class="badge bg-success">Aktif</span>
                            @elseif($req->stts == 'dibayar')
                                <span class="badge bg-info">Lunas (Menunggu ACC)</span>
                            @elseif($req->stts == 'pending')
                                <span class="badge bg-warning text-dark">Menunggu Pembayaran</span>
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
                                @if($req->stts == 'dibayar' || ($req->stts == 'pending' && $req->isEligibleForTrial()))
                                    <button type="button" wire:click="openApprovalModal({{ $req->id }})" class="btn btn-sm btn-success">
                                        <i class="bx bx-check-shield me-1"></i> ACC VPS
                                    </button>
                                @endif

                                @if($req->stts == 'aktif')
                                    <button type="button" wire:click="openApprovalModal({{ $req->id }})" class="btn btn-sm btn-outline-primary">
                                        <i class="bx bx-edit-alt me-1"></i> Edit IP
                                    </button>
                                @endif

                                @if($req->stts == 'pending' || $req->stts == 'dibayar')
                                    <button type="button" wire:click="cancelVps({{ $req->id }})" class="btn btn-sm btn-outline-danger" onclick="confirm('Apakah Anda yakin ingin membatalkan permintaan VPS ini?') || event.stopImmediatePropagation()">
                                        <i class="bx bx-x me-1"></i> Batal
                                    </button>
                                @endif

                                @if($req->stts == 'dibayar' || $req->stts == 'aktif')
                                    <a href="{{ route('vps.invoice.download', $req->order_id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                        <i class="bx bx-download"></i>
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td class="text-center" colspan="9">
                            <div class="py-4">
                                <i class="bx bx-server text-muted" style="font-size: 3rem;"></i>
                                <h6 class="text-muted mt-2">Belum ada data permintaan VPS dari pelanggan</h6>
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

    <!-- Modal Form Admin Approval -->
    <div wire:ignore.self id="approve-vps-modal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="approve-vps-modal-label" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="approve-vps-modal-label">Persetujuan & Aktivasi VPS</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form wire:submit.prevent="approveVps">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="ip_tunnel" class="form-label">Masukkan IP Tunnel</label>
                            <input type="text" id="ip_tunnel" wire:model.defer="ip_tunnel" class="form-control @error('ip_tunnel') is-invalid @enderror" placeholder="Contoh: 10.10.1.5">
                            @error('ip_tunnel')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary waves-effect" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-success waves-effect waves-light">
                            <span wire:loading.remove wire:target="approveVps">Setujui & Aktifkan</span>
                            <span wire:loading wire:target="approveVps">
                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
