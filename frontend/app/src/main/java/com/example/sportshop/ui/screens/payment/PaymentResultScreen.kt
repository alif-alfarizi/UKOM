package com.example.sportshop.ui.screens.payment

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Error
import androidx.compose.material.icons.filled.HourglassTop
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.sportshop.ui.components.ShopTopAppBar
import com.example.sportshop.ui.components.formatRupiah
import com.example.sportshop.ui.theme.*
import com.example.sportshop.viewmodel.OrderViewModel
import com.example.sportshop.viewmodel.PaymentState

private data class PaymentStatusUi(
    val title: String,
    val description: String,
    val icon: ImageVector,
    val color: Color,
    val bgColor: Color
)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PaymentResultScreen(
    orderId: Int,
    viewModel: OrderViewModel,
    onNavigateToHome: () -> Unit,
    onNavigateToOrderDetail: (orderId: Int) -> Unit,
    onPayAgain: (orderId: Int) -> Unit
) {
    val currentOrder by viewModel.currentOrder.collectAsState()
    val paymentState by viewModel.paymentState.collectAsState()
    val isLoading by viewModel.isLoading.collectAsState()

    LaunchedEffect(orderId) { viewModel.loadOrder(orderId) }

    val order = currentOrder
    val paymentStatus = order?.paymentStatus ?: "MENUNGGU PEMBAYARAN"

    val statusUi = when {
        paymentStatus.contains("LUNAS", ignoreCase = true) -> PaymentStatusUi(
            "Pembayaran Berhasil!", "Terima kasih! Pembayaran diterima dan pesanan segera diproses.",
            Icons.Default.CheckCircle, SportSuccess, SportSuccessLight
        )
        paymentStatus.contains("DIBATALKAN", ignoreCase = true) || order?.status == "cancelled" -> PaymentStatusUi(
            "Transaksi Dibatalkan", "Pesanan ini telah dibatalkan. Anda dapat melakukan pemesanan ulang kapan saja.",
            Icons.Default.Error, SportMuted, SportSurfaceSubtle
        )
        paymentStatus.contains("GAGAL", ignoreCase = true) || paymentStatus.contains("KEDALUWARSA", ignoreCase = true) -> PaymentStatusUi(
            "Pembayaran Gagal", "Pembayaran tidak dapat diselesaikan atau waktu pembayaran telah kedaluwarsa.",
            Icons.Default.Error, SportError, SportErrorLight
        )
        else -> PaymentStatusUi(
            "Menunggu Pembayaran", "Pesanan berhasil dibuat. Silakan selesaikan pembayaran sesuai instruksi Midtrans.",
            Icons.Default.HourglassTop, SportWarning, SportWarningLight
        )
    }

    val isChecking = paymentState is PaymentState.CheckingStatus || isLoading

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        topBar = { ShopTopAppBar(title = "Status Pembayaran") }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .padding(20.dp),
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Spacer(Modifier.height(16.dp))

            // ── Status Icon ──
            Surface(
                shape = CircleShape,
                color = statusUi.bgColor,
                modifier = Modifier.size(100.dp)
            ) {
                Box(contentAlignment = Alignment.Center, modifier = Modifier.fillMaxSize()) {
                    Icon(
                        imageVector = statusUi.icon,
                        contentDescription = statusUi.title,
                        tint = statusUi.color,
                        modifier = Modifier.size(56.dp)
                    )
                }
            }

            Spacer(Modifier.height(20.dp))

            Text(
                text = statusUi.title,
                fontWeight = FontWeight.ExtraBold,
                fontSize = 24.sp,
                color = statusUi.color,
                textAlign = TextAlign.Center
            )

            Spacer(Modifier.height(8.dp))

            Text(
                text = statusUi.description,
                fontSize = 13.sp,
                color = SportMuted,
                textAlign = TextAlign.Center,
                lineHeight = 20.sp,
                modifier = Modifier.padding(horizontal = 12.dp)
            )

            Spacer(Modifier.height(24.dp))

            // ── Transaction Detail Card ──
            Surface(
                shape = RoundedCornerShape(18.dp),
                color = Color.White,
                border = BorderStroke(1.dp, SportLine),
                shadowElevation = 1.dp,
                modifier = Modifier.fillMaxWidth()
            ) {
                Column(Modifier.padding(16.dp)) {
                    Text("Rincian Transaksi", fontWeight = FontWeight.Bold, fontSize = 14.sp, color = SportInk)
                    HorizontalDivider(modifier = Modifier.padding(vertical = 12.dp), color = SportLineLight)

                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("No. Pesanan", fontSize = 12.5.sp, color = SportMuted)
                        Text(order?.orderNumber ?: "-", fontSize = 12.5.sp, fontWeight = FontWeight.SemiBold, color = SportInk)
                    }
                    Spacer(Modifier.height(8.dp))
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("Metode Pembayaran", fontSize = 12.5.sp, color = SportMuted)
                        Text(order?.paymentMethod ?: "Midtrans", fontSize = 12.5.sp, fontWeight = FontWeight.SemiBold, color = SportInk)
                    }
                    Spacer(Modifier.height(8.dp))
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("Status Pembayaran", fontSize = 12.5.sp, color = SportMuted)
                        Text(paymentStatus, fontSize = 12.5.sp, fontWeight = FontWeight.Bold, color = statusUi.color)
                    }

                    HorizontalDivider(modifier = Modifier.padding(vertical = 12.dp), color = SportLineLight)

                    Row(
                        Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Text("Total Tagihan", fontSize = 13.sp, fontWeight = FontWeight.Bold, color = SportInk)
                        Text(
                            formatRupiah(order?.total ?: 0L),
                            fontSize = 18.sp, fontWeight = FontWeight.ExtraBold, color = SportGreen
                        )
                    }
                }
            }

            Spacer(Modifier.height(24.dp))

            // ── Check Status Button ──
            Button(
                onClick = { viewModel.checkPaymentStatus(orderId) },
                modifier = Modifier.fillMaxWidth().height(50.dp),
                shape = RoundedCornerShape(13.dp),
                colors = ButtonDefaults.buttonColors(containerColor = SportGreen),
                enabled = !isChecking
            ) {
                if (isChecking) {
                    CircularProgressIndicator(color = Color.White, modifier = Modifier.size(20.dp), strokeWidth = 2.dp)
                    Spacer(Modifier.width(8.dp))
                    Text("Memverifikasi ke Server...", fontSize = 13.sp, fontWeight = FontWeight.Bold)
                } else {
                    Icon(Icons.Default.Refresh, null, modifier = Modifier.size(18.dp))
                    Spacer(Modifier.width(8.dp))
                    Text("Periksa Status Terkini", fontSize = 13.sp, fontWeight = FontWeight.Bold)
                }
            }

            Spacer(Modifier.height(10.dp))

            // ── Pay Again (if still pending) ──
            if (paymentStatus.contains("MENUNGGU", ignoreCase = true) && order?.status != "cancelled") {
                Button(
                    onClick = { onPayAgain(orderId) },
                    modifier = Modifier.fillMaxWidth().height(50.dp),
                    shape = RoundedCornerShape(13.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = SportOrange)
                ) {
                    Text("Bayar Sekarang (Midtrans)", fontSize = 13.sp, fontWeight = FontWeight.Bold)
                }
                Spacer(Modifier.height(10.dp))
            }

            // ── View Order Detail ──
            OutlinedButton(
                onClick = { onNavigateToOrderDetail(orderId) },
                modifier = Modifier.fillMaxWidth().height(50.dp),
                shape = RoundedCornerShape(13.dp),
                border = BorderStroke(1.5.dp, SportGreen),
                colors = ButtonDefaults.outlinedButtonColors(contentColor = SportGreen)
            ) {
                Text("Lihat Detail Pesanan", fontSize = 13.sp, fontWeight = FontWeight.SemiBold)
            }

            Spacer(Modifier.height(10.dp))

            TextButton(
                onClick = onNavigateToHome,
                modifier = Modifier.fillMaxWidth()
            ) {
                Text("Kembali ke Beranda", fontSize = 13.sp, color = SportMuted)
            }

            Spacer(Modifier.height(24.dp))
        }
    }
}
