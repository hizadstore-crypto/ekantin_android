<x-app-layout>
    <x-slot name="header">Persetujuan Santri</x-slot>

    <div class="container-fluid">
        <!-- Status Tabs -->
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a class="nav-link {{ !request('status') || request('status') == 'belum_diizinkan' ? 'active' : '' }}"
                    href="{{ route('approval.index', ['status' => 'belum_diizinkan']) }}">
                    Belum Disetujui
                    <span class="badge bg-warning">{{ $countBelumDiizinkan ?? 0 }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request('status') == 'diizinkan' ? 'active' : '' }}"
                    href="{{ route('approval.index', ['status' => 'diizinkan']) }}">
                    Sudah Disetujui
                    <span class="badge bg-success">{{ $countDiizinkan ?? 0 }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request('status') == 'diblokir' ? 'active' : '' }}"
                    href="{{ route('approval.index', ['status' => 'diblokir']) }}">
                    Diblokir
                    <span class="badge bg-danger">{{ $countDiblokir ?? 0 }}</span>
                </a>
            </li>
        </ul>

        <!-- Search & Filter -->
        <div class="card mb-3">
            <div class="card-body">
                <form action="{{ route('approval.index') }}" method="GET" class="row g-3">
                    <input type="hidden" name="status" value="{{ request('status', 'belum_diizinkan') }}">
                    <div class="col-md-6">
                        <input type="text" name="search" class="form-control" placeholder="Cari santri..."
                            value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3">
                        <select name="kelas" class="form-select">
                            <option value="">Semua Kelas</option>
                            @foreach($kelas as $k)
                                <option value="{{ $k }}" {{ request('kelas') == $k ? 'selected' : '' }}>{{ $k }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i> Cari
                        </button>
                        <a href="{{ route('approval.index', ['status' => request('status', 'belum_diizinkan')]) }}"
                            class="btn btn-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Santri List -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark" style="position: sticky; top: 0; z-index: 10;">
                            <tr>
                                <th>No. Induk</th>
                                <th>Nama Santri</th>
                                <th>Kelas/Kamar</th>
                                <th>Saldo</th>
                                <th>Batas Hutang</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($santris as $santri)
                                <tr>
                                    <td><code>{{ $santri->nomor_induk }}</code></td>
                                    <td>
                                        <strong>{{ $santri->nama }}</strong><br>
                                        <small class="text-muted">{{ $santri->nama_orang_tua }}</small>
                                    </td>
                                    <td>{{ $santri->kelas_kamar }}</td>
                                    <td>
                                        <span class="fw-bold {{ $santri->saldo >= 0 ? 'text-success' : 'text-danger' }}">
                                            Rp {{ number_format($santri->saldo, 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($santri->batas_hutang > 0)
                                            <span class="text-info fw-bold">Rp
                                                {{ number_format($santri->batas_hutang, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($santri->status_hutang === 'belum_diizinkan')
                                            <span class="badge bg-warning">Belum Disetujui</span>
                                        @elseif($santri->status_hutang === 'diizinkan')
                                            <span class="badge bg-success">Disetujui</span>
                                        @else
                                            <span class="badge bg-danger">Diblokir</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($santri->status_hutang === 'belum_diizinkan')
                                            <a href="{{ route('approval.approve', $santri) }}" class="btn btn-sm btn-success"
                                                title="Setujui">
                                                <i class="bi bi-check-circle"></i> Setujui
                                            </a>
                                            <a href="{{ route('approval.block', $santri) }}" class="btn btn-sm btn-danger"
                                                title="Blokir">
                                                <i class="bi bi-x-circle"></i> Blokir
                                            </a>
                                        @elseif($santri->status_hutang === 'diizinkan')
                                            <a href="{{ route('approval.change-limit', $santri) }}"
                                                class="btn btn-sm btn-warning" title="Ubah Limit">
                                                <i class="bi bi-pencil"></i> Ubah Limit
                                            </a>
                                            <a href="{{ route('approval.block', $santri) }}" class="btn btn-sm btn-danger"
                                                title="Blokir">
                                                <i class="bi bi-x-circle"></i> Blokir
                                            </a>
                                        @else
                                            <a href="{{ route('approval.approve', $santri) }}" class="btn btn-sm btn-success"
                                                title="Aktifkan Kembali">
                                                <i class="bi bi-arrow-clockwise"></i> Aktifkan
                                            </a>
                                        @endif
                                        <a href="{{ route('approval.history', $santri) }}" class="btn btn-sm btn-info"
                                            title="Riwayat">
                                            <i class="bi bi-clock-history"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">Tidak ada data santri</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>