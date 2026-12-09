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
    Reports("Laporan", Icons.Rounded.Assessment)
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
    val canVoid = currentUser?.role in setOf("admin", "pengurus")

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        topBar = {
            if (currentTab != BottomNavTab.Dashboard) {
                TopAppBar(
                    colors = TopAppBarDefaults.topAppBarColors(
                        containerColor = MaterialTheme.colorScheme.background
                    ),
                    title = {
                        Text(
                            text = when (currentTab) {
                                BottomNavTab.Dashboard -> "Beranda"
                                BottomNavTab.Pos -> "Kasir"
                                BottomNavTab.Santri -> "Santri"
                                BottomNavTab.Products -> "Produk"
                                BottomNavTab.Reports -> "Laporan"
                            },
                            style = MaterialTheme.typography.headlineSmall.copy(fontWeight = FontWeight.Bold)
                        )
                    }
                )
            }
        },
        bottomBar = {
            NavigationBar(
                containerColor = MaterialTheme.colorScheme.surface
            ) {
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
                    onNavigateToPos = { posMode ->
                        viewModel.setPosTab(posMode)
                        currentTab = BottomNavTab.Pos
                    },
                    onNavigateToSantri = { currentTab = BottomNavTab.Santri },
                    onNavigateToReports = { currentTab = BottomNavTab.Reports }
                )
                BottomNavTab.Pos -> PosScreen(viewModel = viewModel)
                BottomNavTab.Santri -> SantriScreen(
                    viewModel = viewModel,
                    onQuickPos = { santri ->
                        viewModel.selectSantri(santri)
                        viewModel.setPosTab(0)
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
            canVoid = canVoid,
            onVoid = { id -> viewModel.voidTransaction(id) },
            onShowMessage = { msg -> viewModel.showMessage(msg) },
            onDismiss = { viewModel.clearReceipt() }
        )
    }
}
