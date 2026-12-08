package com.ekantin.nativeapp.ui.viewmodel

import android.content.Context
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.ekantin.nativeapp.data.local.*
import com.ekantin.nativeapp.data.repository.CartItem
import com.ekantin.nativeapp.data.repository.EKantinRepository
import com.ekantin.nativeapp.util.Formatters
import kotlinx.coroutines.flow.*
import kotlinx.coroutines.launch
import kotlin.math.abs

data class FinancialSummary(
    val totalDepositSantri: Double = 0.0,
    val totalHutangSantri: Double = 0.0,
    val netCash: Double = 0.0,
    val santriAktifCount: Int = 0,
    val santriBerhutangCount: Int = 0,
    val pendingApprovalCount: Int = 0,
    val todaySalesTotal: Double = 0.0,
    val todayCashSales: Double = 0.0,
    val todayDepositSales: Double = 0.0,
    val todayDebtSales: Double = 0.0,
    val todayDepositIn: Double = 0.0,
    val todayDebtPaid: Double = 0.0,
    val todayWithdrawal: Double = 0.0,
    val todayTrxCount: Int = 0,
    val monthSalesTotal: Double = 0.0,
    val totalHistoricalTransactions: Int = 0
)

class MainViewModel(
    private val repository: EKantinRepository
) : ViewModel() {

    private val _currentUser = MutableStateFlow<UserEntity?>(null)
    val currentUser: StateFlow<UserEntity?> = _currentUser.asStateFlow()

    private val _authError = MutableStateFlow<String?>(null)
    val authError: StateFlow<String?> = _authError.asStateFlow()

    private val _isAuthLoading = MutableStateFlow(false)
    val isAuthLoading: StateFlow<Boolean> = _isAuthLoading.asStateFlow()

    private val _snackbarMessage = MutableStateFlow<String?>(null)
    val snackbarMessage: StateFlow<String?> = _snackbarMessage.asStateFlow()

    // POS State
    private val _selectedSantriId = MutableStateFlow<Long?>(null)
    private val _cartItems = MutableStateFlow<List<CartItem>>(emptyList())
    val cartItems: StateFlow<List<CartItem>> = _cartItems.asStateFlow()

    private val _paymentMethod = MutableStateFlow("deposit")
    val paymentMethod: StateFlow<String> = _paymentMethod.asStateFlow()

    private val _lastReceipt = MutableStateFlow<TransactionWithDetails?>(null)
    val lastReceipt: StateFlow<TransactionWithDetails?> = _lastReceipt.asStateFlow()

    val users: StateFlow<List<UserEntity>> = repository.observeUsers()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), emptyList())

    val settingsMap: StateFlow<Map<String, String>> = repository.observeSettings()
        .map { list -> list.associate { it.key to (it.value ?: "") } }
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), emptyMap())

    val santriList: StateFlow<List<SantriEntity>> = repository.observeSantriList()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), emptyList())

    val selectedSantri: StateFlow<SantriEntity?> = combine(santriList, _selectedSantriId) { list, id ->
        list.find { it.id == id }
    }.stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), null)

    val products: StateFlow<List<ProductEntity>> = repository.observeProducts()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), emptyList())

    val recentTransactions: StateFlow<List<TransactionWithDetails>> = repository.observeRecentTransactions(250)
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), emptyList())

    val allTransactions: StateFlow<List<TransactionWithDetails>> = repository.observeAllTransactions()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), emptyList())

    val totalTransactionCount: StateFlow<Int> = repository.observeTotalTransactionCount()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), 0)

    val topProductsOverall: StateFlow<List<TopProductStat>> = repository.observeTopProducts(null, 10)
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), emptyList())

    val financialSummary: StateFlow<FinancialSummary> = combine(
        santriList,
        allTransactions,
        totalTransactionCount
    ) { santris, trxs, totalCount ->
        val todayPrefix = Formatters.todayDbPrefix()
        val monthPrefix = Formatters.currentMonthPrefix()

        val activeSantri = santris.filter { it.isActive }
        val totalDep = santris.filter { it.saldo > 0 }.sumOf { it.saldo }
        val totalDebt = santris.filter { it.saldo < 0 }.sumOf { abs(it.saldo) }
        val debtCount = santris.count { it.saldo < 0 }
        val pendingApproval = activeSantri.count { it.statusHutang == "belum_diizinkan" }

        val todayTrxs = trxs.filter { it.transaction.transactionDate.startsWith(todayPrefix) }
        val salesTypes = setOf("pembelian_cash", "pembelian_deposit", "pembelian_hutang")

        val todayCash = todayTrxs.filter { it.transaction.transactionType == "pembelian_cash" }
            .sumOf { it.transaction.totalAmount }
        val todayDep = todayTrxs.filter { it.transaction.transactionType == "pembelian_deposit" }
            .sumOf { it.transaction.totalAmount }
        val todayDebt = todayTrxs.filter { it.transaction.transactionType == "pembelian_hutang" }
            .sumOf { it.transaction.totalAmount }
        val todayDepIn = todayTrxs.filter { it.transaction.transactionType == "deposit_masuk" }
            .sumOf { it.transaction.totalAmount }
        val todayDebtPaid = todayTrxs.filter { it.transaction.transactionType == "pembayaran_hutang" }
            .sumOf { it.transaction.totalAmount }
        val todayWithdrawn = todayTrxs.filter { it.transaction.transactionType == "penarikan_saldo" }
            .sumOf { it.transaction.totalAmount }

        val monthSales = trxs.filter {
            it.transaction.transactionDate.startsWith(monthPrefix) &&
                it.transaction.transactionType in salesTypes
        }.sumOf { it.transaction.totalAmount }

        FinancialSummary(
            totalDepositSantri = totalDep,
            totalHutangSantri = totalDebt,
            netCash = totalDep - totalDebt,
            santriAktifCount = activeSantri.size,
            santriBerhutangCount = debtCount,
            pendingApprovalCount = pendingApproval,
            todaySalesTotal = todayCash + todayDep + todayDebt,
            todayCashSales = todayCash,
            todayDepositSales = todayDep,
            todayDebtSales = todayDebt,
            todayDepositIn = todayDepIn,
            todayDebtPaid = todayDebtPaid,
            todayWithdrawal = todayWithdrawn,
            todayTrxCount = todayTrxs.size,
            monthSalesTotal = monthSales,
            totalHistoricalTransactions = totalCount
        )
    }.stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), FinancialSummary())

    fun clearSnackbar() {
        _snackbarMessage.value = null
    }

    fun showMessage(msg: String) {
        _snackbarMessage.value = msg
    }

    fun clearReceipt() {
        _lastReceipt.value = null
    }

    fun openReceipt(trx: TransactionWithDetails) {
        _lastReceipt.value = trx
    }

    fun login(email: String, password: String) {
        viewModelScope.launch {
            _isAuthLoading.value = true
            _authError.value = null
            repository.authenticate(email, password)
                .onSuccess { user ->
                    _currentUser.value = user
                }
                .onFailure { err ->
                    _authError.value = err.message ?: "Login gagal"
                }
            _isAuthLoading.value = false
        }
    }

    fun logout() {
        _currentUser.value = null
        _cartItems.value = emptyList()
        _selectedSantriId.value = null
    }

    fun selectSantri(santri: SantriEntity?) {
        _selectedSantriId.value = santri?.id
    }

    fun setPaymentMethod(method: String) {
        _paymentMethod.value = method
    }

    fun addProductToCart(product: ProductEntity) {
        val current = _cartItems.value.toMutableList()
        val idx = current.indexOfFirst { it.product?.id == product.id }
        if (idx >= 0) {
            val item = current[idx]
            current[idx] = item.copy(quantity = item.quantity + 1)
        } else {
            current.add(
                CartItem(
                    product = product,
                    namaProduk = product.namaProduk,
                    harga = product.harga,
                    quantity = 1
                )
            )
        }
        _cartItems.value = current
    }

    fun addManualItemToCart(nama: String, harga: Double, qty: Int) {
        if (nama.isBlank() || harga <= 0 || qty <= 0) return
        val current = _cartItems.value.toMutableList()
        current.add(
            CartItem(
                product = null,
                namaProduk = nama.trim(),
                harga = harga,
                quantity = qty
            )
        )
        _cartItems.value = current
    }

    fun updateCartQuantity(index: Int, delta: Int) {
        val current = _cartItems.value.toMutableList()
        if (index !in current.indices) return
        val newQty = current[index].quantity + delta
        if (newQty <= 0) {
            current.removeAt(index)
        } else {
            current[index] = current[index].copy(quantity = newQty)
        }
        _cartItems.value = current
    }

    fun clearCart() {
        _cartItems.value = emptyList()
    }

    fun checkoutPurchase(keterangan: String?) {
        val user = _currentUser.value ?: return
        val santriId = _selectedSantriId.value ?: run {
            showMessage("Pilih santri terlebih dahulu")
            return
        }
        val items = _cartItems.value
        if (items.isEmpty()) {
            showMessage("Keranjang belanja masih kosong")
            return
        }
        viewModelScope.launch {
            repository.processPurchase(
                santriId = santriId,
                items = items,
                paymentMethod = _paymentMethod.value,
                kasirId = user.id,
                keterangan = keterangan
            ).onSuccess { trx ->
                _cartItems.value = emptyList()
                _lastReceipt.value = trx
                showMessage("Transaksi ${trx.transaction.transactionCode} berhasil!")
            }.onFailure { err ->
                showMessage(err.message ?: "Transaksi gagal")
            }
        }
    }

    fun submitDeposit(amount: Double, keterangan: String?) {
        val user = _currentUser.value ?: return
        val santriId = _selectedSantriId.value ?: run {
            showMessage("Pilih santri terlebih dahulu")
            return
        }
        viewModelScope.launch {
            repository.processDeposit(santriId, amount, user.id, keterangan)
                .onSuccess { trx ->
                    _lastReceipt.value = trx
                    showMessage("Setor saldo berhasil")
                }
                .onFailure { showMessage(it.message ?: "Gagal setor saldo") }
        }
    }

    fun submitDebtPayment(amount: Double, keterangan: String?) {
        val user = _currentUser.value ?: return
        val santriId = _selectedSantriId.value ?: run {
            showMessage("Pilih santri terlebih dahulu")
            return
        }
        viewModelScope.launch {
            repository.processDebtPayment(santriId, amount, user.id, keterangan)
                .onSuccess { trx ->
                    _lastReceipt.value = trx
                    showMessage("Pembayaran hutang berhasil")
                }
                .onFailure { showMessage(it.message ?: "Gagal bayar hutang") }
        }
    }

    fun submitWithdrawal(amount: Double, keterangan: String?) {
        val user = _currentUser.value ?: return
        val santriId = _selectedSantriId.value ?: run {
            showMessage("Pilih santri terlebih dahulu")
            return
        }
        viewModelScope.launch {
            repository.processWithdrawal(santriId, amount, user.id, keterangan)
                .onSuccess { trx ->
                    _lastReceipt.value = trx
                    showMessage("Penarikan saldo berhasil")
                }
                .onFailure { showMessage(it.message ?: "Gagal tarik saldo") }
        }
    }

    fun observeSantriTransactions(santriId: Long): Flow<List<TransactionWithDetails>> =
        repository.observeSantriTransactions(santriId)

    fun observeApprovalHistory(santriId: Long): Flow<List<SantriApprovalHistoryEntity>> =
        repository.observeApprovalHistory(santriId)

    fun saveSantri(santri: SantriEntity) {
        viewModelScope.launch {
            repository.saveSantri(santri)
                .onSuccess { showMessage("Data santri tersimpan") }
                .onFailure { showMessage(it.message ?: "Gagal menyimpan santri") }
        }
    }

    fun approveSantri(santriId: Long, batasHutang: Double, keterangan: String?) {
        val user = _currentUser.value ?: return
        viewModelScope.launch {
            repository.approveSantriDebt(santriId, batasHutang, user.id, keterangan)
                .onSuccess { showMessage("Status hutang santri disetujui") }
                .onFailure { showMessage(it.message ?: "Gagal approval") }
        }
    }

    fun blockSantri(santriId: Long, keterangan: String) {
        val user = _currentUser.value ?: return
        viewModelScope.launch {
            repository.blockSantriDebt(santriId, user.id, keterangan)
                .onSuccess { showMessage("Santri diblokir dari berhutang") }
                .onFailure { showMessage(it.message ?: "Gagal memblokir") }
        }
    }

    fun saveProduct(product: ProductEntity) {
        viewModelScope.launch {
            repository.saveProduct(product)
                .onSuccess { showMessage("Produk berhasil disimpan") }
                .onFailure { showMessage(it.message ?: "Gagal menyimpan produk") }
        }
    }

    fun adjustProductStock(product: ProductEntity, delta: Int) {
        viewModelScope.launch {
            repository.adjustProductStock(product, delta)
                .onFailure { showMessage(it.message ?: "Gagal ubah stok") }
        }
    }

    fun updateSettings(updates: Map<String, String>) {
        viewModelScope.launch {
            updates.forEach { (k, v) ->
                repository.updateSetting(k, v)
            }
            showMessage("Pengaturan berhasil disimpan")
        }
    }

    fun createUser(name: String, email: String, password: String, role: String) {
        viewModelScope.launch {
            repository.createUser(name, email, password, role)
                .onSuccess { showMessage("Pengguna $name berhasil ditambahkan") }
                .onFailure { showMessage(it.message ?: "Gagal menambah pengguna") }
        }
    }

    fun sendDebtWhatsApp(context: Context, santri: SantriEntity, useFonnteApi: Boolean) {
        val settings = settingsMap.value
        val pesantrenName = settings["pesantren_name"].orEmpty().ifBlank { "e-Kantin Pesantren" }
        val footer = settings["whatsapp_footer"]
        val message = Formatters.buildDebtWhatsAppMessage(santri, pesantrenName, footer)

        if (useFonnteApi) {
            val status = settings["whatsapp_status"] ?: "inactive"
            val token = settings["whatsapp_token"].orEmpty()
            if (status != "active" || token.isBlank()) {
                showMessage("WhatsApp Fonnte belum aktif/token kosong, membuka WhatsApp langsung...")
                Formatters.openWhatsAppIntent(context, santri.noHpOrangTua, message)
                return
            }
            viewModelScope.launch {
                Formatters.sendViaFonnte(token, santri.noHpOrangTua, message)
                    .onSuccess { showMessage(it) }
                    .onFailure { err ->
                        showMessage("${err.message}. Membuka WhatsApp langsung...")
                        Formatters.openWhatsAppIntent(context, santri.noHpOrangTua, message)
                    }
            }
        } else {
            val ok = Formatters.openWhatsAppIntent(context, santri.noHpOrangTua, message)
            if (!ok) showMessage("Nomor WhatsApp tidak valid atau aplikasi WhatsApp tidak ditemukan")
        }
    }

    fun exportSqlBackup() {
        viewModelScope.launch {
            repository.exportSqlBackupFile()
                .onSuccess { file ->
                    showMessage("Backup SQL diekspor ke: ${file.absolutePath}")
                }
                .onFailure { err ->
                    showMessage("Gagal export SQL: ${err.message}")
                }
        }
    }

    fun restoreSeedBackup() {
        viewModelScope.launch {
            repository.reimportSeedBackup()
                .onSuccess { showMessage("Data berhasil dipulihkan dari backup SQL repo") }
                .onFailure { err -> showMessage("Gagal restore: ${err.message}") }
        }
    }
}

class MainViewModelFactory(
    private val repository: EKantinRepository
) : ViewModelProvider.Factory {
    override fun <T : ViewModel> create(modelClass: Class<T>): T {
        if (modelClass.isAssignableFrom(MainViewModel::class.java)) {
            @Suppress("UNCHECKED_CAST")
            return MainViewModel(repository) as T
        }
        throw IllegalArgumentException("Unknown ViewModel class")
    }
}
