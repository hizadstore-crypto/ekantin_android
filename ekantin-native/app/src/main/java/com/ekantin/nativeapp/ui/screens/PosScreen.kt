package com.ekantin.nativeapp.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.alpha
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.hapticfeedback.HapticFeedbackType
import androidx.compose.ui.platform.LocalHapticFeedback
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import com.ekantin.nativeapp.data.local.ProductEntity
import com.ekantin.nativeapp.data.local.SantriEntity
import com.ekantin.nativeapp.ui.components.SegmentedPillBar
import com.ekantin.nativeapp.ui.theme.*
import com.ekantin.nativeapp.ui.viewmodel.MainViewModel
import com.ekantin.nativeapp.util.Formatters

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PosScreen(viewModel: MainViewModel) {
    val haptic = LocalHapticFeedback.current
    val santriList by viewModel.santriList.collectAsState()
    val selectedSantri by viewModel.selectedSantri.collectAsState()
    val products by viewModel.products.collectAsState()
    val cartItems by viewModel.cartItems.collectAsState()
    val paymentMethod by viewModel.paymentMethod.collectAsState()
    val selectedTab by viewModel.posTab.collectAsState()

    var showSantriPicker by remember { mutableStateOf(false) }
    var showCartSheet by remember { mutableStateOf(false) }
    var showManualItemDialog by remember { mutableStateOf(false) }
    var productSearch by remember { mutableStateOf("") }
    var selectedCategory by remember { mutableStateOf("Semua") }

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

    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(top = 6.dp)
    ) {
        Surface(
            onClick = { showSantriPicker = true },
            shape = RoundedCornerShape(16.dp),
            color = MaterialTheme.colorScheme.surface,
            shadowElevation = 0.5.dp,
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp)
        ) {
            Row(
                modifier = Modifier.padding(horizontal = 14.dp, vertical = 12.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                Box(
                    modifier = Modifier
                        .size(40.dp)
                        .clip(CircleShape)
                        .background(
                            when {
                                selectedSantri == null -> MaterialTheme.colorScheme.surfaceVariant
                                selectedSantri!!.isDebt -> DebtSoft
                                else -> EmeraldSoft
                            }
                        ),
                    contentAlignment = Alignment.Center
                ) {
                    Icon(
                        imageVector = if (selectedSantri == null) Icons.Rounded.PersonSearch else Icons.Rounded.Person,
                        contentDescription = null,
                        tint = when {
                            selectedSantri == null -> MaterialTheme.colorScheme.onSurfaceVariant
                            selectedSantri!!.isDebt -> DebtRed
                            else -> EmeraldPrimary
                        },
                        modifier = Modifier.size(20.dp)
                    )
                }
                Column(modifier = Modifier.weight(1f)) {
                    if (selectedSantri == null) {
                        Text("Pilih Santri", style = MaterialTheme.typography.titleSmall)
                        Text(
                            "Ketuk untuk mencari santri",
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    } else {
                        val s = selectedSantri!!
                        Text(
                            text = s.nama,
                            style = MaterialTheme.typography.titleSmall.copy(fontWeight = FontWeight.Bold),
                            maxLines = 1,
                            overflow = TextOverflow.Ellipsis
                        )
                        Text(
                            text = s.kelasKamar,
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                }
                if (selectedSantri != null) {
                    val s = selectedSantri!!
                    Text(
                        text = if (s.isDebt) "-${Formatters.rupiahPlain(s.currentDebt)}" else Formatters.rupiahPlain(s.saldo),
                        style = MaterialTheme.typography.titleSmall.copy(
                            fontWeight = FontWeight.Bold,
                            fontFeatureSettings = "tnum"
                        ),
                        color = if (s.isDebt) DebtRed else EmeraldPrimary
                    )
                }
                Icon(
                    Icons.Rounded.KeyboardArrowDown,
                    contentDescription = null,
                    tint = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }

        Spacer(Modifier.height(10.dp))

        SegmentedPillBar(
            options = listOf("Belanja", "Deposit", "Bayar", "Tarik"),
            selectedIndex = selectedTab,
            onSelect = { viewModel.setPosTab(it) },
            modifier = Modifier.padding(horizontal = 16.dp)
        )

        Spacer(Modifier.height(10.dp))

        when (selectedTab) {
            0 -> {
                Box(modifier = Modifier.weight(1f)) {
                    Column(modifier = Modifier.fillMaxSize()) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(horizontal = 16.dp),
                            horizontalArrangement = Arrangement.spacedBy(8.dp),
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            OutlinedTextField(
                                value = productSearch,
                                onValueChange = { productSearch = it },
                                placeholder = { Text("Cari produk...") },
                                leadingIcon = { Icon(Icons.Rounded.Search, contentDescription = null) },
                                singleLine = true,
                                colors = OutlinedTextFieldDefaults.colors(
                                    focusedContainerColor = MaterialTheme.colorScheme.surface,
                                    unfocusedContainerColor = MaterialTheme.colorScheme.surface,
                                    unfocusedBorderColor = Color.Transparent
                                ),
                                shape = RoundedCornerShape(14.dp),
                                modifier = Modifier.weight(1f)
                            )
                            Surface(
                                onClick = { showManualItemDialog = true },
                                shape = RoundedCornerShape(14.dp),
                                color = MaterialTheme.colorScheme.surface,
                                shadowElevation = 0.5.dp,
                                modifier = Modifier.size(54.dp)
                            ) {
                                Box(contentAlignment = Alignment.Center) {
                                    Icon(
                                        Icons.Rounded.AddShoppingCart,
                                        contentDescription = "Item Manual",
                                        tint = MaterialTheme.colorScheme.primary
                                    )
                                }
                            }
                        }

                        LazyRow(
                            contentPadding = PaddingValues(horizontal = 16.dp, vertical = 8.dp),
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

                        LazyVerticalGrid(
                            columns = GridCells.Fixed(2),
                            contentPadding = PaddingValues(
                                start = 16.dp,
                                end = 16.dp,
                                top = 2.dp,
                                bottom = if (cartItems.isNotEmpty()) 96.dp else 16.dp
                            ),
                            verticalArrangement = Arrangement.spacedBy(10.dp),
                            horizontalArrangement = Arrangement.spacedBy(10.dp),
                            modifier = Modifier.weight(1f)
                        ) {
                            items(filteredProducts, key = { it.id }) { product ->
                                val qtyInCart = cartItems.find { it.product?.id == product.id }?.quantity ?: 0
                                PosProductGridCard(
                                    product = product,
                                    qtyInCart = qtyInCart,
                                    onAdd = {
                                        haptic.performHapticFeedback(HapticFeedbackType.TextHandleMove)
                                        viewModel.addProductToCart(product)
                                    },
                                    onDecrement = {
                                        haptic.performHapticFeedback(HapticFeedbackType.TextHandleMove)
                                        viewModel.decrementProductFromCart(product)
                                    }
                                )
                            }
                        }
                    }

                    if (cartItems.isNotEmpty()) {
                        Surface(
                            onClick = { showCartSheet = true },
                            shape = RoundedCornerShape(18.dp),
                            color = EmeraldDeep,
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
                                    Surface(
                                        shape = CircleShape,
                                        color = EmeraldPrimary
                                    ) {
                                        Text(
                                            text = "$cartQtyTotal",
                                            style = MaterialTheme.typography.labelLarge.copy(fontWeight = FontWeight.Bold),
                                            color = Color.White,
                                            modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp)
                                        )
                                    }
                                    Column {
                                        Text(
                                            text = Formatters.rupiahPlain(cartTotal),
                                            style = MaterialTheme.typography.titleMedium.copy(
                                                fontWeight = FontWeight.Bold,
                                                fontFeatureSettings = "tnum"
                                            ),
                                            color = Color.White
                                        )
                                        Text(
                                            text = "Via ${paymentMethod.replaceFirstChar { it.uppercase() }}",
                                            style = MaterialTheme.typography.bodySmall,
                                            color = Color.White.copy(alpha = 0.78f)
                                        )
                                    }
                                }
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Text(
                                        text = "Checkout",
                                        style = MaterialTheme.typography.labelLarge,
                                        color = Color.White
                                    )
                                    Icon(Icons.Rounded.ChevronRight, contentDescription = null, tint = Color.White, modifier = Modifier.size(18.dp))
                                }
                            }
                        }
                    }
                }
            }

            else -> {
                val actionTitle = when (selectedTab) {
                    1 -> "Setor Saldo Santri"
                    2 -> "Pembayaran Hutang"
                    else -> "Tarik Saldo Tunai"
                }
                val quickAmounts = listOf(10000, 20000, 50000, 100000, 150000)

                LazyColumn(
                    modifier = Modifier.fillMaxSize(),
                    contentPadding = PaddingValues(16.dp),
                    verticalArrangement = Arrangement.spacedBy(14.dp)
                ) {
                    item {
                        Surface(
                            shape = RoundedCornerShape(20.dp),
                            color = MaterialTheme.colorScheme.surface,
                            shadowElevation = 0.5.dp
                        ) {
                            Column(
                                modifier = Modifier.padding(18.dp),
                                verticalArrangement = Arrangement.spacedBy(14.dp)
                            ) {
                                Text(actionTitle, style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))

                                if (selectedTab == 2 && selectedSantri != null && selectedSantri!!.isDebt) {
                                    FilledTonalButton(
                                        onClick = { amountInput = selectedSantri!!.currentDebt.toInt().toString() },
                                        shape = RoundedCornerShape(12.dp),
                                        modifier = Modifier.fillMaxWidth()
                                    ) {
                                        Text("Lunasi Hutang (${Formatters.rupiahPlain(selectedSantri!!.currentDebt)})")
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
                                        FilterChip(
                                            selected = amountInput == nominal.toString(),
                                            onClick = { amountInput = nominal.toString() },
                                            label = { Text(Formatters.rupiahPlain(nominal.toDouble())) },
                                            border = null,
                                            colors = FilterChipDefaults.filterChipColors(
                                                containerColor = MaterialTheme.colorScheme.surfaceVariant
                                            )
                                        )
                                    }
                                }

                                OutlinedTextField(
                                    value = noteInput,
                                    onValueChange = { noteInput = it },
                                    label = { Text("Catatan (Opsional)") },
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
                                    Text("Simpan Transaksi")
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
private fun PosProductGridCard(
    product: ProductEntity,
    qtyInCart: Int,
    onAdd: () -> Unit,
    onDecrement: () -> Unit
) {
    val isOutOfStock = product.stok <= 0

    Surface(
        onClick = onAdd,
        enabled = !isOutOfStock,
        shape = RoundedCornerShape(16.dp),
        color = MaterialTheme.colorScheme.surface,
        shadowElevation = if (qtyInCart > 0) 2.dp else 0.5.dp,
        border = if (qtyInCart > 0) {
            androidx.compose.foundation.BorderStroke(1.5.dp, MaterialTheme.colorScheme.primary)
        } else null,
        modifier = Modifier.alpha(if (isOutOfStock) 0.5f else 1f)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(12.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp)
        ) {
            Column(verticalArrangement = Arrangement.spacedBy(2.dp)) {
                Text(
                    text = product.namaProduk,
                    style = MaterialTheme.typography.titleSmall,
                    maxLines = 2,
                    minLines = 2,
                    overflow = TextOverflow.Ellipsis
                )
                Text(
                    text = if (isOutOfStock) "Stok habis" else "Stok ${product.stok}",
                    style = MaterialTheme.typography.bodySmall,
                    color = when {
                        isOutOfStock -> DebtRed
                        product.stok <= 5 -> AmberAccent
                        else -> MaterialTheme.colorScheme.onSurfaceVariant
                    }
                )
            }

            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.SpaceBetween
            ) {
                Text(
                    text = Formatters.rupiahPlain(product.harga),
                    style = MaterialTheme.typography.titleSmall.copy(
                        fontWeight = FontWeight.Bold,
                        fontFeatureSettings = "tnum"
                    ),
                    color = MaterialTheme.colorScheme.primary
                )

                if (qtyInCart > 0) {
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(4.dp)
                    ) {
                        Surface(
                            onClick = onDecrement,
                            shape = CircleShape,
                            color = MaterialTheme.colorScheme.surfaceVariant,
                            modifier = Modifier.size(26.dp)
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                Icon(Icons.Rounded.Remove, contentDescription = null, modifier = Modifier.size(14.dp))
                            }
                        }
                        Text(
                            text = "$qtyInCart",
                            style = MaterialTheme.typography.labelLarge.copy(fontWeight = FontWeight.Bold)
                        )
                        Surface(
                            onClick = onAdd,
                            shape = CircleShape,
                            color = MaterialTheme.colorScheme.primary,
                            modifier = Modifier.size(26.dp)
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                Icon(Icons.Rounded.Add, contentDescription = null, tint = Color.White, modifier = Modifier.size(14.dp))
                            }
                        }
                    }
                } else {
                    Box(
                        modifier = Modifier
                            .size(28.dp)
                            .clip(CircleShape)
                            .background(if (isOutOfStock) DebtSoft else EmeraldSoft),
                        contentAlignment = Alignment.Center
                    ) {
                        Icon(
                            imageVector = if (isOutOfStock) Icons.Rounded.Block else Icons.Rounded.Add,
                            contentDescription = null,
                            tint = if (isOutOfStock) DebtRed else EmeraldPrimary,
                            modifier = Modifier.size(16.dp)
                        )
                    }
                }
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
                placeholder = { Text("Cari nama atau kamar...") },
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
                        shape = RoundedCornerShape(14.dp),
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
                                    s.kelasKamar,
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                            }
                            Text(
                                text = if (s.isDebt) "-${Formatters.rupiahPlain(s.currentDebt)}" else Formatters.rupiahPlain(s.saldo),
                                style = MaterialTheme.typography.labelLarge.copy(
                                    fontWeight = FontWeight.Bold,
                                    fontFeatureSettings = "tnum"
                                ),
                                color = if (s.isDebt) DebtRed else EmeraldPrimary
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
    var cashPaidInput by remember { mutableStateOf(total.toInt().toString()) }

    val cashPaid = cashPaidInput.toDoubleOrNull() ?: 0.0
    val cashChange = cashPaid - total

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
                Text("Rincian Belanja", style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.Bold))
                TextButton(onClick = { viewModel.clearCart(); onDismiss() }) {
                    Text("Kosongkan", color = DebtRed)
                }
            }

            LazyColumn(
                modifier = Modifier.heightIn(max = 180.dp),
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
                                "${Formatters.rupiahPlain(item.harga)} x ${item.quantity}",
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
            SegmentedPillBar(
                options = listOf("Deposit", "Cash", "Hutang"),
                selectedIndex = when (paymentMethod) {
                    "cash" -> 1
                    "hutang" -> 2
                    else -> 0
                },
                onSelect = { idx ->
                    viewModel.setPaymentMethod(
                        when (idx) {
                            1 -> "cash"
                            2 -> "hutang"
                            else -> "deposit"
                        }
                    )
                }
            )

            // Cash Change Calculator when Cash is selected
            if (paymentMethod == "cash") {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    OutlinedTextField(
                        value = cashPaidInput,
                        onValueChange = { v -> cashPaidInput = v.filter { it.isDigit() } },
                        label = { Text("Uang Diterima (Rp)") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        singleLine = true,
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    )
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                        item {
                            FilterChip(
                                selected = cashPaidInput == total.toInt().toString(),
                                onClick = { cashPaidInput = total.toInt().toString() },
                                label = { Text("Uang Pas") },
                                border = null
                            )
                        }
                        items(listOf(10000, 20000, 50000, 100000)) { amt ->
                            FilterChip(
                                selected = cashPaidInput == amt.toString(),
                                onClick = { cashPaidInput = amt.toString() },
                                label = { Text("${amt / 1000}rb") },
                                border = null
                            )
                        }
                    }
                    Surface(
                        shape = RoundedCornerShape(10.dp),
                        color = if (cashChange >= 0) EmeraldSoft else DebtSoft,
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Row(
                            modifier = Modifier.padding(horizontal = 12.dp, vertical = 8.dp),
                            horizontalArrangement = Arrangement.SpaceBetween
                        ) {
                            Text(
                                text = if (cashChange >= 0) "Kembalian" else "Kurang",
                                style = MaterialTheme.typography.labelMedium,
                                color = if (cashChange >= 0) EmeraldDeep else DebtRed
                            )
                            Text(
                                text = Formatters.rupiahPlain(kotlin.math.abs(cashChange)),
                                style = MaterialTheme.typography.labelLarge.copy(
                                    fontWeight = FontWeight.Bold,
                                    fontFeatureSettings = "tnum"
                                ),
                                color = if (cashChange >= 0) EmeraldDeep else DebtRed
                            )
                        }
                    }
                }
            }

            OutlinedTextField(
                value = note,
                onValueChange = { note = it },
                label = { Text("Catatan (Opsional)") },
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
                    style = MaterialTheme.typography.titleLarge.copy(
                        fontWeight = FontWeight.Bold,
                        fontFeatureSettings = "tnum"
                    ),
                    color = MaterialTheme.colorScheme.primary
                )
            }

            val cashOk = paymentMethod != "cash" || cashChange >= 0
            Button(
                onClick = {
                    viewModel.checkoutPurchase(note)
                    onDismiss()
                },
                enabled = selectedSantri != null && cartItems.isNotEmpty() && cashOk,
                shape = RoundedCornerShape(14.dp),
                modifier = Modifier
                    .fillMaxWidth()
                    .height(50.dp)
            ) {
                Text(
                    when {
                        selectedSantri == null -> "Pilih Santri Dulu"
                        !cashOk -> "Uang Tunai Kurang"
                        else -> "Bayar Sekarang"
                    }
                )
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
        title = { Text("Item Manual") },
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
