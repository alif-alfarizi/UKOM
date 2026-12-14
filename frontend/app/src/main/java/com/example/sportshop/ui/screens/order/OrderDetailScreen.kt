package com.example.sportshop.ui.screens.order

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.ui.components.ShopTopAppBar
import com.example.sportshop.ui.components.formatRupiah
import com.example.sportshop.ui.screens.payment.MidtransPaymentPopupDialog
import com.example.sportshop.ui.theme.*
import com.example.sportshop.viewmodel.OrderViewModel
import com.example.sportshop.viewmodel.PaymentState

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun OrderDetailScreen(
    orderId: Int,
    viewModel: OrderViewModel,
    onBack: () -> Unit,
    onPayNow: ((orderId: Int) -> Unit)? = null
) {
    val order by viewModel.currentOrder.collectAsState()
    val isLoading by viewModel.isLoading.collectAsState()

    LaunchedEffect(orderId) { viewModel.loadOrder(orderId) }

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        topBar = {
            ShopTopAppBar(
                title = "Detail Pesanan",
                subtitle = order?.orderNumber,
                onBack = onBack
            )
        }
    ) { padding ->
        if (isLoading) {
            Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = SportGreen, strokeWidth = 2.5.dp, modifier = Modifier.size(32.dp))
            }
            return@Scaffold
        }

        val o = order ?: return@Scaffold

        LazyColumn(
            contentPadding = PaddingValues(14.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp),
            modifier = Modifier.fillMaxSize().padding(padding).background(MaterialTheme.colorScheme.background)
        ) {
            // ── Order Header ──
            item {
                Surface(
                    shape = RoundedCornerShape(16.dp),
                    color = Color.White,
                    border = BorderStroke(1.dp, SportLine),
                    shadowElevation = 1.dp,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(Modifier.padding(16.dp)) {
                        Row(
                            Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.Top
                        ) {
                            Column(modifier = Modifier.weight(1f)) {
                                Text(o.orderNumber, fontWeight = FontWeight.ExtraBold, fontSize = 15.sp, color = SportInk)
                                if (!o.createdAt.isNullOrBlank()) {
                                    Text(
                                        o.createdAt.take(16).replace("T", " • "),
                                        color = SportMuted, fontSize = 11.5.sp
                                    )
                                }
                            }
                            Spacer(Modifier.width(8.dp))
                            StatusBadge(o.status)
                        }
                        Spacer(Modifier.height(10.dp))
                        HorizontalDivider(color = SportLineLight)
                        Spacer(Modifier.height(10.dp))
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            PaymentStatusBadge(o.paymentStatus)
                            Surface(shape = RoundedCornerShape(50), color = SportSurfaceSubtle, border = BorderStroke(1.dp, SportLine)) {
                                Text(
                                    (o.paymentMethod ?: "-").uppercase(),
                                    fontSize = 10.sp, fontWeight = FontWeight.ExtraBold, color = SportMuted,
                                    modifier = Modifier.padding(horizontal = 8.dp, vertical = 3.dp)
                                )
                            }
                        }
                    }
                }
            }

            // ── Shipping Info ──
            item {
                Surface(
                    shape = RoundedCornerShape(16.dp),
                    color = Color.White,
                    border = BorderStroke(1.dp, SportLine),
                    shadowElevation = 1.dp,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(Modifier.padding(16.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Surface(shape = CircleShape, color = SportGreenLight, modifier = Modifier.size(32.dp)) {
                                Box(contentAlignment = Alignment.Center) {
                                    Icon(Icons.Default.LocalShipping, null, tint = SportGreen, modifier = Modifier.size(16.dp))
                                }
                            }
                            Spacer(Modifier.width(10.dp))
                            Text("Informasi Pengiriman", fontWeight = FontWeight.Bold, fontSize = 14.sp, color = SportInk)
                        }
                        Spacer(Modifier.height(12.dp))
                        listOfNotNull(
                            o.shippingName?.let { "Penerima" to it },
                            o.shippingPhone?.let { "Telepon" to it },
                            o.shippingAddress?.let { "Alamat" to it },
                            o.shippingCity?.let { "Kota" to it },
                            o.shippingProvince?.let { "Provinsi" to it },
                            o.shippingPostal?.let { "Kode Pos" to it },
                            o.courier?.let { "Kurir" to it },
                            o.trackingNumber?.let { "No. Resi" to it }
                        ).forEachIndexed { i, (label, value) ->
                            Row(modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp)) {
                                Text(label, color = SportMuted, modifier = Modifier.width(90.dp), fontSize = 12.5.sp)
                                Text(value, fontSize = 12.5.sp, fontWeight = FontWeight.SemiBold, color = SportInk, modifier = Modifier.weight(1f))
                            }
                            if (i < 7) HorizontalDivider(color = SportLineLight, modifier = Modifier.padding(vertical = 1.dp))
                        }
                    }
                }
            }

            // ── Ordered Items ──
            if (!o.items.isNullOrEmpty()) {
                item {
                    Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.padding(horizontal = 2.dp)) {
                        Text(
                            "Produk yang Dipesan",
                            fontWeight = FontWeight.Bold, fontSize = 14.sp, color = SportInk,
                            modifier = Modifier.weight(1f)
                        )
                        Surface(shape = RoundedCornerShape(50), color = SportGreenLight) {
                            Text(
                                "${o.items.size} item",
                                fontSize = 10.sp, fontWeight = FontWeight.ExtraBold, color = SportGreen,
                                modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.dp)
                            )
                        }
                    }
                }
                items(o.items) { item ->
                    Surface(
                        shape = RoundedCornerShape(14.dp),
                        color = Color.White,
                        border = BorderStroke(1.dp, SportLine),
                        shadowElevation = 1.dp,
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Row(Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                            AsyncImage(
                                model = ApiClient.resolveUrl(item.imageUrl),
                                contentDescription = item.productName,
                                modifier = Modifier
                                    .size(72.dp)
                                    .clip(RoundedCornerShape(10.dp))
                                    .background(SportGreenLight),
                                contentScale = ContentScale.Fit,
                                alignment = Alignment.Center
                            )
                            Spacer(Modifier.width(12.dp))
                            Column(Modifier.weight(1f)) {
                                Text(item.productName, fontWeight = FontWeight.Bold, fontSize = 13.sp, maxLines = 2, color = SportInk, lineHeight = 18.sp)
                                Spacer(Modifier.height(3.dp))
                                Row(horizontalArrangement = Arrangement.spacedBy(5.dp)) {
                                    if (!item.size.isNullOrBlank()) {
                                        Surface(shape = RoundedCornerShape(4.dp), color = SportSurfaceSubtle, border = BorderStroke(1.dp, SportLine)) {
                                            Text("Ukuran: ${item.size}", color = SportInkSecondary, fontSize = 10.sp,
                                                modifier = Modifier.padding(horizontal = 5.dp, vertical = 2.dp))
                                        }
                                    }
                                    if (!item.color.isNullOrBlank()) {
                                        Surface(shape = RoundedCornerShape(4.dp), color = SportSurfaceSubtle, border = BorderStroke(1.dp, SportLine)) {
                                            Text("${item.color}", color = SportInkSecondary, fontSize = 10.sp,
                                                modifier = Modifier.padding(horizontal = 5.dp, vertical = 2.dp))
                                        }
                                    }
                                }
                                Spacer(Modifier.height(4.dp))
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Text(formatRupiah(item.price), color = SportGreen, fontWeight = FontWeight.SemiBold, fontSize = 12.sp)
                                    Text(" × ${item.quantity}", color = SportMuted, fontSize = 12.sp)
                                }
                            }
                            Text(formatRupiah(item.subtotal), fontWeight = FontWeight.ExtraBold, color = SportInk, fontSize = 13.sp)
                        }
                    }
                }
            }

            // ── Payment Summary ──
            item {
                Surface(
                    shape = RoundedCornerShape(16.dp),
                    color = Color.White,
                    border = BorderStroke(1.dp, SportLine),
                    shadowElevation = 1.dp,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(Modifier.padding(16.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Surface(shape = CircleShape, color = SportGreenLight, modifier = Modifier.size(32.dp)) {
                                Box(contentAlignment = Alignment.Center) {
                                    Icon(Icons.Default.Receipt, null, tint = SportGreen, modifier = Modifier.size(16.dp))
                                }
                            }
                            Spacer(Modifier.width(10.dp))
                            Text("Ringkasan Pembayaran", fontWeight = FontWeight.Bold, fontSize = 14.sp, color = SportInk)
                        }
                        Spacer(Modifier.height(12.dp))
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("Subtotal Produk", color = SportMuted, fontSize = 13.sp)
                            Text(formatRupiah(o.subtotal), fontSize = 13.sp, fontWeight = FontWeight.Medium, color = SportInk)
                        }
                        Spacer(Modifier.height(6.dp))
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("Ongkos Kirim", color = SportMuted, fontSize = 13.sp)
                            Text(formatRupiah(o.shippingCost), fontSize = 13.sp, fontWeight = FontWeight.Medium, color = SportInk)
                        }
                        HorizontalDivider(modifier = Modifier.padding(vertical = 10.dp), color = SportLineLight)
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                            Text("Total Tagihan", fontWeight = FontWeight.Bold, fontSize = 14.sp, color = SportInk)
                            Text(formatRupiah(o.total), fontWeight = FontWeight.ExtraBold, color = SportGreen, fontSize = 18.sp)
                        }
                        Spacer(Modifier.height(8.dp))
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("Metode Pembayaran", color = SportMuted, fontSize = 12.5.sp)
                            Text(o.paymentMethod ?: "-", fontSize = 12.5.sp, fontWeight = FontWeight.SemiBold, color = SportInk)
                        }
                        Spacer(Modifier.height(4.dp))
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("Status Pembayaran", color = SportMuted, fontSize = 12.5.sp)
                            Text(
                                o.paymentStatus,
                                fontSize = 12.5.sp, fontWeight = FontWeight.Bold,
                                color = when {
                                    o.paymentStatus.contains("LUNAS", ignoreCase = true) -> SportSuccess
                                    o.paymentStatus.contains("TEMPAT", ignoreCase = true) -> SportInfo
                                    o.paymentStatus.contains("GAGAL", ignoreCase = true) -> SportError
                                    else -> SportWarning
                                }
                            )
                        }
                    }
                }
            }

            // ── Pay Now (Midtrans) Action ──
            if (o.paymentStatus == "MENUNGGU PEMBAYARAN" && o.status != "cancelled") {
                item {
                    Surface(
                        shape = RoundedCornerShape(16.dp),
                        color = SportWarningLight,
                        border = BorderStroke(1.dp, SportWarning.copy(alpha = 0.4f)),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(Modifier.padding(14.dp), horizontalAlignment = Alignment.CenterHorizontally) {
                            Text(
                                "Pembayaran Belum Selesai",
                                fontWeight = FontWeight.Bold, fontSize = 14.sp, color = Color(0xFFB45309)
                            )
                            Spacer(Modifier.height(4.dp))
                            Text(
                                "Selesaikan pembayaran sebelum kedaluwarsa.",
                                fontSize = 12.sp, color = Color(0xFF92400E), textAlign = TextAlign.Center
                            )
                            Spacer(Modifier.height(12.dp))
                            val paymentState by viewModel.paymentState.collectAsState()
                            val isPaying = paymentState is PaymentState.LoadingPayment
                            Button(
                                onClick = { onPayNow?.invoke(o.id) },
                                modifier = Modifier.fillMaxWidth().height(46.dp),
                                colors = ButtonDefaults.buttonColors(containerColor = SportGreen),
                                shape = RoundedCornerShape(12.dp),
                                enabled = onPayNow != null && !isPaying
                            ) {
                                if (isPaying) {
                                    CircularProgressIndicator(color = Color.White, modifier = Modifier.size(18.dp), strokeWidth = 2.dp)
                                    Spacer(Modifier.width(6.dp))
                                } else {
                                    Icon(Icons.Default.Payment, null, modifier = Modifier.size(16.dp))
                                    Spacer(Modifier.width(6.dp))
                                }
                                Text(
                                    if (isPaying) "Menghubungkan Midtrans..." else "Bayar Sekarang",
                                    fontWeight = FontWeight.Bold, fontSize = 13.sp
                                )
                            }
                            Spacer(Modifier.height(8.dp))
                            OutlinedButton(
                                onClick = { viewModel.checkPaymentStatus(o.id) },
                                modifier = Modifier.fillMaxWidth().height(42.dp),
                                shape = RoundedCornerShape(10.dp),
                                border = BorderStroke(1.dp, SportInfo),
                                colors = ButtonDefaults.outlinedButtonColors(contentColor = SportInfo)
                            ) {
                                Icon(Icons.Default.Refresh, null, modifier = Modifier.size(16.dp))
                                Spacer(Modifier.width(6.dp))
                                Text("Periksa Status Pembayaran", fontWeight = FontWeight.SemiBold, fontSize = 12.sp)
                            }
                        }
                    }
                }
            } else if (o.paymentStatus == "MENUNGGU PEMBAYARAN DI TEMPAT") {
                item {
                    Surface(
                        shape = RoundedCornerShape(14.dp),
                        color = SportInfoLight,
                        border = BorderStroke(1.dp, SportInfo.copy(alpha = 0.4f)),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Row(Modifier.padding(14.dp), verticalAlignment = Alignment.CenterVertically) {
                            Icon(Icons.Default.Info, null, tint = SportInfo, modifier = Modifier.size(20.dp))
                            Spacer(Modifier.width(10.dp))
                            Text(
                                "Pesanan COD aktif. Pembayaran dilakukan kepada kurir saat paket tiba.",
                                fontSize = 12.5.sp, color = SportInfo, lineHeight = 18.sp
                            )
                        }
                    }
                }
            }

            // ── Cancel Order ──
            if (o.status == "pending" && !o.paymentStatus.contains("LUNAS", ignoreCase = true)) {
                item {
                    OutlinedButton(
                        onClick = { viewModel.cancelOrder(o.id) },
                        modifier = Modifier.fillMaxWidth().height(46.dp),
                        shape = RoundedCornerShape(12.dp),
                        border = BorderStroke(1.5.dp, SportError),
                        colors = ButtonDefaults.outlinedButtonColors(contentColor = SportError)
                    ) {
                        Icon(Icons.Default.Cancel, null, modifier = Modifier.size(16.dp))
                        Spacer(Modifier.width(6.dp))
                        Text("Batalkan Pesanan", fontWeight = FontWeight.Bold)
                    }
                }
            }

            item { Spacer(Modifier.height(16.dp)) }
        }
    }

    // ── Midtrans Snap Pop-up ──
    val currentPaymentState by viewModel.paymentState.collectAsState()
    if (currentPaymentState is PaymentState.ReadyToPay) {
        val ready = currentPaymentState as PaymentState.ReadyToPay
        MidtransPaymentPopupDialog(
            redirectUrl = ready.redirectUrl,
            orderId = ready.orderId,
            onDismiss = {
                viewModel.resetPaymentState()
                viewModel.loadOrder(orderId)
            },
            onFinished = { id ->
                viewModel.onPaymentWebViewClosed(id)
                viewModel.resetPaymentState()
                viewModel.loadOrder(id)
            }
        )
    }
}

@Composable
fun StatusBadge(status: String) {
    val (bg, fg, label) = when (status.lowercase()) {
        "pending" -> Triple(SportWarningLight, SportWarning, "Menunggu")
        "processing" -> Triple(Color(0xFFEEF2FF), Color(0xFF4F46E5), "Diproses")
        "shipped" -> Triple(SportInfoLight, SportInfo, "Dikirim")
        "delivered" -> Triple(SportSuccessLight, SportSuccess, "Selesai")
        "cancelled" -> Triple(SportErrorLight, SportError, "Dibatalkan")
        else -> Triple(SportSurfaceSubtle, SportMuted, status.uppercase())
    }
    Surface(shape = RoundedCornerShape(8.dp), color = bg, border = BorderStroke(1.dp, fg.copy(alpha = 0.4f))) {
        Text(
            text = label,
            color = fg, fontSize = 11.sp, fontWeight = FontWeight.ExtraBold,
            modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp)
        )
    }
}
