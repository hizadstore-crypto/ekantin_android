package com.ekantin.nativeapp.ui.navigation

import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import com.ekantin.nativeapp.ui.components.DigitalReceiptDialog
import com.ekantin.nativeapp.ui.screens.*
import com.ekantin.nativeapp.ui.viewmodel.MainViewModel

enum class BottomNavTab(val label: String, val icon: ImageVector) {
    Dashboard("Beranda", Icons.Rounded.Home),
    Pos("Kasir", Icons.Rounded.PointOfSale),
    Santri("Santri", Icons.Rounded.Groups),
    Products("Produk", Icons.Rounded.Inventory2),
    Reports("Lainnya", Icons.Rounded.Assessment)
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun EKantinRoot(viewModel: MainViewModel) {
    val currentUser by viewModel.currentUser.collectAsState()
    val snackbarMsg by viewModel.snackbarMessage.collectAsState()
    val lastReceipt by viewModel.lastReceipt.collectAsState()
    val settings by viewModel.settingsMap.collectAsState()

    val snackbarHostState = remember { SnackbarHostState() }

    LaunchedEffect(snackbarMsg) {
        if (!snackbarMsg.isNullOrBlank()) {
            snackbarHostState.showSnackbar(snackbarMsg!!)
            viewModel.clearSnackbar()
        }
    }

    if (currentUser == null) {
        Scaffold(
            snackbarHost = { SnackbarHost(snackbarHostState) }
        ) { innerPadding ->
            Box(modifier = Modifier.padding(innerPadding)) {
                LoginScreen(viewModel = viewModel)
            }
        }
        return
    }

    var currentTab by remember { mutableStateOf(BottomNavTab.Dashboard) }
    val pesantrenName = settings["pesantren_name"]?.ifBlank { null } ?: "e-Kantin Pesantren"
    val footerText = settings["footer_text"] ?: "Terima kasih atas kepercayaan Anda"

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Text(
                        text = when (currentTab) {
                            BottomNavTab.Dashboard -> settings["app_name"]?.ifBlank { null } ?: "e-Kantin Pesantren"
                            BottomNavTab.Pos -> "Kasir & Transaksi"
                            BottomNavTab.Santri -> "Santri & Approval"
                            BottomNavTab.Products -> "Katalog Produk"
                            BottomNavTab.Reports -> "Riwayat, Laporan & Pengaturan"
                        },
                        style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.Bold)
                    )
                },
                actions = {
                    IconButton(onClick = { viewModel.logout() }) {
                        Icon(Icons.Rounded.Logout, contentDescription = "Keluar")
                    }
                }
            )
        },
        bottomBar = {
            NavigationBar {
                BottomNavTab.entries.forEach { tab ->
                    NavigationBarItem(
                        selected = currentTab == tab,
                        onClick = { currentTab = tab },
                        icon = { Icon(tab.icon, contentDescription = tab.label) },
                        label = { Text(tab.label) }
                    )
                }
            }
        },
        snackbarHost = { SnackbarHost(snackbarHostState) }
    ) { innerPadding ->
        Box(modifier = Modifier.padding(innerPadding)) {
            when (currentTab) {
                BottomNavTab.Dashboard -> DashboardScreen(
                    viewModel = viewModel,
                    onNavigateToPos = { currentTab = BottomNavTab.Pos },
                    onNavigateToSantri = { currentTab = BottomNavTab.Santri },
                    onNavigateToReports = { currentTab = BottomNavTab.Reports }
                )
                BottomNavTab.Pos -> PosScreen(viewModel = viewModel)
                BottomNavTab.Santri -> SantriScreen(
                    viewModel = viewModel,
                    onQuickPos = { santri ->
                        viewModel.selectSantri(santri)
                        currentTab = BottomNavTab.Pos
                    }
                )
                BottomNavTab.Products -> ProductsScreen(viewModel = viewModel)
                BottomNavTab.Reports -> ReportsAndSettingsScreen(viewModel = viewModel)
            }
        }
    }

    lastReceipt?.let { trx ->
        DigitalReceiptDialog(
            trx = trx,
            pesantrenName = pesantrenName,
            footerText = footerText,
            onDismiss = { viewModel.clearReceipt() }
        )
    }
}
