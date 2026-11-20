@extends('layouts.main')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold text-dark"><i class="fas fa-wallet me-2 text-primary"></i> Manajemen Metode Pembayaran</h3>
        <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambah" style="border-radius: 8px;">
            <i class="fas fa-plus me-1"></i> Tambah Metode
        </button>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm" style="border-radius: 12px;">
        <div class="card-body">
            <div class="table-responsive">
                <table id="tabelMetode" class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th width="5%">No</th>
                            <th width="35%">Nama Metode</th>
                            <th width="25%">Kode Sistem</th>
                            <th width="15%">Status</th>
                            <th width="20%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($metodeList as $index => $metode)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td><strong class="text-dark">{{ $metode->nama_metode }}</strong></td>
                            <td><code>{{ $metode->kode }}</code></td>
                            <td>
                                @if($metode->status == 'aktif')
                                    <span class="badge bg-success px-2 py-1">Aktif</span>
                                @else
                                    <span class="badge bg-secondary px-2 py-1">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-warning text-white me-1" data-bs-toggle="modal" data-bs-target="#modalEdit{{ $metode->id_metode }}" style="border-radius: 6px;">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form action="{{ route('admin.metode.destroy', $metode->id_metode) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus metode pembayaran ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" style="border-radius: 6px;">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>

                        <!-- Modal Edit -->
                        <div class="modal fade" id="modalEdit{{ $metode->id_metode }}" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content" style="border-radius: 12px; border: none;">
                                    <div class="modal-header bg-primary text-white" style="border-radius: 12px 12px 0 0;">
                                        <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Metode Pembayaran</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form action="{{ route('admin.metode.update', $metode->id_metode) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Nama Metode</label>
                                                <input type="text" name="nama_metode" class="form-control" value="{{ $metode->nama_metode }}" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Kode Sistem (Huruf kecil, tanpa spasi)</label>
                                                <input type="text" name="kode" class="form-control" value="{{ $metode->kode }}" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold">Status</label>
                                                <select name="status" class="form-select" required>
                                                    <option value="aktif" {{ $metode->status == 'aktif' ? 'selected' : '' }}>Aktif</option>
                                                    <option value="nonaktif" {{ $metode->status == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 6px;">Batal</button>
                                            <button type="submit" class="btn btn-primary" style="border-radius: 6px;">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Belum ada metode pembayaran yang ditambahkan.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; border: none;">
            <div class="modal-header bg-primary text-white" style="border-radius: 12px 12px 0 0;">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Tambah Metode Pembayaran</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.metode.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Nama Metode</label>
                        <input type="text" name="nama_metode" class="form-control" placeholder="Contoh: DANA / GoPay" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Kode Sistem</label>
                        <input type="text" name="kode" class="form-control" placeholder="Contoh: dana / gopay" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: 6px;">Batal</button>
                    <button type="submit" class="btn btn-primary" style="border-radius: 6px;">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection