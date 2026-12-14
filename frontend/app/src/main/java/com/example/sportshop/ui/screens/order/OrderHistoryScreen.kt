package com.example.sportshop.ui.screens.order

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.sportshop.data.model.OrderModel
import com.example.sportshop.ui.components.PullToRefreshContainer
import com.example.sportshop.ui.components.ShopEmptyState
import com.example.sportshop.ui.components.ShopTopAppBar
import com.example.sportshop.ui.components.formatRupiah
import com.example.sportshop.ui.theme.*
import com.example.sportshop.viewmodel.OrderViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun OrderHistoryScreen(
    viewModel: OrderViewModel,
    onBack: () -> Unit,
    onOrderClick: (Int) -> Unit
) {
    val orders by viewModel.orders.collectAsState()
    val isLoading by viewModel.isLoading.collectAsState()
    var selectedTabIndex by remember { mutableIntStateOf(0) }
    val tabTitles = listOf("Semua", "Menunggu", "Lunas", "COD")

    LaunchedEffect(Unit) { viewModel.loadHistory() }

    val filteredOrders = remember(orders, selectedTabIndex) {
        when (selectedTabIndex) {
            1 -> orders.filter { it.paymentStatus == "MENUNGGU PEMBAYARAN" }
            2 -> orders.filter { it.paymentStatus == "LUNAS" }
            3 -> orders.filter {
                it.paymentMethod?.equals("cod", ignoreCase = true) == true ||
                it.paymentStatus.contains("TEMPAT", ignoreCase = true)
            }
            else -> orders
        }
    }

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        topBar = {
            ShopTopAppBar(
                title = "Riwayat Pesanan",
                subtitle = "${orders.size} total pesanan",
                onBack = onBack,
                actions = {
                    IconButton(onClick = { viewModel.loadHistory() }) {
                        Icon(Icons.Default.Refresh, "Muat Ulang", tint = SportInk, modifier = Modifier.size(20.dp))
                    }
                }
            )
        }
    ) { padding ->
        PullToRefreshContainer(
            refreshing = isLoading,
            onRefresh = { viewModel.loadHistory() },
            modifier = Modifier.fillMaxSize().padding(padding)
        ) {
            Column(modifier = Modifier.fillMaxSize().background(MaterialTheme.colorScheme.background)) {
                // Status Filter Tabs
                Surface(color = Color.White, shadowElevation = 1.dp) {
                    ScrollableTabRow(
                        selectedTabIndex = selectedTabIndex,
                        containerColor = Color.White,
                        contentColor = SportGreen,
                        edgePadding = 10.dp,
                        divider = { HorizontalDivider(color = SportLineLight) }
                    ) {
                        tabTitles.forEachIndexed { index, title ->
                            Tab(
                                selected = selectedTabIndex == index,
                                onClick = { selectedTabIndex = index },
                                text = {
                                    Text(
                                        text = title,
                                        fontSize = 13.sp,
                                        fontWeight = if (selectedTabIndex == index) FontWeight.ExtraBold else FontWeight.Medium,
                                        color = if (selectedTabIndex == index) SportGreen else SportMuted
                                    )
                                }
                            )
                        }
                    }
                }

                when {
                    isLoading && orders.isEmpty() -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                        CircularProgressIndicator(color = SportGreen, strokeWidth = 2.5.dp, modifier = Modifier.size(32.dp))
                    }

                    filteredOrders.isEmpty() -> Box(Modifier.fillMaxSize().padding(24.dp), contentAlignment = Alignment.Center) {
                        ShopEmptyState(
                            icon = Icons.Default.ShoppingBag,
                            title = when (selectedTabIndex) {
                                1 -> "Tidak ada pesanan menunggu"
                                2 -> "Belum ada pesanan lunas"
                                3 -> "Belum ada pesanan COD"
                                else -> "Belum ada riwayat pesanan"
                            },
                            description = "Pesanan Anda akan tampil di sini setelah checkout.",
                            modifier = Modifier.fillMaxSize()
                        )
                    }

                    else -> LazyColumn(
                        contentPadding = PaddingValues(14.dp),
                        verticalArrangement = Arrangement.spacedBy(12.dp),
                        modifier = Modifier.fillMaxSize()
                    ) {
                        items(filteredOrders) { order ->
                            OrderHistoryCard(order = order, onClick = { onOrderClick(order.id) })
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun OrderHistoryCard(order: OrderModel, onClick: () -> Unit) {
    Surface(
        shape = RoundedCornerShape(16.dp),
        color = Color.White,
        border = BorderStroke(1.dp, SportLine),
        shadowElevation = 1.dp,
        modifier = Modifier.fillMaxWidth().clickable(onClick = onClick)
    ) {
        Column(Modifier.padding(14.dp)) {
            // Header: Order number, date, payment status
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.Top) {
                Column(modifier = Modifier.weight(1f)) {
                    Text(order.orderNumber, fontWeight = FontWeight.ExtraBold, fontSize = 14.sp, color = SportInk)
                    if (!order.createdAt.isNullOrBlank()) {
                        Text(order.createdAt.take(16).replace("T", " • "), color = SportMuted, fontSize = 11.sp)
                    }
                }
                Spacer(Modifier.width(8.dp))
                PaymentStatusBadge(order.paymentStatus)
            }

            HorizontalDivider(modifier = Modifier.padding(vertical = 10.dp), color = SportLineLight)

            // Item summary
            order.items?.take(2)?.forEach { itm ->
                Row(
                    modifier = Modifier.fillMaxWidth().padding(vertical = 2.dp),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text(
                        text = "${itm.productName} × ${itm.quantity}",
                        fontSize = 12.5.sp,
                        color = SportInkSecondary,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                        modifier = Modifier.weight(1f)
                    )
                    if (!itm.size.isNullOrBlank()) {
                        Text("Size ${itm.size}", fontSize = 11.sp, color = SportMuted, modifier = Modifier.padding(start = 8.dp))
                    }
                }
            }
            if ((order.items?.size ?: 0) > 2) {
                Text("+${order.items!!.size - 2} produk lainnya", fontSize = 11.sp, color = SportMuted)
            }

            HorizontalDivider(modifier = Modifier.padding(vertical = 10.dp), color = SportLineLight)

            // Footer: payment method + total + chevron
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Surface(shape = RoundedCornerShape(50), color = SportSurfaceSubtle, border = BorderStroke(1.dp, SportLine)) {
                        Text(
                            text = (order.paymentMethod ?: "-").uppercase(),
                            fontSize = 9.5.sp, fontWeight = FontWeight.ExtraBold, color = SportMuted,
                            modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.dp)
                        )
                    }
                    Spacer(Modifier.width(8.dp))
                    OrderStatusBadge(order.status)
                }
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(formatRupiah(order.total), fontWeight = FontWeight.ExtraBold, color = SportGreen, fontSize = 15.sp)
                    Spacer(Modifier.width(2.dp))
                    Icon(Icons.Default.ChevronRight, null, tint = SportLine, modifier = Modifier.size(18.dp))
                }
            }
        }
    }
}

