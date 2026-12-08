<x-app-layout>
    <style>
        .page-header {
            background: white;
            padding: 16px;
            margin: -16px -16px 16px -16px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .back-btn {
            background: #6c757d;
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.9rem;
            margin-bottom: 12px;
        }

        .back-btn:hover {
            background: #5a6268;
            color: white;
        }

        .santri-info {
            background: white;
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 16px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #6c757d;
            font-size: 0.85rem;
        }

        .info-value {
            font-weight: 500;
            color: #212529;
        }

        .history-card {
            background: white;
            padding: 14px;
            border-radius: 12px;
            margin-bottom: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 4px solid;
        }

        .history-card.approved {
            border-left-color: #198754;
        }

        .history-card.rejected {
            border-left-color: #dc3545;
        }

        .history-card.blocked {
            border-left-color: #6c757d;
        }

        .history-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .history-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-approved {
            background: #d1e7dd;
            color: #0a3622;
        }

        .status-rejected {
            background: #f8d7da;
            color: #58151c;
        }

        .status-blocked {
            background: #e2e3e5;
            color: #2c2d2f;
        }

        .history-time {
            font-size: 0.75rem;
            color: #6c757d;
        }

        .history-body {
            font-size: 0.9rem;
            color: #495057;
        }

        .history-approver {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            background: white;
            border-radius: 12px;
        }

        .empty-state i {
            font-size: 3rem;
            color: #dee2e6;
            margin-bottom: 12px;
        }
    </style>

    <div class="container-fluid" style="padding: 0; max-width: 100%; overflow-x: hidden;">
        <div class="page-header">
            <a href="{{ route('approval.index') }}" class="back-btn">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            <h5 class="mb-0" style="font-size: 1.1rem; font-weight: 600;">Riwayat Persetujuan</h5>
        </div>

        <!-- Santri Info -->
        <div class="santri-info">
            <div class="info-row">
                <span class="info-label">No. Induk</span>
                <span class="info-value">{{ $santri->nomor_induk }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Nama Santri</span>
                <span class="info-value">{{ $santri->nama }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Kelas/Kamar</span>
                <span class="info-value">{{ $santri->kelas }} / {{ $santri->kamar }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Status Saat Ini</span>
                <span class="info-value">
                    @if($santri->status_approval === 'diizinkan')
                        <span class="badge bg-success">Diizinkan</span>
                    @elseif($santri->status_approval === 'diblokir')
                        <span class="badge bg-danger">Diblokir</span>
                    @else
                        <span class="badge bg-warning">Belum Diizinkan</span>
                    @endif
                </span>
            </div>
        </div>

        <!-- History List -->
        @forelse($histories as $history)
        <div class="history-card {{ $history->status }}">
            <div class="history-header">
                <span class="history-status status-{{ $history->status }}">
                    @if($history->status === 'approved')
                        <i class="bi bi-check-circle-fill"></i> DISETUJUI
                    @elseif($history->status === 'rejected')
                        <i class="bi bi-x-circle-fill"></i> DITOLAK
                    @else
                        <i class="bi bi-dash-circle-fill"></i> DIBLOKIR
                    @endif
                </span>
                <span class="history-time">
                    <i class="bi bi-clock"></i> {{ $history->created_at->format('d/m/Y H:i') }}
                </span>
            </div>

            @if($history->notes)
            <div class="history-body">
                <i class="bi bi-chat-left-quote"></i> {{ $history->notes }}
            </div>
            @endif

            <div class="history-approver">
                <i class="bi bi-person-check"></i>
                <strong>{{ $history->approver->name ?? 'System' }}</strong>
                <span>({{ $history->approver->role ?? '-' }})</span>
            </div>
        </div>
        @empty
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <p class="mb-0" style="color: #6c757d;">Belum ada riwayat persetujuan</p>
        </div>
        @endforelse

        <!-- Pagination -->
        @if($histories->hasPages())
        <div style="margin-top: 16px;">
            {{ $histories->links() }}
        </div>
        @endif
    </div>
</x-app-layout>
