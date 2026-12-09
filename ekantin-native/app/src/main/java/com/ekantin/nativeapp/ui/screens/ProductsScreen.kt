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
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import com.ekantin.nativeapp.data.local.ProductEntity
import com.ekantin.nativeapp.ui.components.StatusBadge
import com.ekantin.nativeapp.ui.theme.*
import com.ekantin.nativeapp.ui.viewmodel.MainViewModel
import com.ekantin.nativeapp.util.Formatters

@Composable
fun ProductsScreen(viewModel: MainViewModel) {
    val user by viewModel.currentUser.collectAsState()
    val products by viewModel.products.collectAsState()
    val canManage = user?.role in setOf("admin", "pengurus")

    var query by remember { mutableStateOf("") }
    var selectedCategory by remember { mutableStateOf("Semua") }
    var editingProduct by remember { mutableStateOf<ProductEntity?>(null) }
    var showAddDialog by remember { mutableStateOf(false) }

    val categories = remember(products) {
        listOf("Semua") + products.mapNotNull { it.kategori?.trim()?.takeIf { c -> c.isNotEmpty() } }.distinct().sorted()
    }

    val filtered = remember(products, query, selectedCategory) {
        products.filter { p ->
            val matchCat = selectedCategory == "Semua" || p.kategori.equals(selectedCategory, ignoreCase = true)
            val matchQuery = query.isBlank() ||
                p.namaProduk.contains(query, ignoreCase = true) ||
                p.kodeProduk.contains(query, ignoreCase = true)
            matchCat && matchQuery
        }
    }

    Box(modifier = Modifier.fillMaxSize()) {
        Column(modifier = Modifier.fillMaxSize()) {
            OutlinedTextField(
                value = query,
                onValueChange = { query = it },
                placeholder = { Text("Cari produk...") },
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
                items(categories) { cat ->
                    FilterChip(
                        selected = selectedCategory == cat,
                        onClick = { selectedCategory = cat },
                        label = { Text(cat) },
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
                contentPadding = PaddingValues(start = 16.dp, end = 16.dp, top = 6.dp, bottom = 84.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                items(filtered, key = { it.id }) { p ->
                    Surface(
                        onClick = { if (canManage) editingProduct = p },
                        shape = RoundedCornerShape(16.dp),
                        color = MaterialTheme.colorScheme.surface,
                        shadowElevation = 0.5.dp
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(horizontal = 14.dp, vertical = 12.dp),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(12.dp)
                        ) {
                            Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                                Text(p.namaProduk, style = MaterialTheme.typography.titleSmall.copy(fontWeight = FontWeight.SemiBold))
                                Row(horizontalArrangement = Arrangement.spacedBy(6.dp), verticalAlignment = Alignment.CenterVertically) {
                                    Text(
                                        p.kategori ?: "Umum",
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant
                                    )
                                    Text("•", color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    Text(
                                        "Stok ${p.stok}",
                                        style = MaterialTheme.typography.bodySmall,
                                        color = when {
                                            p.stok <= 0 -> DebtRed
                                            p.stok <= 10 -> AmberAccent
                                            else -> MaterialTheme.colorScheme.onSurfaceVariant
                                        }
                                    )
                                    if (!p.isActive) {
                                        StatusBadge("Nonaktif", DebtSoft, DebtRed)
                                    }
                                }
                            }
                            Column(horizontalAlignment = Alignment.End, verticalArrangement = Arrangement.spacedBy(4.dp)) {
                                Text(
                                    Formatters.rupiahPlain(p.harga),
                                    style = MaterialTheme.typography.titleSmall.copy(
                                        fontWeight = FontWeight.Bold,
                                        fontFeatureSettings = "tnum"
                                    ),
                                    color = MaterialTheme.colorScheme.primary
                                )
                                if (canManage) {
                                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                                        Surface(
                                            onClick = { viewModel.adjustProductStock(p, -1) },
                                            shape = RoundedCornerShape(8.dp),
                                            color = MaterialTheme.colorScheme.surfaceVariant,
                                            modifier = Modifier.size(28.dp)
                                        ) {
                                            Box(contentAlignment = Alignment.Center) {
                                                Icon(Icons.Rounded.Remove, contentDescription = null, modifier = Modifier.size(16.dp))
                                            }
                                        }
                                        Surface(
                                            onClick = { viewModel.adjustProductStock(p, 1) },
                                            shape = RoundedCornerShape(8.dp),
                                            color = EmeraldSoft,
                                            modifier = Modifier.size(28.dp)
                                        ) {
                                            Box(contentAlignment = Alignment.Center) {
                                                Icon(Icons.Rounded.Add, contentDescription = null, tint = EmeraldPrimary, modifier = Modifier.size(16.dp))
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        if (canManage) {
            FloatingActionButton(
                onClick = { showAddDialog = true },
                containerColor = MaterialTheme.colorScheme.primary,
                contentColor = Color.White,
                modifier = Modifier
                    .align(Alignment.BottomEnd)
                    .padding(16.dp)
            ) {
                Icon(Icons.Rounded.Add, contentDescription = "Tambah Produk")
            }
        }
    }

    if (showAddDialog) {
        ProductFormDialog(
            initial = null,
            onSave = {
                viewModel.saveProduct(it)
                showAddDialog = false
            },
            onDelete = {},
            onDismiss = { showAddDialog = false }
        )
    }

    editingProduct?.let { p ->
        ProductFormDialog(
            initial = p,
            onSave = {
                viewModel.saveProduct(it)
                editingProduct = null
            },
            onDelete = {
                viewModel.deleteProduct(p.id)
                editingProduct = null
            },
            onDismiss = { editingProduct = null }
        )
    }
}

@Composable
private fun ProductFormDialog(
    initial: ProductEntity?,
    onSave: (ProductEntity) -> Unit,
    onDelete: () -> Unit,
    onDismiss: () -> Unit
) {
    var kode by remember { mutableStateOf(initial?.kodeProduk ?: "") }
    var nama by remember { mutableStateOf(initial?.namaProduk ?: "") }
    var harga by remember { mutableStateOf(initial?.harga?.toInt()?.toString() ?: "") }
    var stok by remember { mutableStateOf(initial?.stok?.toString() ?: "0") }
    var kategori by remember { mutableStateOf(initial?.kategori ?: "Makanan") }
    var active by remember { mutableStateOf(initial?.isActive ?: true) }
    var confirmDelete by remember { mutableStateOf(false) }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text(if (initial == null) "Tambah Produk" else "Edit Produk") },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                OutlinedTextField(value = kode, onValueChange = { kode = it }, label = { Text("Kode Produk") }, singleLine = true)
                OutlinedTextField(value = nama, onValueChange = { nama = it }, label = { Text("Nama Produk") }, singleLine = true)
                OutlinedTextField(
                    value = harga,
                    onValueChange = { v -> harga = v.filter { it.isDigit() } },
                    label = { Text("Harga (Rp)") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    singleLine = true
                )
                OutlinedTextField(
                    value = stok,
                    onValueChange = { v -> stok = v.filter { it.isDigit() } },
                    label = { Text("Stok") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    singleLine = true
                )
                OutlinedTextField(value = kategori, onValueChange = { kategori = it }, label = { Text("Kategori") }, singleLine = true)
                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.SpaceBetween, modifier = Modifier.fillMaxWidth()) {
                    Text("Produk Aktif")
                    Switch(checked = active, onCheckedChange = { active = it })
                }
                if (initial != null) {
                    TextButton(
                        onClick = { confirmDelete = true },
                        colors = ButtonDefaults.textButtonColors(contentColor = DebtRed),
                        modifier = Modifier.align(Alignment.End)
                    ) {
                        Icon(Icons.Rounded.DeleteOutline, contentDescription = null, modifier = Modifier.size(16.dp))
                        Spacer(Modifier.width(4.dp))
                        Text("Hapus Produk")
                    }
                }
            }
        },
        confirmButton = {
            Button(
                onClick = {
                    val entity = (initial ?: ProductEntity(kodeProduk = "", namaProduk = "", harga = 0.0)).copy(
                        kodeProduk = kode.trim(),
                        namaProduk = nama.trim(),
                        harga = harga.toDoubleOrNull() ?: 0.0,
                        stok = stok.toIntOrNull() ?: 0,
                        kategori = kategori.trim().ifBlank { null },
                        isActive = active
                    )
                    onSave(entity)
                },
                enabled = kode.isNotBlank() && nama.isNotBlank() && (harga.toDoubleOrNull() ?: 0.0) > 0
            ) { Text("Simpan") }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Batal") }
        }
    )

    if (confirmDelete) {
        AlertDialog(
            onDismissRequest = { confirmDelete = false },
            title = { Text("Hapus Produk?") },
            text = { Text("Produk ${initial?.namaProduk} akan dihapus dari katalog.") },
            confirmButton = {
                Button(
                    onClick = {
                        confirmDelete = false
                        onDelete()
                    },
                    colors = ButtonDefaults.buttonColors(containerColor = DebtRed)
                ) { Text("Hapus") }
            },
            dismissButton = {
                TextButton(onClick = { confirmDelete = false }) { Text("Batal") }
            }
        )
    }
}
