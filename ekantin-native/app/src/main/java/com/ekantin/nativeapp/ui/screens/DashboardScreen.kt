package com.ekantin.nativeapp.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import com.ekantin.nativeapp.ui.components.StatKpiCard
import com.ekantin.nativeapp.ui.components.TransactionItemRow
import com.ekantin.nativeapp.ui.theme.*
import com.ekantin.nativeapp.ui.viewmodel.MainViewModel
import com.ekantin.nativeapp.util.Formatters

@Composable
fun DashboardScreen(
    viewModel: MainViewModel,
    onNavigateToPos: (Int) -> Unit,
    onNavigateToSantri: () -> Unit,
    onNavigateToReports: () -> Unit
) {
    val user by viewModel.currentUser.collectAsState()
    val summary by viewModel.financialSummary.collectAsState()
    val santriList by viewModel.santriList.collectAsState()
    val recentTransactions by viewModel.recentTransactions.collectAsState()

    val approachingLimitSantri = remember(santriList) {
        santriList.filter { it.isActive && it.statusHutang == "diizinkan" && it.isApproachingLimit }
    }

    val isKasir = user?.role == "kasir"

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(horizontal = 16.dp, vertical = 12.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        // Digital Wallet Style Hero Card
        item {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .clip(RoundedCornerShape(24.dp))
                    .background(
                        Brush.linearGradient(
                            colors = listOf(EmeraldDeep, EmeraldPrimary)
                        )
                    )
                    .padding(20.dp)
            ) {
                Column(verticalArrangement = Arrangement.spacedBy(16.dp)) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column {
                            Text(
                                text = "Assalamu'alaikum,",
                                style = MaterialTheme.typography.bodySmall,
                                color = Color.White.copy(alpha = 0.8f)
                            )
                            Text(
                                text = user?.name ?: "Petugas",
                                style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold),
                                color = Color.White
                            )
                        }
                        Surface(
                            shape = RoundedCornerShape(10.dp),
                            color = Color.White.copy(alpha = 0.16f)
                        ) {
                            Text(
                                text = user?.role?.replaceFirstChar { it.uppercase() } ?: "Petugas",
                                style = MaterialTheme.typography.labelMedium,
                                color = Color.White,
                                modifier = Modifier.padding(horizontal = 10.dp, vertical = 5.dp)
                            )
                        }
                    }

                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.Bottom
                    ) {
                        Column(verticalArrangement = Arrangement.spacedBy(2.dp)) {
                            Text(
                                text = if (isKasir) "Penjualan Hari Ini" else "Total Deposit Santri",
                                style = MaterialTheme.typography.bodySmall,
                                color = Color.White.copy(alpha = 0.8f)
                            )
                            Text(
                                text = Formatters.rupiahPlain(
                                    if (isKasir) summary.todaySalesTotal else summary.totalDepositSantri
                                ),
                                style = MaterialTheme.typography.headlineMedium.copy(
                                    fontWeight = FontWeight.Bold,
                                    fontFeatureSettings = "tnum"
                                ),
                                color = Color.White
                            )
                        }
                        Column(horizontalAlignment = Alignment.End) {
                            Text(
                                text = if (isKasir) "Transaksi" else "Bulan Ini",
                                style = MaterialTheme.typography.bodySmall,
                                color = Color.White.copy(alpha = 0.8f)
                            )
                            Text(
                                text = if (isKasir) "${summary.todayTrxCount} kali" else Formatters.rupiahPlain(summary.monthSalesTotal),
                                style = MaterialTheme.typography.titleSmall.copy(
                                    fontWeight = FontWeight.Bold,
                                    fontFeatureSettings = "tnum"
                                ),
                                color = Color.White
                            )
                        }
                    }
                }
            }
        }

        // 4 Quick Action Circular Shortcuts
        item {
            Surface(
                shape = RoundedCornerShape(20.dp),
                color = MaterialTheme.colorScheme.surface,
                shadowElevation = 0.5.dp,
                modifier = Modifier.fillMaxWidth()
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(vertical = 14.dp, horizontal = 8.dp),
                    horizontalArrangement = Arrangement.SpaceEvenly
                ) {
                    QuickActionButton(
                        icon = Icons.Rounded.PointOfSale,
                        label = "Belanja",
                        tint = EmeraldPrimary,
                        bg = EmeraldSoft,
                        onClick = { onNavigateToPos(0) }
                    )
                    QuickActionButton(
                        icon = Icons.Rounded.AddCard,
                        label = "Setor",
                        tint = Color(0xFF0284C7),
                        bg = Color(0xFFF0F9FF),
                        onClick = { onNavigateToPos(1) }
                    )
                    QuickActionButton(
                        icon = Icons.Rounded.CheckCircle,
                        label = "Bayar",
                        tint = AmberAccent,
                        bg = AmberSoft,
                        onClick = { onNavigateToPos(2) }
                    )
                    QuickActionButton(
                        icon = Icons.Rounded.Groups,
                        label = "Santri",
                        tint = EmeraldDeep,
                        bg = SlateSurfaceVariant,
                        onClick = onNavigateToSantri
                    )
                }
            }
        }

        // Clean 2-Card Summary (calm white cards, accent only in icon)
        item {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                if (isKasir) {
                    StatKpiCard(
                        title = "Belanja Deposit",
                        value = Formatters.rupiahPlain(summary.todayDepositSales),
                        subtitle = "Hari ini",
                        icon = Icons.Rounded.AccountBalanceWallet,
                        accentColor = EmeraldPrimary,
                        accentBackground = EmeraldSoft,
                        modifier = Modifier.weight(1f)
                    )
                    StatKpiCard(
                        title = "Belanja Tunai",
                        value = Formatters.rupiahPlain(summary.todayCashSales),
                        subtitle = "Hari ini",
                        icon = Icons.Rounded.Payments,
                        accentColor = Color(0xFF0284C7),
                        accentBackground = Color(0xFFF0F9FF),
                        modifier = Modifier.weight(1f)
                    )
                } else {
                    StatKpiCard(
                        title = "Total Piutang",
                        value = Formatters.rupiahPlain(summary.totalHutangSantri),
                        subtitle = "${summary.santriBerhutangCount} santri",
                        icon = Icons.Rounded.ReceiptLong,
                        accentColor = DebtRed,
                        accentBackground = DebtSoft,
                        modifier = Modifier.weight(1f)
                    )
                    StatKpiCard(
                        title = "Santri Aktif",
                        value = "${summary.santriAktifCount}",
                        subtitle = if (summary.pendingApprovalCount > 0) "${summary.pendingApprovalCount} perlu approval" else "Semua terverifikasi",
                        icon = Icons.Rounded.VerifiedUser,
                        accentColor = EmeraldPrimary,
                        accentBackground = EmeraldSoft,
                        modifier = Modifier.weight(1f)
                    )
                }
            }
        }

        if (!isKasir && approachingLimitSantri.isNotEmpty()) {
            item {
                Surface(
                    onClick = onNavigateToSantri,
                    shape = RoundedCornerShape(16.dp),
                    color = MaterialTheme.colorScheme.surface,
                    shadowElevation = 0.5.dp,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(
                        modifier = Modifier.padding(14.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        Box(
                            modifier = Modifier
                                .size(38.dp)
                                .clip(CircleShape)
                                .background(AmberSoft),
                            contentAlignment = Alignment.Center
                        ) {
                            Icon(Icons.Rounded.NotificationsActive, contentDescription = null, tint = AmberAccent, modifier = Modifier.size(20.dp))
                        }
                        Column(modifier = Modifier.weight(1f)) {
                            Text(
                                text = "${approachingLimitSantri.size} santri mendekati batas hutang",
                                style = MaterialTheme.typography.titleSmall
                            )
                            Text(
                                text = approachingLimitSantri.take(3).joinToString(", ") { it.nama },
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant,
                                maxLines = 1,
                                overflow = TextOverflow.Ellipsis
                            )
                        }
                        Icon(Icons.Rounded.ChevronRight, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant)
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
                    text = "Transaksi Terakhir",
                    style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold)
                )
                TextButton(onClick = onNavigateToReports) {
                    Text("Lihat Semua")
                }
            }
        }

        items(recentTransactions.take(8), key = { it.transaction.id }) { trx ->
            TransactionItemRow(
                item = trx,
                onClick = { viewModel.openReceipt(trx) }
            )
        }
    }
}

@Composable
private fun QuickActionButton(
    icon: ImageVector,
    label: String,
    tint: Color,
    bg: Color,
    onClick: () -> Unit
) {
    Column(
        horizontalAlignment = Alignment.CenterHorizontally,
        verticalArrangement = Arrangement.spacedBy(6.dp),
        modifier = Modifier
            .clip(RoundedCornerShape(12.dp))
            .clickable(onClick = onClick)
            .padding(horizontal = 10.dp, vertical = 4.dp)
    ) {
        Box(
            modifier = Modifier
                .size(46.dp)
                .clip(CircleShape)
                .background(bg),
            contentAlignment = Alignment.Center
        ) {
            Icon(icon, contentDescription = label, tint = tint, modifier = Modifier.size(22.dp))
        }
        Text(
            text = label,
            style = MaterialTheme.typography.labelMedium,
            color = MaterialTheme.colorScheme.onSurface
        )
    }
}
