package com.ekantin.nativeapp.ui.screens

import android.app.Activity
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalClipboardManager
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.AnnotatedString
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.unit.dp
import com.ekantin.nativeapp.data.remote.CloudConfig
import com.ekantin.nativeapp.ui.components.SegmentedPillBar
import com.ekantin.nativeapp.ui.components.StatKpiCard
import com.ekantin.nativeapp.ui.components.TransactionItemRow
import com.ekantin.nativeapp.ui.theme.*
import com.ekantin.nativeapp.ui.viewmodel.MainViewModel
import com.ekantin.nativeapp.util.Formatters

@Composable
fun ReportsAndSettingsScreen(viewModel: MainViewModel) {
    val user by viewModel.currentUser.collectAsState()
    val isAdmin = user?.role == "admin"
    val canReport = user?.role in setOf("admin", "pengurus")

    var selectedTab by remember { mutableIntStateOf(0) }

    Column(modifier = Modifier.fillMaxSize()) {
        SegmentedPillBar(
            options = listOf("Riwayat", "Laporan", "Pengaturan"),
            selectedIndex = selectedTab,
            onSelect = { selectedTab = it },
            modifier = Modifier.padding(horizontal = 16.dp, vertical = 6.dp)
        )

        when (selectedTab) {
            0 -> TransactionHistoryTab(viewModel)
            1 -> ReportsTab(viewModel, canReport = canReport)
            2 -> SettingsAndBackupTab(viewModel, isAdmin = isAdmin)
        }
    }
}

@Composable
private fun TransactionHistoryTab(viewModel: MainViewModel) {
    val recentTransactions by viewModel.recentTransactions.collectAsState()
    var query by remember { mutableStateOf("") }
    var typeFilter by remember { mutableStateOf("Semua") }

    val typeKeys = listOf(
        "Semua" to "Semua",
        "pembelian_deposit" to "Deposit",
        "pembelian_cash" to "Cash",
        "pembelian_hutang" to "Hutang",
        "deposit_masuk" to "Setor",
        "pembayaran_hutang" to "Cicil",
        "penarikan_saldo" to "Tarik"
    )

    val filtered = remember(recentTransactions, query, typeFilter) {
        recentTransactions.filter { item ->
            val matchType = typeFilter == "Semua" || item.transaction.transactionType == typeFilter
            val matchQuery = query.isBlank() ||
                item.transaction.transactionCode.contains(query, ignoreCase = true) ||
                (item.santri?.nama?.contains(query, ignoreCase = true) == true)
            matchType && matchQuery
        }
    }

    Column(modifier = Modifier.fillMaxSize()) {
        OutlinedTextField(
            value = query,
            onValueChange = { query = it },
            placeholder = { Text("Cari nama santri atau kode...") },
            leadingIcon = { Icon(Icons.Rounded.Search, contentDescription = null) },
            singleLine = true,
            colors = OutlinedTextFieldDefaults.colors(
                focusedContainerColor = MaterialTheme.colorScheme.surface,
                unfocusedContainerColor = MaterialTheme.colorScheme.surface,
                unfocusedBorderColor = Color.Transparent
            ),
            shape = RoundedCornerShape(14.dp),
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp, vertical = 6.dp)
        )

        LazyRow(
            contentPadding = PaddingValues(horizontal = 16.dp, vertical = 4.dp),
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            items(typeKeys) { (key, label) ->
                FilterChip(
                    selected = typeFilter == key,
                    onClick = { typeFilter = key },
                    label = { Text(label) },
                    border = null,
                    colors = FilterChipDefaults.filterChipColors(
                        containerColor = MaterialTheme.colorScheme.surface,
                        selectedContainerColor = EmeraldSoft,
                        selectedLabelColor = EmeraldDeep
                    )
                )
            }
        }

        LazyColumn(
            contentPadding = PaddingValues(16.dp),
            verticalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            items(filtered, key = { it.transaction.id }) { item ->
                TransactionItemRow(
                    item = item,
                    onClick = { viewModel.openReceipt(item) }
                )
            }
        }
    }
}

