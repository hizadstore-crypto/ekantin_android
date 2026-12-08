<div class="sidebar position-fixed bg-dark text-white vh-100 overflow-auto"
    style="width: 250px; top: 0; left: 0; z-index: 1000;">
    <div class="p-3">
        <div class="mb-4">
            <h4 class="text-center mb-2">{{ config('app.name') }}</h4>
            <small class="d-block text-center text-muted">{{ Auth::user()->name }}</small>
            <small class="d-block text-center mt-1">
                <span class="badge bg-secondary">{{ ucfirst(Auth::user()->role) }}</span>
            </small>
        </div>

        <hr class="text-white-50">

        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item mb-1">
                <a href="{{ route('dashboard') }}"
                    class="nav-link text-white {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>
            </li>

            <!-- Santri Menu -->
            <li class="nav-item mb-1">
                <a href="{{ route('santri.index') }}"
                    class="nav-link text-white {{ request()->routeIs('santri.*') ? 'active' : '' }}">
                    <i class="bi bi-people me-2"></i> Data Santri
                </a>
            </li>

            @if(in_array(Auth::user()->role, ['admin', 'pengurus']))
                <!-- Product Menu -->
                <li class="nav-item mb-1">
                    <a href="{{ route('products.index') }}"
                        class="nav-link text-white {{ request()->routeIs('products.*') ? 'active' : '' }}">
                        <i class="bi bi-box me-2"></i> Produk
                    </a>
                </li>
            @endif

            @if(in_array(Auth::user()->role, ['admin', 'kasir']))
                <!-- Transactions Menu -->
                <li class="nav-item mb-1">
                    <a class="nav-link text-white {{ request()->routeIs('transactions.*') ? 'active' : '' }}"
                        data-bs-toggle="collapse" href="#transactionMenu" role="button"
                        aria-expanded="{{ request()->routeIs('transactions.*') ? 'true' : 'false' }}">
                        <i class="bi bi-cart me-2"></i> Transaksi <i class="bi bi-chevron-down float-end"></i>
                    </a>
                    <div class="collapse {{ request()->routeIs('transactions.*') ? 'show' : '' }}" id="transactionMenu">
                        <ul class="nav flex-column ms-3">
                            <li class="nav-item">
                                <a href="{{ route('transactions.deposit.form') }}" class="nav-link text-white py-1">
                                    <i class="bi bi-cash-coin me-2"></i> Deposit
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('transactions.purchase.form') }}" class="nav-link text-white py-1">
                                    <i class="bi bi-cart-plus me-2"></i> Pembelian
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('transactions.payment.form') }}" class="nav-link text-white py-1">
                                    <i class="bi bi-wallet2 me-2"></i> Bayar Hutang
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('transactions.withdrawal.form') }}" class="nav-link text-white py-1">
                                    <i class="bi bi-cash-stack me-2"></i> Tarik Saldo
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
            @endif

            @if(in_array(Auth::user()->role, ['admin', 'pengurus']))
                <!-- Approval Menu -->
                <li class="nav-item mb-1">
                    <a href="{{ route('approval.index') }}"
                        class="nav-link text-white {{ request()->routeIs('approval.*') ? 'active' : '' }}">
                        <i class="bi bi-check-circle me-2"></i> Approval Hutang
                    </a>
                </li>
            @endif

            <!-- Reports Menu -->
            <li class="nav-item mb-1">
                <a class="nav-link text-white {{ request()->routeIs('reports.*') ? 'active' : '' }}"
                    data-bs-toggle="collapse" href="#reportMenu" role="button"
                    aria-expanded="{{ request()->routeIs('reports.*') ? 'true' : 'false' }}">
                    <i class="bi bi-file-earmark-text me-2"></i> Laporan <i class="bi bi-chevron-down float-end"></i>
                </a>
                <div class="collapse {{ request()->routeIs('reports.*') ? 'show' : '' }}" id="reportMenu">
                    <ul class="nav flex-column ms-3">
                        <li class="nav-item">
                            <a href="{{ route('reports.daily') }}" class="nav-link text-white py-1">
                                <i class="bi bi-calendar-day me-2"></i> Harian
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('reports.monthly') }}" class="nav-link text-white py-1">
                                <i class="bi bi-calendar-month me-2"></i> Bulanan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('reports.per-santri') }}" class="nav-link text-white py-1">
                                <i class="bi bi-person-lines-fill me-2"></i> Per Santri
                            </a>
                        </li>
                        @if(in_array(Auth::user()->role, ['admin', 'pengurus']))
                            <li class="nav-item">
                                <a href="{{ route('reports.debt') }}" class="nav-link text-white py-1">
                                    <i class="bi bi-exclamation-triangle me-2"></i> Hutang
                                </a>
                            </li>
                        @endif
                    </ul>
                </div>
            </li>
        </ul>

        @if(Auth::user()->role === 'admin')
            <hr class="text-white-50">

            <!-- Settings Menu (Admin only) -->
            <ul class="nav nav-pills flex-column mb-3">
                <li class="nav-item mb-1">
                    <a href="{{ route('settings.index') }}"
                        class="nav-link text-white {{ request()->routeIs('settings.index') ? 'active' : '' }}">
                        <i class="bi bi-gear me-2"></i> Pengaturan
                    </a>
                </li>
                <li class="nav-item mb-1">
                    <a href="{{ route('settings.whatsapp.index') }}"
                        class="nav-link text-white {{ request()->routeIs('settings.whatsapp.*') ? 'active' : '' }}">
                        <i class="bi bi-whatsapp me-2"></i> Pengaturan WA
                    </a>
                </li>
            </ul>
        @endif
    </div>
</div>