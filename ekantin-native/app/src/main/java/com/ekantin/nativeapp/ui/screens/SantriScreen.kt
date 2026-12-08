package com.ekantin.nativeapp.ui.screens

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
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import com.ekantin.nativeapp.data.local.SantriEntity
import com.ekantin.nativeapp.ui.components.SantriCompactCard
import com.ekantin.nativeapp.ui.components.StatusBadge
import com.ekantin.nativeapp.ui.components.TransactionItemRow
import com.ekantin.nativeapp.ui.theme.*
import com.ekantin.nativeapp.ui.viewmodel.MainViewModel
import com.ekantin.nativeapp.util.Formatters

@Composable
fun SantriScreen(
    viewModel: MainViewModel,
    onQuickPos: (SantriEntity) -> Unit
) {
    val user by viewModel.currentUser.collectAsState()
    val santriList by viewModel.santriList.collectAsState()
    val canApprove = user?.role in setOf("admin", "pengurus")

    var segment by remember { mutableIntStateOf(0) } // 0 Directory, 1 Approval Queue
    var searchQuery by remember { mutableStateOf("") }
    var filterMode by remember { mutableStateOf("Semua") }
    var selectedSantriDetail by remember { mutableStateOf<SantriEntity?>(null) }
    var editingSantri by remember { mutableStateOf<SantriEntity?>(null) }
    var showCreateDialog by remember { mutableStateOf(false) }

    val filteredSantri = remember(santriList, searchQuery, filterMode, segment) {
        santriList.filter { s ->
            val matchQuery = searchQuery.isBlank() ||
                s.nama.contains(searchQuery, ignoreCase = true) ||
                s.nomorInduk.contains(searchQuery, ignoreCase = true) ||
                s.kelasKamar.contains(searchQuery, ignoreCase = true)

            val matchSegment = if (segment == 1) {
                s.statusHutang == "belum_diizinkan" || s.statusHutang == "diblokir" || s.isApproachingLimit
            } else {
                when (filterMode) {
                    "Saldo +" -> s.saldo > 0
                    "Berhutang" -> s.saldo < 0
                    "Limit >=80%" -> s.isApproachingLimit
                    "Belum Approval" -> s.statusHutang == "belum_diizinkan"
                    else -> true
                }
            }
            matchQuery && matchSegment
        }
    }

    Box(modifier = Modifier.fillMaxSize()) {
        Column(modifier = Modifier.fillMaxSize()) {
            if (canApprove) {
                TabRow(selectedTabIndex = segment) {
                    Tab(
                        selected = segment == 0,
                        onClick = { segment = 0 },
                        text = { Text("Data Santri (${santriList.size})") }
                    )
                    val pendingCount = santriList.count { it.statusHutang == "belum_diizinkan" }
                    Tab(
                        selected = segment == 1,
                        onClick = { segment = 1 },
                        text = { Text("Approval ($pendingCount)") }
                    )
                }
            }

            OutlinedTextField(
                value = searchQuery,
                onValueChange = { searchQuery = it },
                placeholder = { Text("Cari santri, NIS, atau kamar...") },
                leadingIcon = { Icon(Icons.Rounded.Search, contentDescription = null) },
                singleLine = true,
                shape = RoundedCornerShape(14.dp),
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 16.dp, vertical = 10.dp)
            )

            if (segment == 0) {
                LazyRow(
                    contentPadding = PaddingValues(horizontal = 16.dp),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    items(listOf("Semua", "Saldo +", "Berhutang", "Limit >=80%", "Belum Approval")) { mode ->
                        FilterChip(
                            selected = filterMode == mode,
                            onClick = { filterMode = mode },
                            label = { Text(mode) }
                        )
                    }
                }
            }

            LazyColumn(
                contentPadding = PaddingValues(start = 16.dp, end = 16.dp, top = 8.dp, bottom = 84.dp),
                verticalArrangement = Arrangement.spacedBy(10.dp)
            ) {
                items(filteredSantri, key = { it.id }) { santri ->
                    SantriCompactCard(
                        santri = santri,
                        onClick = { selectedSantriDetail = santri }
                    )
                }
            }
        }

        if (canApprove) {
            FloatingActionButton(
                onClick = { showCreateDialog = true },
                modifier = Modifier
                    .align(Alignment.BottomEnd)
                    .padding(16.dp)
            ) {
                Icon(Icons.Rounded.PersonAdd, contentDescription = "Tambah Santri")
            }
        }
    }

    selectedSantriDetail?.let { s ->
        val freshSantri = santriList.find { it.id == s.id } ?: s
        SantriDetailSheet(
            santri = freshSantri,
            canManage = canApprove,
            viewModel = viewModel,
            onQuickPos = {
                selectedSantriDetail = null
                onQuickPos(freshSantri)
            },
            onEdit = {
                selectedSantriDetail = null
                editingSantri = freshSantri
            },
            onDismiss = { selectedSantriDetail = null }
        )
    }

    if (showCreateDialog) {
        SantriFormDialog(
            initial = null,
            onSave = {
                viewModel.saveSantri(it)
                showCreateDialog = false
            },
            onDismiss = { showCreateDialog = false }
        )
    }

    editingSantri?.let { s ->
        SantriFormDialog(
            initial = s,
            onSave = {
                viewModel.saveSantri(it)
                editingSantri = null
            },
            onDismiss = { editingSantri = null }
        )
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun SantriDetailSheet(
    santri: SantriEntity,
    canManage: Boolean,
    viewModel: MainViewModel,
    onQuickPos: () -> Unit,
    onEdit: () -> Unit,
    onDismiss: () -> Unit
) {
    val context = LocalContext.current
    val transactions by viewModel.observeSantriTransactions(santri.id).collectAsState(initial = emptyList())
    val approvalHistory by viewModel.observeApprovalHistory(santri.id).collectAsState(initial = emptyList())

    var showApproveDialog by remember { mutableStateOf(false) }
    var showBlockDialog by remember { mutableStateOf(false) }

    ModalBottomSheet(onDismissRequest = onDismiss) {
        LazyColumn(
            modifier = Modifier
                .fillMaxWidth()
                .heightIn(max = 600.dp)
                .padding(horizontal = 16.dp),
            contentPadding = PaddingValues(bottom = 28.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            item {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text(santri.nama, style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.Bold))
                        Text(
                            "${santri.nomorInduk} • ${santri.kelasKamar}",
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                    StatusBadge(
                        text = Formatters.statusHutangLabel(santri.statusHutang),
                        containerColor = when (santri.statusHutang) {
                            "diizinkan" -> EmeraldLightContainer
                            "diblokir" -> DebtContainer
                            else -> AmberContainer
                        },
                        contentColor = when (santri.statusHutang) {
                            "diizinkan" -> EmeraldOnContainer
                            "diblokir" -> DebtOnContainer
                            else -> AmberOnContainer
                        }
                    )
                }
            }

            item {
                Surface(
                    shape = RoundedCornerShape(16.dp),
                    color = if (santri.isDebt) DebtContainer else EmeraldLightContainer,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        Text(
                            text = if (santri.isDebt) "Total Hutang Saat Ini" else "Saldo Deposit Tersedia",
                            style = MaterialTheme.typography.labelMedium,
                            color = if (santri.isDebt) DebtOnContainer else EmeraldOnContainer
                        )
                        Text(
                            text = Formatters.rupiahPlain(if (santri.isDebt) santri.currentDebt else santri.saldo),
                            style = MaterialTheme.typography.headlineSmall.copy(fontWeight = FontWeight.Bold),
                            color = if (santri.isDebt) DebtRed else EmeraldDark
                        )
                        Text(
                            text = "Wali: ${santri.namaOrangTua} (${santri.noHpOrangTua}) • Batas Hutang: ${Formatters.rupiahPlain(santri.batasHutang)}",
                            style = MaterialTheme.typography.bodySmall,
                            color = if (santri.isDebt) DebtOnContainer else EmeraldOnContainer
                        )
                    }
                }
            }

            item {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    Button(
                        onClick = onQuickPos,
                        modifier = Modifier.weight(1f)
                    ) {
                        Icon(Icons.Rounded.PointOfSale, contentDescription = null, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(6.dp))
                        Text("Transaksi")
                    }
                    if (santri.isDebt) {
                        FilledTonalButton(
                            onClick = { viewModel.sendDebtWhatsApp(context, santri, useFonnteApi = false) },
                            modifier = Modifier.weight(1f)
                        ) {
                            Icon(Icons.Rounded.Chat, contentDescription = null, modifier = Modifier.size(18.dp))
                            Spacer(Modifier.width(6.dp))
                            Text("Tagih WA")
                        }
                    }
                    if (canManage) {
                        IconButton(onClick = onEdit) {
                            Icon(Icons.Rounded.Edit, contentDescription = "Edit Santri")
                        }
                    }
                }
            }

            if (canManage) {
                item {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(8.dp)
                    ) {
                        OutlinedButton(
                            onClick = { showApproveDialog = true },
                            modifier = Modifier.weight(1f)
                        ) {
                            Text(if (santri.statusHutang == "diizinkan") "Ubah Limit Hutang" else "Setujui Hutang")
                        }
                        if (santri.statusHutang != "diblokir") {
                            OutlinedButton(
                                onClick = { showBlockDialog = true },
                                colors = ButtonDefaults.outlinedButtonColors(contentColor = DebtRed),
                                modifier = Modifier.weight(1f)
                            ) {
                                Text("Blokir Hutang")
                            }
                        }
                    }
                }
            }

            if (approvalHistory.isNotEmpty()) {
                item {
                    Text(
                        "Riwayat Approval (${approvalHistory.size})",
                        style = MaterialTheme.typography.titleSmall.copy(fontWeight = FontWeight.Bold)
                    )
                }
                items(approvalHistory.take(5)) { h ->
                    Surface(
                        shape = RoundedCornerShape(10.dp),
                        color = MaterialTheme.colorScheme.surfaceVariant,
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(modifier = Modifier.padding(10.dp)) {
                            Text(
                                "${h.actionType.uppercase()} • ${h.statusBefore} -> ${h.statusAfter}",
                                style = MaterialTheme.typography.labelMedium
                            )
                            Text(
                                "Limit: ${Formatters.rupiahPlain(h.batasHutangBefore)} -> ${Formatters.rupiahPlain(h.batasHutangAfter)} • ${h.keterangan ?: ""}",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                    }
                }
            }

            item {
                Text(
                    "Riwayat Transaksi (${transactions.size})",
                    style = MaterialTheme.typography.titleSmall.copy(fontWeight = FontWeight.Bold)
                )
            }

            items(transactions.take(25), key = { it.transaction.id }) { trx ->
                TransactionItemRow(
                    item = trx,
                    onClick = { viewModel.openReceipt(trx) }
                )
            }
        }
    }

    if (showApproveDialog) {
        var limitText by remember { mutableStateOf(santri.batasHutang.toInt().toString()) }
        var noteText by remember { mutableStateOf("") }
        AlertDialog(
            onDismissRequest = { showApproveDialog = false },
            title = { Text("Persetujuan & Limit Hutang") },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    OutlinedTextField(
                        value = limitText,
                        onValueChange = { v -> limitText = v.filter { it.isDigit() } },
                        label = { Text("Batas Hutang (Rp)") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        singleLine = true
                    )
                    OutlinedTextField(
                        value = noteText,
                        onValueChange = { noteText = it },
                        label = { Text("Keterangan") },
                        singleLine = true
                    )
                }
            },
            confirmButton = {
                Button(onClick = {
                    viewModel.approveSantri(santri.id, limitText.toDoubleOrNull() ?: 0.0, noteText)
                    showApproveDialog = false
                }) { Text("Simpan") }
            },
            dismissButton = {
                TextButton(onClick = { showApproveDialog = false }) { Text("Batal") }
            }
        )
    }

    if (showBlockDialog) {
        var reason by remember { mutableStateOf("") }
        AlertDialog(
            onDismissRequest = { showBlockDialog = false },
            title = { Text("Blokir Izin Hutang") },
            text = {
                OutlinedTextField(
                    value = reason,
                    onValueChange = { reason = it },
                    label = { Text("Alasan pemblokiran") }
                )
            },
            confirmButton = {
                Button(
                    onClick = {
                        viewModel.blockSantri(santri.id, reason)
                        showBlockDialog = false
                    },
                    colors = ButtonDefaults.buttonColors(containerColor = DebtRed)
                ) { Text("Blokir") }
            },
            dismissButton = {
                TextButton(onClick = { showBlockDialog = false }) { Text("Batal") }
            }
        )
    }
}