@Composable
private fun ReportsTab(viewModel: MainViewModel, canReport: Boolean) {
    val context = LocalContext.current
    val isMonthly by viewModel.isMonthlyReport.collectAsState()
    val activePrefix by viewModel.activeReportPrefix.collectAsState()
    val periodAgg by viewModel.reportAggregate.collectAsState()
    val topProducts by viewModel.reportTopProducts.collectAsState()
    val periodTransactions by viewModel.reportTransactions.collectAsState()
    val santriList by viewModel.santriList.collectAsState()

    val debtSantri = remember(santriList) {
        santriList.filter { it.saldo < 0 }.sortedBy { it.saldo }
    }

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        item {
            SegmentedPillBar(
                options = listOf("Harian", "Bulanan"),
                selectedIndex = if (isMonthly) 1 else 0,
                onSelect = { viewModel.setReportMonthly(it == 1) }
            )
        }

        item {
            Surface(
                shape = RoundedCornerShape(16.dp),
                color = MaterialTheme.colorScheme.surface,
                shadowElevation = 0.5.dp
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 8.dp, vertical = 6.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.SpaceBetween
                ) {
                    IconButton(onClick = { viewModel.shiftReportPeriod(-1) }) {
                        Icon(Icons.Rounded.ChevronLeft, contentDescription = "Sebelumnya")
                    }
                    Column(horizontalAlignment = Alignment.CenterHorizontally) {
                        Text(
                            text = Formatters.formatPeriodLabel(activePrefix, isMonthly),
                            style = MaterialTheme.typography.titleSmall.copy(fontWeight = FontWeight.Bold)
                        )
                        Text(
                            text = "${periodAgg.trxCount} transaksi • ${Formatters.rupiahPlain(periodAgg.salesTotal)}",
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        TextButton(
                            onClick = { viewModel.jumpReportToLatestDate() },
                            contentPadding = PaddingValues(horizontal = 8.dp)
                        ) {
                            Text("Terakhir", style = MaterialTheme.typography.labelSmall)
                        }
                        IconButton(onClick = { viewModel.shiftReportPeriod(1) }) {
                            Icon(Icons.Rounded.ChevronRight, contentDescription = "Berikutnya")
                        }
                    }
                }
            }
        }

        item {
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                StatKpiCard(
                    title = "Tunai",
                    value = Formatters.rupiahPlain(periodAgg.cashSales),
                    icon = Icons.Rounded.Payments,
                    accentColor = EmeraldPrimary,
                    accentBackground = EmeraldSoft,
                    modifier = Modifier.weight(1f)
                )
                StatKpiCard(
                    title = "Deposit",
                    value = Formatters.rupiahPlain(periodAgg.depositSales),
                    icon = Icons.Rounded.AccountBalanceWallet,
                    accentColor = Color(0xFF0284C7),
                    accentBackground = Color(0xFFF0F9FF),
                    modifier = Modifier.weight(1f)
                )
            }
        }
        item {
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                StatKpiCard(
                    title = "Hutang Baru",
                    value = Formatters.rupiahPlain(periodAgg.debtSales),
                    icon = Icons.Rounded.Receipt,
                    accentColor = DebtRed,
                    accentBackground = DebtSoft,
                    modifier = Modifier.weight(1f)
                )
                StatKpiCard(
                    title = "Setor & Cicil",
                    value = Formatters.rupiahPlain(periodAgg.depositIn + periodAgg.debtPaid),
                    icon = Icons.Rounded.ArrowDownward,
                    accentColor = AmberAccent,
                    accentBackground = AmberSoft,
                    modifier = Modifier.weight(1f)
                )
            }
        }

        if (canReport && debtSantri.isNotEmpty()) {
            item {
                Text(
                    "Santri Berhutang (${debtSantri.size})",
                    style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold)
                )
            }
            items(debtSantri, key = { it.id }) { s ->
                Surface(
                    shape = RoundedCornerShape(14.dp),
                    color = MaterialTheme.colorScheme.surface,
                    shadowElevation = 0.5.dp
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 14.dp, vertical = 10.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text(s.nama, style = MaterialTheme.typography.titleSmall)
                            Text(
                                s.kelasKamar,
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                        Text(
                            Formatters.rupiahPlain(s.currentDebt),
                            style = MaterialTheme.typography.titleSmall.copy(
                                fontWeight = FontWeight.Bold,
                                fontFeatureSettings = "tnum"
                            ),
                            color = DebtRed
                        )
                        IconButton(onClick = { viewModel.sendDebtWhatsApp(context, s, useFonnteApi = false) }) {
                            Icon(Icons.Rounded.Chat, contentDescription = "Kirim WA", tint = EmeraldPrimary)
                        }
                    }
                }
            }
        }

        if (topProducts.isNotEmpty()) {
            item {
                Text(
                    "Produk Terlaris Periode Ini",
                    style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold)
                )
            }
            items(topProducts) { p ->
                Surface(
                    shape = RoundedCornerShape(14.dp),
                    color = MaterialTheme.colorScheme.surface,
                    shadowElevation = 0.5.dp
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 14.dp, vertical = 12.dp),
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Text(p.namaProduk, style = MaterialTheme.typography.bodyMedium, modifier = Modifier.weight(1f))
                        Text(
                            "${p.totalQty}x • ${Formatters.rupiahPlain(p.totalSales)}",
                            style = MaterialTheme.typography.labelMedium.copy(
                                fontWeight = FontWeight.Bold,
                                fontFeatureSettings = "tnum"
                            ),
                            color = MaterialTheme.colorScheme.primary
                        )
                    }
                }
            }
        }

        if (periodTransactions.isNotEmpty()) {
            item {
                Text(
                    "Transaksi Periode Ini (${periodTransactions.size})",
                    style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold)
                )
            }
            items(periodTransactions.take(40), key = { it.transaction.id }) { trx ->
                TransactionItemRow(
                    item = trx,
                    onClick = { viewModel.openReceipt(trx) }
                )
            }
        }
    }
}

