package com.ekantin.nativeapp.ui.screens

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.ekantin.nativeapp.ui.components.StatKpiCard
import com.ekantin.nativeapp.ui.components.TransactionItemRow
import com.ekantin.nativeapp.ui.theme.*
import com.ekantin.nativeapp.ui.viewmodel.MainViewModel
import com.ekantin.nativeapp.util.Formatters

@Composable
fun DashboardScreen(
    viewModel: MainViewModel,
    onNavigateToPos: () -> Unit,
    onNavigateToSantri: () -> Unit,
    onNavigateToReports: () -> Unit
) {
    val user by viewModel.currentUser.collectAsState()
    val summary by viewModel.financialSummary.collectAsState()
    val santriList by viewModel.santriList.collectAsState()
    val recentTransactions by viewModel.recentTransactions.collectAsState()
    val topProducts by viewModel.topProductsOverall.collectAsState()

    val approachingLimitSantri = remember(santriList) {
        santriList.filter { it.isActive && it.statusHutang == "diizinkan" && it.isApproachingLimit }
    }

    val isKasir = user?.role == "kasir"

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        item {
            Surface(
                shape = RoundedCornerShape(22.dp),
                color = MaterialTheme.colorScheme.primary,
                modifier = Modifier.fillMaxWidth()
            ) {
                Column(
                    modifier = Modifier.padding(20.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column {
                            Text(
                                text = "Assalamu'alaikum, ${user?.name ?: "Petugas"}",
                                style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold),
                                color = MaterialTheme.colorScheme.onPrimary
                            )
                            Text(
                                text = "Peran: ${user?.role?.uppercase() ?: "-"} • Data Offline SQLite",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.85f)
                            )
                        }
                        FilledTonalButton(
                            onClick = onNavigateToPos,
                            colors = ButtonDefaults.filledTonalButtonColors(
                                containerColor = MaterialTheme.colorScheme.onPrimary,
                                contentColor = MaterialTheme.colorScheme.primary
                            )
                        ) {
                            Icon(Icons.Rounded.PointOfSale, contentDescription = null, modifier = Modifier.size(18.dp))
                            Spacer(Modifier.width(6.dp))
                            Text("Buka Kasir")
                        }
                    }

                    HorizontalDivider(color = MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.2f))

                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Column {
                            Text(
                                text = if (isKasir) "Penjualan Hari Ini" else "Total Deposit Santri",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.8f)
                            )
                            Text(
                                text = Formatters.rupiahPlain(
                                    if (isKasir) summary.todaySalesTotal else summary.totalDepositSantri
                                ),
                                style = MaterialTheme.typography.headlineSmall.copy(
                                    fontWeight = FontWeight.Bold,
                                    fontFeatureSettings = "tnum"
                                ),
                                color = MaterialTheme.colorScheme.onPrimary
                            )
                        }
                        Column(horizontalAlignment = Alignment.End) {
                            Text(
                                text = "Total Riwayat SQL",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.8f)
                            )
                            Text(
                                text = "${summary.totalHistoricalTransactions} Trx",
                                style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold),
                                color = MaterialTheme.colorScheme.onPrimary
                            )
                        }
                    }
                }
            }
        }

        item {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                StatKpiCard(
                    title = "Total Piutang",
                    value = Formatters.rupiahPlain(summary.totalHutangSantri),
                    subtitle = "${summary.santriBerhutangCount} santri berhutang",
                    icon = Icons.Rounded.WarningAmber,
                    containerColor = DebtContainer,
                    contentColor = DebtOnContainer,
                    modifier = Modifier.weight(1f)
                )
                StatKpiCard(
                    title = "Santri Aktif",
                    value = "${summary.santriAktifCount}",
                    subtitle = "${summary.pendingApprovalCount} perlu approval",
                    icon = Icons.Rounded.Groups,
                    containerColor = EmeraldLightContainer,
                    contentColor = EmeraldOnContainer,
                    modifier = Modifier.weight(1f)
                )
            }
        }

        item {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                StatKpiCard(
                    title = "Penjualan Bulan Ini",
                    value = Formatters.rupiahPlain(summary.monthSalesTotal),
                    subtitle = "${summary.todayTrxCount} transaksi hari ini",
                    icon = Icons.Rounded.TrendingUp,
                    containerColor = MaterialTheme.colorScheme.tertiaryContainer,
                    contentColor = MaterialTheme.colorScheme.onTertiaryContainer,
                    modifier = Modifier.weight(1f)
                )
                StatKpiCard(
                    title = "Net Kas Deposit",
                    value = Formatters.rupiahPlain(summary.netCash),
                    subtitle = "Deposit - Piutang",
                    icon = Icons.Rounded.AccountBalance,
                    containerColor = AmberContainer,
                    contentColor = AmberOnContainer,
                    modifier = Modifier.weight(1f)
                )
            }
        }

        if (approachingLimitSantri.isNotEmpty()) {
            item {
                Surface(
                    onClick = onNavigateToSantri,
                    shape = RoundedCornerShape(16.dp),
                    color = AmberContainer,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(
                        modifier = Modifier.padding(14.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        Icon(Icons.Rounded.NotificationsActive, contentDescription = null, tint = AmberOnContainer)
                        Column(modifier = Modifier.weight(1f)) {
                            Text(
                                text = "${approachingLimitSantri.size} Santri Mendekati Limit Hutang (≥80%)",
                                style = MaterialTheme.typography.titleSmall,
                                color = AmberOnContainer
                            )
                            Text(
                                text = approachingLimitSantri.take(3).joinToString(", ") { it.nama },
                                style = MaterialTheme.typography.bodySmall,
                                color = AmberOnContainer.copy(alpha = 0.8f)
                            )
                        }
                        Icon(Icons.Rounded.ChevronRight, contentDescription = null, tint = AmberOnContainer)
                    }
                }
            }
        }

        if (topProducts.isNotEmpty()) {
            item {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Text(
                            text = "Produk Terlaris",
                            style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold)
                        )
                        TextButton(onClick = onNavigateToReports) {
                            Text("Lihat Laporan")
                        }
                    }
                    Surface(
                        shape = RoundedCornerShape(16.dp),
                        color = MaterialTheme.colorScheme.surface,
                        border = androidx.compose.foundation.BorderStroke(1.dp, MaterialTheme.colorScheme.outline.copy(alpha = 0.5f))
                    ) {
                        Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                            topProducts.take(5).forEachIndexed { index, stat ->
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically
                                ) {
                                    Text(
                                        text = "${index + 1}. ${stat.namaProduk}",
                                        style = MaterialTheme.typography.bodyMedium,
                                        modifier = Modifier.weight(1f)
                                    )
                                    Text(
                                        text = "${stat.totalQty} pcs • ${Formatters.rupiahPlain(stat.totalSales)}",
                                        style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.SemiBold),
                                        color = MaterialTheme.colorScheme.primary
                                    )
                                }
                            }
                        }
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
                Text(
                    text = "Transaksi Terbaru",
                    style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold)
                )
                TextButton(onClick = onNavigateToReports) {
                    Text("Semua (${summary.totalHistoricalTransactions})")
                }
            }
        }

        items(recentTransactions.take(10), key = { it.transaction.id }) { trx ->
            TransactionItemRow(
                item = trx,
                onClick = { viewModel.openReceipt(trx) }
            )
        }
    }
}