@Composable
private fun SantriFormDialog(
    initial: SantriEntity?,
    onSave: (SantriEntity) -> Unit,
    onDismiss: () -> Unit
) {
    var nomorInduk by remember { mutableStateOf(initial?.nomorInduk ?: "") }
    var nama by remember { mutableStateOf(initial?.nama ?: "") }
    var kelas by remember { mutableStateOf(initial?.kelasKamar ?: "") }
    var ortu by remember { mutableStateOf(initial?.namaOrangTua ?: "") }
    var hp by remember { mutableStateOf(initial?.noHpOrangTua ?: "") }
    var batas by remember { mutableStateOf((initial?.batasHutang ?: 100000.0).toInt().toString()) }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text(if (initial == null) "Tambah Santri Baru" else "Edit Data Santri") },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                OutlinedTextField(value = nomorInduk, onValueChange = { nomorInduk = it }, label = { Text("Nomor Induk") }, singleLine = true)
                OutlinedTextField(value = nama, onValueChange = { nama = it }, label = { Text("Nama Santri") }, singleLine = true)
                OutlinedTextField(value = kelas, onValueChange = { kelas = it }, label = { Text("Kelas / Kamar") }, singleLine = true)
                OutlinedTextField(value = ortu, onValueChange = { ortu = it }, label = { Text("Nama Orang Tua") }, singleLine = true)
                OutlinedTextField(
                    value = hp,
                    onValueChange = { hp = it },
                    label = { Text("No HP Orang Tua") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                    singleLine = true
                )
                OutlinedTextField(
                    value = batas,
                    onValueChange = { v -> batas = v.filter { it.isDigit() } },
                    label = { Text("Batas Hutang (Rp)") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    singleLine = true
                )
            }
        },
        confirmButton = {
            Button(
                onClick = {
                    val entity = (initial ?: SantriEntity(
                        nomorInduk = "",
                        nama = "",
                        kelasKamar = "",
                        namaOrangTua = "",
                        noHpOrangTua = ""
                    )).copy(
                        nomorInduk = nomorInduk.trim(),
                        nama = nama.trim(),
                        kelasKamar = kelas.trim(),
                        namaOrangTua = ortu.trim(),
                        noHpOrangTua = hp.trim(),
                        batasHutang = batas.toDoubleOrNull() ?: 0.0
                    )
                    onSave(entity)
                },
                enabled = nomorInduk.isNotBlank() && nama.isNotBlank() && kelas.isNotBlank()
            ) { Text("Simpan") }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Batal") }
        }
    )
}