@Composable
private fun SettingsAndBackupTab(viewModel: MainViewModel, isAdmin: Boolean) {
    val context = LocalContext.current
    val activity = context as? Activity
    val clipboard = LocalClipboardManager.current
    val settings by viewModel.settingsMap.collectAsState()
    val users by viewModel.users.collectAsState()
    val user by viewModel.currentUser.collectAsState()
    val cloudStatus by viewModel.cloudStatus.collectAsState()
    val cloudInvites by viewModel.cloudStaffInvites.collectAsState()

    var pesantrenName by remember(settings) { mutableStateOf(settings["pesantren_name"] ?: "") }
    var address by remember(settings) { mutableStateOf(settings["pesantren_address"] ?: "") }
    var phone by remember(settings) { mutableStateOf(settings["pesantren_phone"] ?: "") }
    var waToken by remember(settings) { mutableStateOf(settings["whatsapp_token"] ?: "") }
    var waFooter by remember(settings) { mutableStateOf(settings["whatsapp_footer"] ?: "") }
    var waActive by remember(settings) { mutableStateOf(settings["whatsapp_status"] == "active") }

    var showRestoreConfirm by remember { mutableStateOf(false) }
    var showChangePasswordDialog by remember { mutableStateOf(false) }
    var showAddUserDialog by remember { mutableStateOf(false) }
    var showInviteStaffDialog by remember { mutableStateOf(false) }

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        item {
            Surface(
                shape = RoundedCornerShape(18.dp),
                color = MaterialTheme.colorScheme.surface,
                shadowElevation = 0.5.dp
            ) {
                Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column {
                            Text(user?.name ?: "-", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                            Text(user?.email ?: "-", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        Surface(
                            shape = RoundedCornerShape(8.dp),
                            color = EmeraldSoft
                        ) {
                            Text(
                                text = user?.role?.uppercase() ?: "-",
                                style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold),
                                color = EmeraldDeep,
                                modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp)
                            )
                        }
                    }
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(8.dp)
                    ) {
                        FilledTonalButton(
                            onClick = { showChangePasswordDialog = true },
                            shape = RoundedCornerShape(12.dp),
                            modifier = Modifier.weight(1f)
                        ) {
                            Icon(Icons.Rounded.Lock, contentDescription = null, modifier = Modifier.size(16.dp))
                            Spacer(Modifier.width(6.dp))
                            Text("Ubah Password")
                        }
                        OutlinedButton(
                            onClick = { viewModel.logout() },
                            shape = RoundedCornerShape(12.dp),
                            colors = ButtonDefaults.outlinedButtonColors(contentColor = DebtRed),
                            modifier = Modifier.weight(1f)
                        ) {
                            Icon(Icons.Rounded.Logout, contentDescription = null, modifier = Modifier.size(16.dp))
                            Spacer(Modifier.width(6.dp))
                            Text("Keluar")
                        }
                    }
                }
            }
        }

        // Cloud Sync Card (Multi-HP Firebase Firestore)
        item {
            Surface(
                shape = RoundedCornerShape(18.dp),
                color = MaterialTheme.colorScheme.surface,
                shadowElevation = 0.5.dp
            ) {
                Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            Icon(
                                imageVector = Icons.Rounded.CloudSync,
                                contentDescription = null,
                                tint = if (cloudStatus.isAuthorizedStaff) EmeraldPrimary else MaterialTheme.colorScheme.onSurfaceVariant
                            )
                            Text("Sinkronisasi Cloud (Multi-HP)", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                        }
                        Surface(
                            shape = RoundedCornerShape(8.dp),
                            color = if (cloudStatus.isAuthorizedStaff) EmeraldSoft else AmberSoft
                        ) {
                            Text(
                                text = if (cloudStatus.isAuthorizedStaff) "AKTIF" else "LOKAL",
                                style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold),
                                color = if (cloudStatus.isAuthorizedStaff) EmeraldDeep else AmberOnContainer,
                                modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp)
                            )
                        }
                    }

                    if (cloudStatus.isAuthorizedStaff) {
                        Text(
                            text = "Terhubung sebagai ${cloudStatus.email} (${cloudStatus.role?.uppercase()})" +
                                if (!cloudStatus.lastSyncedAt.isNullOrBlank()) "\nSync terakhir: ${Formatters.formatDateTime(cloudStatus.lastSyncedAt)}" else "",
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        if (cloudStatus.role == "admin") {
                            Button(
                                onClick = { viewModel.seedInitialDataToCloud(force = cloudStatus.isSeededToCloud) },
                                shape = RoundedCornerShape(12.dp),
                                modifier = Modifier.fillMaxWidth()
                            ) {
                                Icon(Icons.Rounded.CloudUpload, contentDescription = null, modifier = Modifier.size(18.dp))
                                Spacer(Modifier.width(8.dp))
                                Text(if (cloudStatus.isSeededToCloud) "Sinkron Ulang Data ke Cloud" else "Unggah Data Awal ke Cloud")
                            }
                            OutlinedButton(
                                onClick = { showInviteStaffDialog = true },
                                shape = RoundedCornerShape(12.dp),
                                modifier = Modifier.fillMaxWidth()
                            ) {
                                Icon(Icons.Rounded.GroupAdd, contentDescription = null, modifier = Modifier.size(18.dp))
                                Spacer(Modifier.width(8.dp))
                                Text("Undang Email Petugas HP Lain (${cloudInvites.size})")
                            }
                        }
                        OutlinedButton(
                            onClick = { viewModel.disconnectGoogleCloud() },
                            shape = RoundedCornerShape(12.dp),
                            colors = ButtonDefaults.outlinedButtonColors(contentColor = DebtRed),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Text("Putuskan Koneksi Cloud")
                        }
                    } else {
                        Text(
                            text = cloudStatus.errorMessage
                                ?: "Hubungkan akun Google agar transaksi & saldo santri tersinkron otomatis di banyak HP.",
                            style = MaterialTheme.typography.bodySmall,
                            color = if (cloudStatus.errorMessage != null) DebtRed else MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        Button(
                            onClick = { activity?.let { viewModel.connectGoogleCloud(it) } },
                            enabled = activity != null,
                            shape = RoundedCornerShape(12.dp),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Icon(Icons.Rounded.CloudSync, contentDescription = null, modifier = Modifier.size(18.dp))
                            Spacer(Modifier.width(8.dp))
                            Text("Hubungkan Google & Sync")
                        }
                        TextButton(
                            onClick = {
                                clipboard.setText(AnnotatedString(CloudConfig.APP_SHA1))
                                viewModel.showMessage("SHA-1 disalin: ${CloudConfig.APP_SHA1}")
                            },
                            modifier = Modifier.align(Alignment.End)
                        ) {
                            Icon(Icons.Rounded.ContentCopy, contentDescription = null, modifier = Modifier.size(14.dp))
                            Spacer(Modifier.width(4.dp))
                            Text("Salin SHA-1 (${CloudConfig.PACKAGE_NAME})", style = MaterialTheme.typography.labelSmall)
                        }
                    }
                }
            }
        }

        if (cloudStatus.isAuthorizedStaff && cloudStatus.role == "admin" && cloudInvites.isNotEmpty()) {
            item {
                Text("Akses Google Petugas Cloud (${cloudInvites.size})", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
            }
            items(cloudInvites, key = { it.id }) { inv ->
                Surface(
                    shape = RoundedCornerShape(14.dp),
                    color = MaterialTheme.colorScheme.surface,
                    shadowElevation = 0.5.dp
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 14.dp, vertical = 10.dp),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text(inv.name, style = MaterialTheme.typography.titleSmall)
                            Text("${inv.email} • ${inv.role.uppercase()}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        IconButton(onClick = { viewModel.revokeStaffInvite(inv.id) }) {
                            Icon(Icons.Rounded.DeleteOutline, contentDescription = "Hapus Undangan", tint = DebtRed)
                        }
                    }
                }
            }
        }

        if (isAdmin) {
            item {
                Surface(
                    shape = RoundedCornerShape(18.dp),
                    color = MaterialTheme.colorScheme.surface,
                    shadowElevation = 0.5.dp
                ) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text("Profil Kantin & WhatsApp", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                        OutlinedTextField(value = pesantrenName, onValueChange = { pesantrenName = it }, label = { Text("Nama Pesantren") }, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth())
                        OutlinedTextField(value = address, onValueChange = { address = it }, label = { Text("Alamat") }, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth())
                        OutlinedTextField(value = phone, onValueChange = { phone = it }, label = { Text("No. Telepon") }, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth())
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Text("Aktifkan Gateway Fonnte", style = MaterialTheme.typography.bodyMedium)
                            Switch(checked = waActive, onCheckedChange = { waActive = it })
                        }
                        OutlinedTextField(value = waToken, onValueChange = { waToken = it }, label = { Text("Token API Fonnte") }, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth())
                        OutlinedTextField(value = waFooter, onValueChange = { waFooter = it }, label = { Text("Footer WhatsApp") }, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth())
                        Button(
                            onClick = {
                                viewModel.updateSettings(
                                    mapOf(
                                        "pesantren_name" to pesantrenName,
                                        "pesantren_address" to address,
                                        "pesantren_phone" to phone,
                                        "whatsapp_status" to if (waActive) "active" else "inactive",
                                        "whatsapp_token" to waToken,
                                        "whatsapp_footer" to waFooter
                                    )
                                )
                            },
                            shape = RoundedCornerShape(12.dp),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Text("Simpan Pengaturan")
                        }
                    }
                }
            }

            item {
                Surface(
                    shape = RoundedCornerShape(18.dp),
                    color = MaterialTheme.colorScheme.surface,
                    shadowElevation = 0.5.dp
                ) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text("Cadangan Data", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                        Button(
                            onClick = { viewModel.exportSqlBackup(context) },
                            shape = RoundedCornerShape(12.dp),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Icon(Icons.Rounded.Download, contentDescription = null, modifier = Modifier.size(18.dp))
                            Spacer(Modifier.width(8.dp))
                            Text("Ekspor & Bagikan Backup .sql")
                        }
                        OutlinedButton(
                            onClick = { showRestoreConfirm = true },
                            shape = RoundedCornerShape(12.dp),
                            colors = ButtonDefaults.outlinedButtonColors(contentColor = AmberAccent),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Icon(Icons.Rounded.Restore, contentDescription = null, modifier = Modifier.size(18.dp))
                            Spacer(Modifier.width(8.dp))
                            Text("Pulihkan Data Awal")
                        }
                    }
                }
            }

            item {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text("Daftar Petugas (${users.size})", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                    TextButton(onClick = { showAddUserDialog = true }) {
                        Icon(Icons.Rounded.PersonAdd, contentDescription = null, modifier = Modifier.size(16.dp))
                        Spacer(Modifier.width(4.dp))
                        Text("Tambah")
                    }
                }
            }
            items(users, key = { it.id }) { u ->
                Surface(
                    shape = RoundedCornerShape(14.dp),
                    color = MaterialTheme.colorScheme.surface,
                    shadowElevation = 0.5.dp
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(14.dp),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column {
                            Text(u.name, style = MaterialTheme.typography.titleSmall)
                            Text(u.email, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        Text(u.role.uppercase(), style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold), color = EmeraldPrimary)
                    }
                }
            }
        }
    }

    if (showRestoreConfirm) {
        AlertDialog(
            onDismissRequest = { showRestoreConfirm = false },
            title = { Text("Pulihkan Data Awal?") },
            text = { Text("Data akan dikembalikan ke isi backup awal.") },
            confirmButton = {
                Button(onClick = {
                    viewModel.restoreSeedBackup()
                    showRestoreConfirm = false
                }) { Text("Pulihkan") }
            },
            dismissButton = {
                TextButton(onClick = { showRestoreConfirm = false }) { Text("Batal") }
            }
        )
    }

    if (showChangePasswordDialog) {
        var newPassword by remember { mutableStateOf("") }
        var confirmPassword by remember { mutableStateOf("") }
        AlertDialog(
            onDismissRequest = { showChangePasswordDialog = false },
            title = { Text("Ubah Password") },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    OutlinedTextField(
                        value = newPassword,
                        onValueChange = { newPassword = it },
                        label = { Text("Password Baru") },
                        visualTransformation = PasswordVisualTransformation(),
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                        singleLine = true
                    )
                    OutlinedTextField(
                        value = confirmPassword,
                        onValueChange = { confirmPassword = it },
                        label = { Text("Ulangi Password Baru") },
                        visualTransformation = PasswordVisualTransformation(),
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Password),
                        singleLine = true
                    )
                }
            },
            confirmButton = {
                Button(
                    onClick = {
                        viewModel.changeOwnPassword(newPassword)
                        showChangePasswordDialog = false
                    },
                    enabled = newPassword.length >= 4 && newPassword == confirmPassword
                ) { Text("Simpan") }
            },
            dismissButton = {
                TextButton(onClick = { showChangePasswordDialog = false }) { Text("Batal") }
            }
        )
    }

    if (showAddUserDialog) {
        var name by remember { mutableStateOf("") }
        var email by remember { mutableStateOf("") }
        var pass by remember { mutableStateOf("") }
        var role by remember { mutableStateOf("kasir") }

        AlertDialog(
            onDismissRequest = { showAddUserDialog = false },
            title = { Text("Tambah Petugas Baru") },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    OutlinedTextField(value = name, onValueChange = { name = it }, label = { Text("Nama") }, singleLine = true)
                    OutlinedTextField(
                        value = email,
                        onValueChange = { email = it },
                        label = { Text("Email") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
                        singleLine = true
                    )
                    OutlinedTextField(
                        value = pass,
                        onValueChange = { pass = it },
                        label = { Text("Password (min 4 karakter)") },
                        visualTransformation = PasswordVisualTransformation(),
                        singleLine = true
                    )
                    Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                        listOf("kasir", "pengurus", "admin").forEach { r ->
                            FilterChip(
                                selected = role == r,
                                onClick = { role = r },
                                label = { Text(r.replaceFirstChar { it.uppercase() }) },
                                border = null
                            )
                        }
                    }
                }
            },
            confirmButton = {
                Button(
                    onClick = {
                        viewModel.createUser(name, email, pass, role)
                        showAddUserDialog = false
                    },
                    enabled = name.isNotBlank() && email.isNotBlank() && pass.length >= 4
                ) { Text("Tambah") }
            },
            dismissButton = {
                TextButton(onClick = { showAddUserDialog = false }) { Text("Batal") }
            }
        )
    }

    if (showInviteStaffDialog) {
        var name by remember { mutableStateOf("") }
        var email by remember { mutableStateOf("") }
        var role by remember { mutableStateOf("kasir") }

        AlertDialog(
            onDismissRequest = { showInviteStaffDialog = false },
            title = { Text("Undang Akun Google Petugas") },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Text(
                        "Masukkan Gmail yang dipakai di HP Kasir/Pengurus lain agar otomatis tersinkron.",
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                    OutlinedTextField(value = name, onValueChange = { name = it }, label = { Text("Nama Petugas") }, singleLine = true)
                    OutlinedTextField(
                        value = email,
                        onValueChange = { email = it },
                        label = { Text("Email Google (Gmail)") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
                        singleLine = true
                    )
                    Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                        listOf("kasir", "pengurus", "admin").forEach { r ->
                            FilterChip(
                                selected = role == r,
                                onClick = { role = r },
                                label = { Text(r.replaceFirstChar { it.uppercase() }) },
                                border = null
                            )
                        }
                    }
                }
            },
            confirmButton = {
                Button(
                    onClick = {
                        viewModel.inviteStaffEmail(email, name, role)
                        showInviteStaffDialog = false
                    },
                    enabled = email.contains("@") && email.contains(".")
                ) { Text("Kirim Undangan") }
            },
            dismissButton = {
                TextButton(onClick = { showInviteStaffDialog = false }) { Text("Batal") }
            }
        )
    }
}
