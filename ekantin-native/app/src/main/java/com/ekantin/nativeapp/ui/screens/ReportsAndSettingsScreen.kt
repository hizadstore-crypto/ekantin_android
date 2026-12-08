package com.ekantin.nativeapp.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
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

    var selectedTab by remember { mutableIntStateOf(0) } // 0 Riwayat, 1 Laporan, 2 Pengaturan

    Column(modifier = Modifier.fillMaxSize()) {
        TabRow(selectedTabIndex = selectedTab) {
            Tab(selected = selectedTab == 0, onClick = { selectedTab = 0 }, text = { Text("Riwayat") })
            Tab(selected = selectedTab == 1, onClick = { selectedTab = 1 }, text = { Text("Laporan") })
            Tab(selected = selectedTab == 2, onClick = { selectedTab = 2 }, text = { Text("Pengaturan") })
        }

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
    val totalCount by viewModel.totalTransactionCount.collectAsState()
    var query by remember { mutableStateOf("") }
    var typeFilter by remember { mutableStateOf("Semua") }

    val typeKeys = listOf(
        "Semua" to "Semua",
        "pembelian_deposit" to "Deposit",
        "pembelian_cash" to "Cash",
        "pembelian_hutang" to "Hutang",
        "deposit_masuk" to "Setor Saldo",
        "pembayaran_hutang" to "Bayar Hutang",
        "penarikan_saldo" to "Tarik Saldo"
    )

    val filtered = remember(recentTransactions, query, typeFilter) {
        recentTransactions.filter { item ->
            val matchType = typeFilter == "Semua" || item.transaction.transactionType == typeFilter
            val matchQuery = query.isBlank() ||
                item.transaction.transactionCode.contains(query, ignoreCase = true) ||
                (item.santri?.nama?.contains(query, ignoreCase = true) == true) ||
                (item.santri?.nomorInduk?.contains(query, ignoreCase = true) == true)
            matchType && matchQuery
        }
    }

    Column(modifier = Modifier.fillMaxSize()) {
        OutlinedTextField(
            value = query,
            onValueChange = { query = it },
            placeholder = { Text("Cari kode transaksi / nama santri ($totalCount total)...") },
            leadingIcon = { Icon(Icons.Rounded.Search, contentDescription = null) },
            singleLine = true,
            shape = RoundedCornerShape(14.dp),
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp, vertical = 10.dp)
        )

        LazyRow(
            contentPadding = PaddingValues(horizontal = 16.dp),
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            items(typeKeys) { (key, label) ->
                FilterChip(
                    selected = typeFilter == key,
                    onClick = { typeFilter = key },
                    label = { Text(label) }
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
    val summary by viewModel.financialSummary.collectAsState()
    val santriList by viewModel.santriList.collectAsState()
    val topProducts by viewModel.topProductsOverall.collectAsState()

    val debtSantri = remember(santriList) {
        santriList.filter { it.saldo < 0 }.sortedBy { it.saldo }
    }

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        item {
            Text("Ringkasan Hari Ini", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
        }
        item {
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                StatKpiCard(
                    title = "Belanja Cash",
                    value = Formatters.rupiahPlain(summary.todayCashSales),
                    icon = Icons.Rounded.Payments,
                    containerColor = EmeraldLightContainer,
                    contentColor = EmeraldOnContainer,
                    modifier = Modifier.weight(1f)
                )
                StatKpiCard(
                    title = "Belanja Deposit",
                    value = Formatters.rupiahPlain(summary.todayDepositSales),
                    icon = Icons.Rounded.AccountBalanceWallet,
                    containerColor = MaterialTheme.colorScheme.tertiaryContainer,
                    contentColor = MaterialTheme.colorScheme.onTertiaryContainer,
                    modifier = Modifier.weight(1f)
                )
            }
        }
        item {
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                StatKpiCard(
                    title = "Belanja Hutang",
                    value = Formatters.rupiahPlain(summary.todayDebtSales),
                    icon = Icons.Rounded.Receipt,
                    containerColor = DebtContainer,
                    contentColor = DebtOnContainer,
                    modifier = Modifier.weight(1f)
                )
                StatKpiCard(
                    title = "Setor & Cicil",
                    value = Formatters.rupiahPlain(summary.todayDepositIn + summary.todayDebtPaid),
                    icon = Icons.Rounded.ArrowDownward,
                    containerColor = AmberContainer,
                    contentColor = AmberOnContainer,
                    modifier = Modifier.weight(1f)
                )
            }
        }

        if (canReport) {
            item {
                Text(
                    "Daftar Santri Berhutang (${debtSantri.size})",
                    style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold)
                )
            }
            items(debtSantri, key = { it.id }) { s ->
                Surface(
                    shape = RoundedCornerShape(14.dp),
                    color = MaterialTheme.colorScheme.surface,
                    border = androidx.compose.foundation.BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(12.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text(s.nama, style = MaterialTheme.typography.titleSmall)
                            Text(
                                "${s.kelasKamar} • Wali: ${s.noHpOrangTua}",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                        Text(
                            Formatters.rupiahPlain(s.currentDebt),
                            style = MaterialTheme.typography.titleSmall.copy(fontWeight = FontWeight.Bold),
                            color = DebtRed
                        )
                        IconButton(onClick = { viewModel.sendDebtWhatsApp(context, s, useFonnteApi = false) }) {
                            Icon(Icons.Rounded.Chat, contentDescription = "Kirim WA", tint = EmeraldPrimary)
                        }
                    }
                }
            }
        }

        item {
            Text(
                "Top 10 Produk Terlaris Sepanjang Waktu",
                style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold)
            )
        }
        items(topProducts) { p ->
            Surface(
                shape = RoundedCornerShape(12.dp),
                color = MaterialTheme.colorScheme.surfaceVariant
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(12.dp),
                    horizontalArrangement = Arrangement.SpaceBetween
                ) {
                    Text(p.namaProduk, style = MaterialTheme.typography.bodyMedium, modifier = Modifier.weight(1f))
                    Text(
                        "${p.totalQty}x • ${Formatters.rupiahPlain(p.totalSales)}",
                        style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold)
                    )
                }
            }
        }
    }
}