@Composable
fun PaymentStatusBadge(paymentStatus: String) {
    val (bg, fg) = when {
        paymentStatus.contains("LUNAS", ignoreCase = true) -> SportSuccessLight to SportSuccess
        paymentStatus.contains("TEMPAT", ignoreCase = true) || paymentStatus.contains("COD", ignoreCase = true) -> SportInfoLight to SportInfo
        paymentStatus.contains("GAGAL", ignoreCase = true) || paymentStatus.contains("DIBATALKAN", ignoreCase = true) -> SportErrorLight to SportError
        else -> SportWarningLight to SportWarning
    }
    val label = when {
        paymentStatus.contains("LUNAS", ignoreCase = true) -> "LUNAS"
        paymentStatus.contains("TEMPAT", ignoreCase = true) || paymentStatus.contains("COD", ignoreCase = true) -> "COD"
        paymentStatus.contains("GAGAL", ignoreCase = true) -> "GAGAL"
        paymentStatus.contains("DIBATALKAN", ignoreCase = true) -> "BATAL"
        else -> "MENUNGGU"
    }
    Surface(shape = RoundedCornerShape(50), color = bg, border = BorderStroke(1.dp, fg.copy(alpha = 0.4f))) {
        Text(label, color = fg, fontSize = 10.sp, fontWeight = FontWeight.ExtraBold,
            modifier = Modifier.padding(horizontal = 8.dp, vertical = 3.dp))
    }
}

@Composable
fun OrderStatusBadge(status: String) {
    val (bg, fg, label) = when (status.lowercase()) {
        "delivered" -> Triple(SportSuccessLight, SportSuccess, "Selesai")
        "shipped" -> Triple(SportInfoLight, SportInfo, "Dikirim")
        "processing" -> Triple(Color(0xFFEEF2FF), Color(0xFF4F46E5), "Diproses")
        "cancelled" -> Triple(SportErrorLight, SportError, "Dibatalkan")
        else -> Triple(SportWarningLight, SportWarning, "Menunggu")
    }
    Surface(shape = RoundedCornerShape(50), color = bg) {
        Text(label, color = fg, fontSize = 10.sp, fontWeight = FontWeight.Bold,
            modifier = Modifier.padding(horizontal = 7.dp, vertical = 2.dp))
    }
}
