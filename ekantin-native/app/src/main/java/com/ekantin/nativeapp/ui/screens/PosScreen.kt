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
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import com.ekantin.nativeapp.data.local.ProductEntity
import com.ekantin.nativeapp.data.local.SantriEntity
import com.ekantin.nativeapp.ui.theme.*
import com.ekantin.nativeapp.ui.viewmodel.MainViewModel
import com.ekantin.nativeapp.util.Formatters

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PosScreen(viewModel: MainViewModel) {
    val santriList by viewModel.santriList.collectAsState()
    val selectedSantri by viewModel.selectedSantri.collectAsState()
    val products by viewModel.products.collectAsState()
    val cartItems by viewModel.cartItems.collectAsState()
    val paymentMethod by viewModel.paymentMethod.collectAsState()

    var selectedTab by remember { mutableIntStateOf(0) } // 0 POS, 1 Deposit, 2 Bayar Hutang, 3 Tarik Saldo
    var showSantriPicker by remember { mutableStateOf(false) }
    var showCartSheet by remember { mutableStateOf(false) }
    var showManualItemDialog by remember { mutableStateOf(false) }
    var productSearch by remember { mutableStateOf("") }
    var selectedCategory by remember { mutableStateOf("Semua") }

    // Form states for non-POS tabs
    var amountInput by remember { mutableStateOf("") }
    var noteInput by remember { mutableStateOf("") }

    val activeProducts = remember(products) { products.filter { it.isActive } }
    val categories = remember(activeProducts) {
        listOf("Semua") + activeProducts.mapNotNull { it.kategori?.trim()?.takeIf { c -> c.isNotEmpty() } }.distinct().sorted()
    }
    val filteredProducts = remember(activeProducts, productSearch, selectedCategory) {
        activeProducts.filter { p ->
            val matchCat = selectedCategory == "Semua" || p.kategori.equals(selectedCategory, ignoreCase = true)
            val matchQuery = productSearch.isBlank() ||
                p.namaProduk.contains(productSearch, ignoreCase = true) ||
                p.kodeProduk.contains(productSearch, ignoreCase = true)
            matchCat && matchQuery
        }
    }

    val cartTotal = remember(cartItems) { cartItems.sumOf { it.subtotal } }
    val cartQtyTotal = remember(cartItems) { cartItems.sumOf { it.quantity } }

    Column(modifier = Modifier.fillMaxSize()) {
        // Santri Selection Header Card
        Surface(
            onClick = { showSantriPicker = true },
            shape = RoundedCornerShape(18.dp),
            color = if (selectedSantri != null) MaterialTheme.colorScheme.primaryContainer else MaterialTheme.colorScheme.surfaceVariant,
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp, vertical = 8.dp)
        ) {
            Row(
                modifier = Modifier.padding(14.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                Icon(
                    imageVector = Icons.Rounded.PersonSearch,
                    contentDescription = null,
                    tint = if (selectedSantri != null) MaterialTheme.colorScheme.onPrimaryContainer else MaterialTheme.colorScheme.onSurfaceVariant
                )
                Column(modifier = Modifier.weight(1f)) {
                    if (selectedSantri == null) {
                        Text("Pilih Santri Terlebih Dahulu", style = MaterialTheme.typography.titleSmall)
                        Text("Ketuk untuk cari nama / nomor induk", style = MaterialTheme.typography.bodySmall)
                    } else {
                        val s = selectedSantri!!
                        Text(
                            text = "${s.nama} (${s.nomorInduk})",
                            style = MaterialTheme.typography.titleSmall.copy(fontWeight = FontWeight.Bold)
                        )
                        val saldoText = if (s.isDebt) {
                            "Hutang: ${Formatters.rupiahPlain(s.currentDebt)} / Limit ${Formatters.rupiahPlain(s.batasHutang)}"
                        } else {
                            "Saldo: ${Formatters.rupiahPlain(s.saldo)}"
                        }
                        Text(
                            text = "${s.kelasKamar} • $saldoText",
                            style = MaterialTheme.typography.bodySmall,
                            color = if (s.isDebt) DebtRed else EmeraldDark
                        )
                    }
                }
                Icon(Icons.Rounded.SwapHoriz, contentDescription = null)
            }
        }

        // Mode Tabs
        ScrollableTabRow(
            selectedTabIndex = selectedTab,
            edgePadding = 16.dp,
            divider = {}
        ) {
            listOf("Belanja POS", "Setor Saldo", "Bayar Hutang", "Tarik Saldo").forEachIndexed { idx, title ->
                Tab(
                    selected = selectedTab == idx,
                    onClick = { selectedTab = idx },
                    text = { Text(title, maxLines = 1) }
                )
            }
        }

        when (selectedTab) {
            0 -> {
                // POS Catalog
                Box(modifier = Modifier.weight(1f)) {
                    Column(modifier = Modifier.fillMaxSize()) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(horizontal = 16.dp, vertical = 8.dp),
                            horizontalArrangement = Arrangement.spacedBy(8.dp),
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            OutlinedTextField(
                                value = productSearch,
                                onValueChange = { productSearch = it },
                                placeholder = { Text("Cari produk / kode...") },
                                leadingIcon = { Icon(Icons.Rounded.Search, contentDescription = null) },
                                singleLine = true,
                                shape = RoundedCornerShape(14.dp),
                                modifier = Modifier.weight(1f)
                            )
                            FilledTonalIconButton(
                                onClick = { showManualItemDialog = true },
                                modifier = Modifier.size(52.dp)
                            ) {
                                Icon(Icons.Rounded.AddShoppingCart, contentDescription = "Item Manual")
                            }
                        }

                        LazyRow(
                            contentPadding = PaddingValues(horizontal = 16.dp),
                            horizontalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            items(categories) { cat ->
                                FilterChip(
                                    selected = selectedCategory == cat,
                                    onClick = { selectedCategory = cat },
                                    label = { Text(cat) }
                                )
                            }
                        }

                        LazyColumn(
                            contentPadding = PaddingValues(
                                start = 16.dp,
                                end = 16.dp,
                                top = 8.dp,
                                bottom = if (cartItems.isNotEmpty()) 96.dp else 16.dp
                            ),
                            verticalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            items(filteredProducts, key = { it.id }) { product ->
                                val qtyInCart = cartItems.find { it.product?.id == product.id }?.quantity ?: 0
                                PosProductCard(
                                    product = product,
                                    qtyInCart = qtyInCart,
                                    onAdd = { viewModel.addProductToCart(product) }
                                )
                            }
                        }
                    }

                    // Bottom Cart Summary Bar
                    if (cartItems.isNotEmpty()) {
                        Surface(
                            onClick = { showCartSheet = true },
                            shape = RoundedCornerShape(18.dp),
                            color = MaterialTheme.colorScheme.primary,
                            shadowElevation = 6.dp,
                            modifier = Modifier
                                .align(Alignment.BottomCenter)
                                .fillMaxWidth()
                                .padding(16.dp)
                        ) {
                            Row(
                                modifier = Modifier.padding(horizontal = 18.dp, vertical = 14.dp),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.SpaceBetween
                            ) {
                                Row(
                                    verticalAlignment = Alignment.CenterVertically,
                                    horizontalArrangement = Arrangement.spacedBy(10.dp)
                                ) {
                                    Badge(
                                        containerColor = MaterialTheme.colorScheme.onPrimary,
                                        contentColor = MaterialTheme.colorScheme.primary
                                    ) {
                                        Text("$cartQtyTotal")
                                    }
                                    Column {
                                        Text(
                                            text = Formatters.rupiahPlain(cartTotal),
                                            style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold),
                                            color = MaterialTheme.colorScheme.onPrimary
                                        )
                                        Text(
                                            text = "Metode: ${paymentMethod.uppercase()}",
                                            style = MaterialTheme.typography.bodySmall,
                                            color = MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.85f)
                                        )
                                    }
                                }
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Text(
                                        text = "Bayar",
                                        style = MaterialTheme.typography.labelLarge,
                                        color = MaterialTheme.colorScheme.onPrimary
                                    )
                                    Icon(
                                        Icons.Rounded.ChevronRight,
                                        contentDescription = null,
                                        tint = MaterialTheme.colorScheme.onPrimary
                                    )
                                }
                            }
                        }
                    }
                }
            }

            else -> {
                // Quick Financial Operation Form (Deposit / Bayar Hutang / Tarik Saldo)
                val actionTitle = when (selectedTab) {
                    1 -> "Setor Saldo (Deposit)"
                    2 -> "Pembayaran Hutang Santri"
                    else -> "Penarikan Saldo Tunai"
                }
                val quickAmounts = listOf(10000, 20000, 50000, 100000, 150000, 200000)

                LazyColumn(
                    modifier = Modifier.fillMaxSize(),
                    contentPadding = PaddingValues(16.dp),
                    verticalArrangement = Arrangement.spacedBy(14.dp)
                ) {
                    item {
                        Surface(
                            shape = RoundedCornerShape(18.dp),
                            color = MaterialTheme.colorScheme.surface,
                            border = androidx.compose.foundation.BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.6f))
                        ) {
                            Column(
                                modifier = Modifier.padding(16.dp),
                                verticalArrangement = Arrangement.spacedBy(14.dp)
                            ) {
                                Text(actionTitle, style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))

                                if (selectedTab == 2 && selectedSantri != null && selectedSantri!!.isDebt) {
                                    OutlinedButton(
                                        onClick = { amountInput = selectedSantri!!.currentDebt.toInt().toString() },
                                        modifier = Modifier.fillMaxWidth()
                                    ) {
                                        Text("Lunasi Semua Hutang (${Formatters.rupiahPlain(selectedSantri!!.currentDebt)})")
                                    }
                                }

                                OutlinedTextField(
                                    value = amountInput,
                                    onValueChange = { v -> amountInput = v.filter { it.isDigit() } },
                                    label = { Text("Nominal (Rp)") },
                                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                                    singleLine = true,
                                    shape = RoundedCornerShape(14.dp),
                                    modifier = Modifier.fillMaxWidth()
                                )

                                LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                    items(quickAmounts) { nominal ->
                                        AssistChip(
                                            onClick = { amountInput = nominal.toString() },
                                            label = { Text(Formatters.rupiahPlain(nominal.toDouble())) }
                                        )
                                    }
                                }

                                OutlinedTextField(
                                    value = noteInput,
                                    onValueChange = { noteInput = it },
                                    label = { Text("Keterangan (Opsional)") },
                                    singleLine = true,
                                    shape = RoundedCornerShape(14.dp),
                                    modifier = Modifier.fillMaxWidth()
                                )

                                Button(
                                    onClick = {
                                        val amt = amountInput.toDoubleOrNull() ?: 0.0
                                        when (selectedTab) {
                                            1 -> viewModel.submitDeposit(amt, noteInput)
                                            2 -> viewModel.submitDebtPayment(amt, noteInput)
                                            3 -> viewModel.submitWithdrawal(amt, noteInput)
                                        }
                                        amountInput = ""
                                        noteInput = ""
                                    },
                                    enabled = selectedSantri != null && (amountInput.toDoubleOrNull() ?: 0.0) > 0,
                                    shape = RoundedCornerShape(14.dp),
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .height(50.dp)
                                ) {
                                    Icon(Icons.Rounded.CheckCircle, contentDescription = null)
                                    Spacer(Modifier.width(8.dp))
                                    Text("Proses $actionTitle")
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    if (showSantriPicker) {
        SantriPickerSheet(
            santriList = santriList.filter { it.isActive },
            filterDebtOnly = selectedTab == 2,
            onSelect = {
                viewModel.selectSantri(it)
                showSantriPicker = false
            },
            onDismiss = { showSantriPicker = false }
        )
    }

    if (showCartSheet) {
        CartCheckoutSheet(
            viewModel = viewModel,
            selectedSantri = selectedSantri,
            paymentMethod = paymentMethod,
            onDismiss = { showCartSheet = false }
        )
    }

    if (showManualItemDialog) {
        ManualItemDialog(
            onAdd = { nama, harga, qty ->
                viewModel.addManualItemToCart(nama, harga, qty)
                showManualItemDialog = false
            },
            onDismiss = { showManualItemDialog = false }
        )
    }
}

@Composable
private fun PosProductCard(
    product: ProductEntity,
    qtyInCart: Int,
    onAdd: () -> Unit
) {
    Surface(
        onClick = onAdd,
        shape = RoundedCornerShape(14.dp),
        color = MaterialTheme.colorScheme.surface,
        border = androidx.compose.foundation.BorderStroke(
            width = if (qtyInCart > 0) 1.5.dp else 1.dp,
            color = if (qtyInCart > 0) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.outline.copy(alpha = 0.5f)
        )
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(12.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = product.namaProduk,
                    style = MaterialTheme.typography.titleSmall,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )
                Text(
                    text = "${product.kodeProduk} • ${product.kategori ?: "Umum"} • Stok: ${product.stok}",
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
            Text(
                text = Formatters.rupiahPlain(product.harga),
                style = MaterialTheme.typography.titleSmall.copy(
                    fontWeight = FontWeight.Bold,
                    fontFeatureSettings = "tnum"
                ),
                color = MaterialTheme.colorScheme.primary
            )
            if (qtyInCart > 0) {
                Badge(containerColor = MaterialTheme.colorScheme.primary) {
                    Text("${qtyInCart}x", modifier = Modifier.padding(horizontal = 4.dp))
                }
            } else {
                Icon(Icons.Rounded.AddCircle, contentDescription = null, tint = MaterialTheme.colorScheme.primary)
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun SantriPickerSheet(
    santriList: List<SantriEntity>,
    filterDebtOnly: Boolean,
    onSelect: (SantriEntity) -> Unit,
    onDismiss: () -> Unit
) {
    var query by remember { mutableStateOf("") }
    val filtered = remember(santriList, query, filterDebtOnly) {
        santriList.filter { s ->
            val debtMatch = !filterDebtOnly || s.saldo < 0
            val textMatch = query.isBlank() ||
                s.nama.contains(query, ignoreCase = true) ||
                s.nomorInduk.contains(query, ignoreCase = true) ||
                s.kelasKamar.contains(query, ignoreCase = true)
            debtMatch && textMatch
        }
    }

    ModalBottomSheet(onDismissRequest = onDismiss) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .heightIn(max = 540.dp)
                .padding(horizontal = 16.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp)
        ) {
            Text(
                text = if (filterDebtOnly) "Pilih Santri Berhutang" else "Pilih Santri",
                style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.Bold)
            )
            OutlinedTextField(
                value = query,
                onValueChange = { query = it },
                placeholder = { Text("Cari nama, nomor induk, atau kamar...") },
                leadingIcon = { Icon(Icons.Rounded.Search, contentDescription = null) },
                singleLine = true,
                shape = RoundedCornerShape(14.dp),
                modifier = Modifier.fillMaxWidth()
            )
            LazyColumn(
                verticalArrangement = Arrangement.spacedBy(8.dp),
                contentPadding = PaddingValues(bottom = 24.dp)
            ) {
                items(filtered, key = { it.id }) { s ->
                    Surface(
                        onClick = { onSelect(s) },
                        shape = RoundedCornerShape(12.dp),
                        color = MaterialTheme.colorScheme.surfaceVariant
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(12.dp),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Column(modifier = Modifier.weight(1f)) {
                                Text(s.nama, style = MaterialTheme.typography.titleSmall)
                                Text(
                                    "${s.nomorInduk} • ${s.kelasKamar}",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                            }
                            Text(
                                text = if (s.isDebt) "-${Formatters.rupiahPlain(s.currentDebt)}" else Formatters.rupiahPlain(s.saldo),
                                style = MaterialTheme.typography.labelLarge.copy(fontWeight = FontWeight.Bold),
                                color = if (s.isDebt) DebtRed else EmeraldDark
                            )
                        }
                    }
                }
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun CartCheckoutSheet(
    viewModel: MainViewModel,
    selectedSantri: SantriEntity?,
    paymentMethod: String,
    onDismiss: () -> Unit
) {
    val cartItems by viewModel.cartItems.collectAsState()
    val total = cartItems.sumOf { it.subtotal }
    var note by remember { mutableStateOf("") }

    ModalBottomSheet(onDismissRequest = onDismiss) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp)
                .padding(bottom = 24.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text("Keranjang Belanja", style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.Bold))
                TextButton(onClick = { viewModel.clearCart(); onDismiss() }) {
                    Text("Kosongkan", color = DebtRed)
                }
            }

            LazyColumn(
                modifier = Modifier.heightIn(max = 220.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                items(cartItems.size) { index ->
                    val item = cartItems[index]
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text(item.namaProduk, style = MaterialTheme.typography.titleSmall)
                            Text(
                                "${Formatters.rupiahPlain(item.harga)} x ${item.quantity} = ${Formatters.rupiahPlain(item.subtotal)}",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            IconButton(onClick = { viewModel.updateCartQuantity(index, -1) }) {
                                Icon(Icons.Rounded.RemoveCircleOutline, contentDescription = null)
                            }
                            Text("${item.quantity}", style = MaterialTheme.typography.titleSmall)
                            IconButton(onClick = { viewModel.updateCartQuantity(index, 1) }) {
                                Icon(Icons.Rounded.AddCircleOutline, contentDescription = null)
                            }
                        }
                    }
                }
            }

            HorizontalDivider()

            Text("Metode Pembayaran", style = MaterialTheme.typography.labelLarge)
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                listOf("deposit" to "Deposit", "cash" to "Cash", "hutang" to "Hutang").forEach { (key, label) ->
                    FilterChip(
                        selected = paymentMethod == key,
                        onClick = { viewModel.setPaymentMethod(key) },
                        label = { Text(label) }
                    )
                }
            }

            OutlinedTextField(
                value = note,
                onValueChange = { note = it },
                label = { Text("Catatan Transaksi (Opsional)") },
                singleLine = true,
                shape = RoundedCornerShape(12.dp),
                modifier = Modifier.fillMaxWidth()
            )

            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text("Total Tagihan", style = MaterialTheme.typography.titleMedium)
                Text(
                    Formatters.rupiahPlain(total),
                    style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.Bold),
                    color = MaterialTheme.colorScheme.primary
                )
            }

            Button(
                onClick = {
                    viewModel.checkoutPurchase(note)
                    onDismiss()
                },
                enabled = selectedSantri != null && cartItems.isNotEmpty(),
                shape = RoundedCornerShape(14.dp),
                modifier = Modifier
                    .fillMaxWidth()
                    .height(50.dp)
            ) {
                Text(if (selectedSantri == null) "Pilih Santri Dulu" else "Konfirmasi & Selesaikan")
            }
        }
    }
}

@Composable
private fun ManualItemDialog(
    onAdd: (String, Double, Int) -> Unit,
    onDismiss: () -> Unit
) {
    var nama by remember { mutableStateOf("") }
    var harga by remember { mutableStateOf("") }
    var qty by remember { mutableStateOf("1") }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Tambah Item Manual") },
        text = {
            Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                OutlinedTextField(
                    value = nama,
                    onValueChange = { nama = it },
                    label = { Text("Nama Item") },
                    singleLine = true
                )
                OutlinedTextField(
                    value = harga,
                    onValueChange = { v -> harga = v.filter { it.isDigit() } },
                    label = { Text("Harga Satuan (Rp)") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    singleLine = true
                )
                OutlinedTextField(
                    value = qty,
                    onValueChange = { v -> qty = v.filter { it.isDigit() } },
                    label = { Text("Jumlah") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    singleLine = true
                )
            }
        },
        confirmButton = {
            Button(
                onClick = {
                    onAdd(nama, harga.toDoubleOrNull() ?: 0.0, qty.toIntOrNull() ?: 1)
                },
                enabled = nama.isNotBlank() && (harga.toDoubleOrNull() ?: 0.0) > 0
            ) {
                Text("Tambah")
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Batal") }
        }
    )
}