@Composable
private fun SettingsAndBackupTab(viewModel: MainViewModel, isAdmin: Boolean) {
    val settings by viewModel.settingsMap.collectAsState()
    val users by viewModel.users.collectAsState()
    val user by viewModel.currentUser.collectAsState()

    var pesantrenName by remember(settings) { mutableStateOf(settings["pesantren_name"] ?: "") }
    var address by remember(settings) { mutableStateOf(settings["pesantren_address"] ?: "") }
    var phone by remember(settings) { mutableStateOf(settings["pesantren_phone"] ?: "") }
    var waToken by remember(settings) { mutableStateOf(settings["whatsapp_token"] ?: "") }
    var waFooter by remember(settings) { mutableStateOf(settings["whatsapp_footer"] ?: "") }

    var showRestoreConfirm by remember { mutableStateOf(false) }

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        item {
            Surface(
                shape = RoundedCornerShape(16.dp),
                color = MaterialTheme.colorScheme.surface,
                border = androidx.compose.foundation.BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
            ) {
                Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Text("Akun Aktif", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                    Text("${user?.name} (${user?.email}) • Role: ${user?.role?.uppercase()}")
                    OutlinedButton(
                        onClick = { viewModel.logout() },
                        colors = ButtonDefaults.outlinedButtonColors(contentColor = DebtRed),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Icon(Icons.Rounded.Logout, contentDescription = null)
                        Spacer(Modifier.width(8.dp))
                        Text("Keluar / Ganti Akun")
                    }
                }
            }
        }

        if (isAdmin) {
            item {
                Surface(
                    shape = RoundedCornerShape(16.dp),
                    color = MaterialTheme.colorScheme.surface,
                    border = androidx.compose.foundation.BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                ) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text("Profil Pesantren & WhatsApp", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                        OutlinedTextField(value = pesantrenName, onValueChange = { pesantrenName = it }, label = { Text("Nama Pesantren") }, modifier = Modifier.fillMaxWidth())
                        OutlinedTextField(value = address, onValueChange = { address = it }, label = { Text("Alamat") }, modifier = Modifier.fillMaxWidth())
                        OutlinedTextField(value = phone, onValueChange = { phone = it }, label = { Text("No. Telepon") }, modifier = Modifier.fillMaxWidth())
                        OutlinedTextField(value = waToken, onValueChange = { waToken = it }, label = { Text("Token API Fonnte (Opsional)") }, modifier = Modifier.fillMaxWidth())
                        OutlinedTextField(value = waFooter, onValueChange = { waFooter = it }, label = { Text("Footer Pesan WhatsApp") }, modifier = Modifier.fillMaxWidth())
                        Button(
                            onClick = {
                                viewModel.updateSettings(
                                    mapOf(
                                        "pesantren_name" to pesantrenName,
                                        "pesantren_address" to address,
                                        "pesantren_phone" to phone,
                                        "whatsapp_token" to waToken,
                                        "whatsapp_footer" to waFooter
                                    )
                                )
                            },
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Text("Simpan Pengaturan")
                        }
                    }
                }
            }

            item {
                Surface(
                    shape = RoundedCornerShape(16.dp),
                    color = MaterialTheme.colorScheme.surface,
                    border = androidx.compose.foundation.BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                ) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text("Database & Backup SQL", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                        Text(
                            "Database lokal SQLite otomatis terisi dari edttqdqm_kantinpondok.sql. Anda dapat mengekspor backup terbaru atau memulihkan data awal.",
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        Button(
                            onClick = { viewModel.exportSqlBackup() },
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Icon(Icons.Rounded.Download, contentDescription = null)
                            Spacer(Modifier.width(8.dp))
                            Text("Ekspor Backup .sql")
                        }
                        OutlinedButton(
                            onClick = { showRestoreConfirm = true },
                            colors = ButtonDefaults.outlinedButtonColors(contentColor = AmberAccent),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Icon(Icons.Rounded.Restore, contentDescription = null)
                            Spacer(Modifier.width(8.dp))
                            Text("Muat Ulang Data Backup Awal (.sql)")
                        }
                    }
                }
            }

            item {
                Text("Daftar Petugas (${users.size})", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
            }
            items(users, key = { it.id }) { u ->
                Surface(
                    shape = RoundedCornerShape(12.dp),
                    color = MaterialTheme.colorScheme.surfaceVariant
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(12.dp),
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Column {
                            Text(u.name, style = MaterialTheme.typography.titleSmall)
                            Text(u.email, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        Text(u.role.uppercase(), style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold))
                    }
                }
            }
        }
    }

    if (showRestoreConfirm) {
        AlertDialog(
            onDismissRequest = { showRestoreConfirm = false },
            title = { Text("Pulihkan Data Backup SQL?") },
            text = { Text("Tindakan ini akan mengembalikan seluruh tabel ke kondisi awal file backup SQL dari repositori.") },
            confirmButton = {
                Button(onClick = {
                    viewModel.restoreSeedBackup()
                    showRestoreConfirm = false
                }) { Text("Ya, Pulihkan") }
            },
            dismissButton = {
                TextButton(onClick = { showRestoreConfirm = false }) { Text("Batal") }
            }
        )
    }
}
