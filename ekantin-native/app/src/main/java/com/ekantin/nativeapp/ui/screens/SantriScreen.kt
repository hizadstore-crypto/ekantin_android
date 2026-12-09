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
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import com.ekantin.nativeapp.data.local.SantriEntity
import com.ekantin.nativeapp.ui.components.SantriCompactCard
import com.ekantin.nativeapp.ui.components.SegmentedPillBar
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

    var segment by remember { mutableIntStateOf(0) }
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
                    "Pending" -> s.statusHutang == "belum_diizinkan"
                    else -> true
                }
            }
            matchQuery && matchSegment
        }
    }

    Box(modifier = Modifier.fillMaxSize()) {
        Column(modifier = Modifier.fillMaxSize()) {
            if (canApprove) {
                val pendingCount = santriList.count { it.statusHutang == "belum_diizinkan" }
                SegmentedPillBar(
                    options = listOf("Semua Santri", "Approval ($pendingCount)"),
                    selectedIndex = segment,
                    onSelect = { segment = it },
                    modifier = Modifier.padding(horizontal = 16.dp, vertical = 6.dp)
                )
            }

            OutlinedTextField(
                value = searchQuery,
                onValueChange = { searchQuery = it },
                placeholder = { Text("Cari nama santri atau kamar...") },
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

            if (segment == 0) {
                LazyRow(
                    contentPadding = PaddingValues(horizontal = 16.dp, vertical = 4.dp),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    items(listOf("Semua", "Saldo +", "Berhutang", "Limit >=80%", "Pending")) { mode ->
                        FilterChip(
                            selected = filterMode == mode,
                            onClick = { filterMode = mode },
                            label = { Text(mode) },
                            border = null,
                            colors = FilterChipDefaults.filterChipColors(
                                containerColor = MaterialTheme.colorScheme.surface,
                                selectedContainerColor = EmeraldSoft,
                                selectedLabelColor = EmeraldDeep
                            )
                        )
                    }
                }
            }

            LazyColumn(
                contentPadding = PaddingValues(start = 16.dp, end = 16.dp, top = 6.dp, bottom = 84.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp)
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
                containerColor = MaterialTheme.colorScheme.primary,
                contentColor = Color.White,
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
            onDeleted = { selectedSantriDetail = null },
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
    onDeleted: () -> Unit,
    onDismiss: () -> Unit
) {
    val context = LocalContext.current
    val settings by viewModel.settingsMap.collectAsState()
    val transactions by viewModel.observeSantriTransactions(santri.id).collectAsState(initial = emptyList())
    val approvalHistory by viewModel.observeApprovalHistory(santri.id).collectAsState(initial = emptyList())

    val isFonnteReady = settings["whatsapp_status"] == "active" && !settings["whatsapp_token"].isNullOrBlank()
    var showApproveDialog by remember { mutableStateOf(false) }
    var showBlockDialog by remember { mutableStateOf(false) }
    var showDeleteConfirm by remember { mutableStateOf(false) }
    var showWaPicker by remember { mutableStateOf(false) }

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
                            "diizinkan" -> EmeraldSoft
                            "diblokir" -> DebtSoft
                            else -> AmberSoft
                        },
                        contentColor = when (santri.statusHutang) {
                            "diizinkan" -> EmeraldDeep
                            "diblokir" -> DebtRed
                            else -> AmberOnContainer
                        }
                    )
                }
            }

            item {
                Surface(
                    shape = RoundedCornerShape(18.dp),
                    color = MaterialTheme.colorScheme.surfaceVariant,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Text(
                            text = if (santri.isDebt) "Total Hutang" else "Saldo Tersedia",
                            style = MaterialTheme.typography.labelMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        Text(
                            text = Formatters.rupiahPlain(if (santri.isDebt) santri.currentDebt else santri.saldo),
                            style = MaterialTheme.typography.headlineSmall.copy(
                                fontWeight = FontWeight.Bold,
                                fontFeatureSettings = "tnum"
                            ),
                            color = if (santri.isDebt) DebtRed else EmeraldPrimary
                        )

                        if (santri.statusHutang == "diizinkan" && santri.batasHutang > 0) {
                            val progress = (santri.debtPercentage / 100f).coerceIn(0f, 1f)
                            val barColor = if (santri.debtPercentage >= 80f) DebtRed else EmeraldPrimary
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween
                            ) {
                                Text(
                                    "Limit Hutang: ${Formatters.rupiahPlain(santri.batasHutang)}",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                                Text(
                                    "${santri.debtPercentage.toInt()}%",
                                    style = MaterialTheme.typography.labelMedium,
                                    color = barColor
                                )
                            }
                            LinearProgressIndicator(
                                progress = { progress },
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .height(6.dp)
                                    .clip(RoundedCornerShape(3.dp)),
                                color = barColor,
                                trackColor = MaterialTheme.colorScheme.surface
                            )
                        }

                        Text(
                            text = "Wali: ${santri.namaOrangTua} (${santri.noHpOrangTua})",
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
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
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.weight(1f)
                    ) {
                        Icon(Icons.Rounded.PointOfSale, contentDescription = null, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(6.dp))
                        Text("Kasir")
                    }
                    if (santri.isDebt) {
                        FilledTonalButton(
                            onClick = {
                                if (isFonnteReady) {
                                    showWaPicker = true
                                } else {
                                    viewModel.sendDebtWhatsApp(context, santri, useFonnteApi = false)
                                }
                            },
                            shape = RoundedCornerShape(12.dp),
                            modifier = Modifier.weight(1f)
                        ) {
                            Icon(Icons.Rounded.Chat, contentDescription = null, modifier = Modifier.size(18.dp))
                            Spacer(Modifier.width(6.dp))
                            Text("Tagih WA")
                        }
                    }
                    if (canManage) {
                        FilledTonalIconButton(onClick = onEdit) {
                            Icon(Icons.Rounded.Edit, contentDescription = "Edit Santri")
                        }
                        FilledTonalIconButton(onClick = { showDeleteConfirm = true }) {
                            Icon(Icons.Rounded.DeleteOutline, contentDescription = "Hapus Santri", tint = DebtRed)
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
                            shape = RoundedCornerShape(12.dp),
                            contentPadding = PaddingValues(horizontal = 8.dp, vertical = 8.dp),
                            modifier = Modifier.weight(1f)
                        ) {
                            Text(
                                text = if (santri.statusHutang == "diizinkan") "Ubah Limit" else "Setujui",
                                maxLines = 1
                            )
                        }
                        if (santri.statusHutang != "diblokir") {
                            OutlinedButton(
                                onClick = { showBlockDialog = true },
                                shape = RoundedCornerShape(12.dp),
                                contentPadding = PaddingValues(horizontal = 8.dp, vertical = 8.dp),
                                colors = ButtonDefaults.outlinedButtonColors(contentColor = DebtRed),
                                modifier = Modifier.weight(1f)
                            ) {
                                Text("Blokir", maxLines = 1)
                            }
                        }
                        OutlinedButton(
                            onClick = { viewModel.recalculateSantriSaldo(santri.id) },
                            shape = RoundedCornerShape(12.dp),
                            contentPadding = PaddingValues(horizontal = 8.dp, vertical = 8.dp),
                            modifier = Modifier.weight(1f)
                        ) {
                            Text("Hitung Ulang", maxLines = 1)
                        }
                    }
                }
            }

            if (approvalHistory.isNotEmpty()) {
                item {
                    Text(
                        "Riwayat Approval",
                        style = MaterialTheme.typography.titleSmall.copy(fontWeight = FontWeight.Bold)
                    )
                }
                items(approvalHistory.take(4)) { h ->
                    Surface(
                        shape = RoundedCornerShape(12.dp),
                        color = MaterialTheme.colorScheme.surfaceVariant,
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(modifier = Modifier.padding(10.dp)) {
                            Text(
                                "${h.actionType.uppercase()} • ${h.statusBefore} -> ${h.statusAfter}",
                                style = MaterialTheme.typography.labelMedium
                            )
                            Text(
                                "Limit: ${Formatters.rupiahPlain(h.batasHutangBefore)} -> ${Formatters.rupiahPlain(h.batasHutangAfter)}",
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

            items(transactions.take(20), key = { it.transaction.id }) { trx ->
                TransactionItemRow(
                    item = trx,
                    onClick = { viewModel.openReceipt(trx) }
                )
            }
        }
    }

    if (showWaPicker) {
        AlertDialog(
            onDismissRequest = { showWaPicker = false },
            title = { Text("Kirim Pengingat Hutang") },
            text = { Text("Pilih metode pengiriman ke ${santri.noHpOrangTua}:") },
            confirmButton = {
                Button(onClick = {
                    showWaPicker = false
                    viewModel.sendDebtWhatsApp(context, santri, useFonnteApi = true)
                }) { Text("Kirim Otomatis (Fonnte)") }
            },
            dismissButton = {
                TextButton(onClick = {
                    showWaPicker = false
                    viewModel.sendDebtWhatsApp(context, santri, useFonnteApi = false)
                }) { Text("Buka WhatsApp") }
            }
        )
    }

    if (showApproveDialog) {
        var limitText by remember { mutableStateOf(santri.batasHutang.toInt().toString()) }
        var noteText by remember { mutableStateOf("") }
        AlertDialog(
            onDismissRequest = { showApproveDialog = false },
            title = { Text("Limit Hutang") },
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
            title = { Text("Blokir Hutang") },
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

    if (showDeleteConfirm) {
        AlertDialog(
            onDismissRequest = { showDeleteConfirm = false },
            title = { Text("Nonaktifkan Santri?") },
            text = { Text("${santri.nama} akan dinonaktifkan dari daftar aktif.") },
            confirmButton = {
                Button(
                    onClick = {
                        showDeleteConfirm = false
                        viewModel.deleteSantri(santri.id)
                        onDeleted()
                    },
                    colors = ButtonDefaults.buttonColors(containerColor = DebtRed)
                ) { Text("Ya, Nonaktifkan") }
            },
            dismissButton = {
                TextButton(onClick = { showDeleteConfirm = false }) { Text("Batal") }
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
        title = { Text(if (initial == null) "Tambah Santri" else "Edit Santri") },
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
