package com.example.sportshop.ui.screens.checkout

import androidx.activity.compose.BackHandler
import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.window.Dialog
import androidx.compose.ui.window.DialogProperties
import com.example.sportshop.data.api.ApiClient
import coil.compose.SubcomposeAsyncImage
import com.example.sportshop.data.model.CartItemModel
import com.example.sportshop.data.model.CreateOrderRequest
import com.example.sportshop.data.model.OrderModel
import com.example.sportshop.ui.components.formatRupiah
import com.example.sportshop.ui.components.ShopTopAppBar
import com.example.sportshop.ui.screens.payment.MidtransPaymentPopupDialog
import com.example.sportshop.ui.theme.*
import com.example.sportshop.viewmodel.CartViewModel
import com.example.sportshop.viewmodel.OrderViewModel
import com.example.sportshop.viewmodel.PaymentState

data class CourierOption(
    val id: String,
    val name: String,
    val cost: Long,
    val estimate: String
)

data class PaymentOptionItem(
    val id: String,
    val title: String,
    val subtitle: String,
    val instruction: String,
    val icon: ImageVector,
    val isCod: Boolean = false
)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun CheckoutScreen(
    cartViewModel: CartViewModel,
    orderViewModel: OrderViewModel,
    onBack: () -> Unit,
    onOrderSuccess: (Int) -> Unit,
    onNavigateToHome: () -> Unit = {},
    onLoginRequired: () -> Unit = {}
) {
    // Mode checkout: jika directCheckoutItem ada, checkout hanya untuk produk tersebut
    val directCheckoutItem by orderViewModel.directCheckoutItem.collectAsState()
    val isDirectCheckout = directCheckoutItem != null

    val cartItems by cartViewModel.items.collectAsState()

    // Sumber item checkout awal
    val initialItems: List<CartItemModel> = remember(isDirectCheckout, directCheckoutItem, cartItems) {
        if (isDirectCheckout && directCheckoutItem != null) {
            listOf(directCheckoutItem!!)
        } else {
            cartItems
        }
    }

    // State dinamis item checkout agar pengguna dapat mengubah kuantitas langsung di checkout
    val localCheckoutItems = remember(initialItems) {
        mutableStateListOf(*initialItems.toTypedArray())
    }

    // Pilihan kurir pengiriman
    val courierOptions = remember {
        listOf(
            CourierOption("jne", "JNE Regular", 15000L, "1-2 Hari Kerja"),
            CourierOption("jnt", "J&T Express", 18000L, "1-3 Hari Kerja"),
            CourierOption("sicepat", "SiCepat BEST", 22000L, "Besok Sampai"),
            CourierOption("grab", "GrabExpress Instant", 30000L, "3 Jam Tiba")
        )
    }
    var selectedCourier by remember { mutableStateOf(courierOptions[0]) }

    // 5 Metode Pembayaran: Online (Midtrans) + COD
    val paymentOptions = remember {
        listOf(
            PaymentOptionItem(
                id = "online",
                title = "Bayar Online (Midtrans)",
                subtitle = "Transfer Bank, VA, QRIS, GoPay, ShopeePay, dll.",
                instruction = "Halaman pembayaran Midtrans akan terbuka. Pilih metode spesifik (VA, QRIS, e-wallet, dll.) di sana.",
                icon = Icons.Default.Payment
            ),
            PaymentOptionItem(
                id = "cod",
                title = "Bayar di Tempat / COD",
                subtitle = "Bayar tunai ke kurir saat paket tiba",
                instruction = "Pembayaran tunai dilakukan kepada kurir saat pesanan tiba di alamat Anda. Siapkan uang pas.",
                icon = Icons.Default.LocalAtm,
                isCod = true
            )
        )
    }
    var selectedPaymentMethod by remember { mutableStateOf(paymentOptions[0].id) }

    // Form data penerima & pengiriman
    var recipientName by remember { mutableStateOf("Sheva") }
    var phone by remember { mutableStateOf("081298765432") }
    var address by remember { mutableStateOf("Jl. Gelora Bung Karno No. 10") }
    var city by remember { mutableStateOf("Jakarta Pusat") }
    var province by remember { mutableStateOf("DKI Jakarta") }
    var postalCode by remember { mutableStateOf("10270") }
    var notes by remember { mutableStateOf("Mohon dicek kembali ukuran dan warna sebelum dikirim.") }

    // State validasi form
    var validationError by remember { mutableStateOf<String?>(null) }
    var isSubmitted by remember { mutableStateOf(false) }

    // Perhitungan biaya dinamis
    val subtotal: Long = localCheckoutItems.sumOf { it.price * it.quantity }
    val shippingCost: Long = if (localCheckoutItems.isEmpty()) 0L else selectedCourier.cost
    val total: Long = subtotal + shippingCost

    val orderCreated by orderViewModel.orderCreated.collectAsState()
    val isLoading by orderViewModel.isLoading.collectAsState()
    val error by orderViewModel.error.collectAsState()
    val paymentState by orderViewModel.paymentState.collectAsState()

    // State dialog hasil pesanan (setelah order dibuat, sebelum ke WebView)
    var showResultDialog by remember { mutableStateOf(false) }
    var activeOrderResult by remember { mutableStateOf<OrderModel?>(null) }

    // Tangani kemunculan pesanan yang baru dibuat
    LaunchedEffect(orderCreated) {
        if (orderCreated != null) {
            activeOrderResult = orderCreated
            if (!isDirectCheckout) {
                cartViewModel.clearCart()
            }
            // Untuk COD tampilkan konfirmasi dialog, untuk online pembayaran otomatis membuka WebView saat ReadyToPay
            if (selectedPaymentMethod == "cod") {
                showResultDialog = true
            }
        }
    }

    // Jika pembayaran online dan Snap token sudah siap, otomatis bersihkan keranjang & form
    LaunchedEffect(paymentState) {
        if (paymentState is PaymentState.ReadyToPay) {
            showResultDialog = false
            orderViewModel.clearOrderCreated()
            if (isDirectCheckout) orderViewModel.clearDirectCheckout()
        }
    }

    // Handle tombol Hardware Back
    BackHandler {
        if (showResultDialog) {
            showResultDialog = false
            orderViewModel.clearOrderCreated()
            if (isDirectCheckout) orderViewModel.clearDirectCheckout()
            onBack()
        } else {
            if (isDirectCheckout) orderViewModel.clearDirectCheckout()
            onBack()
        }
    }

    fun validateForm(): Boolean {
        isSubmitted = true
        if (localCheckoutItems.isEmpty()) {
            validationError = "Tidak ada produk untuk dicheckout!"
            return false
        }
        if (recipientName.trim().isBlank()) {
            validationError = "Nama penerima wajib diisi!"
            return false
        }
        if (phone.trim().isBlank() || phone.trim().length < 8) {
            validationError = "Nomor telepon wajib diisi minimal 8 digit angka!"
            return false
        }
        if (address.trim().isBlank()) {
            validationError = "Alamat lengkap wajib diisi!"
            return false
        }
        if (city.trim().isBlank()) {
            validationError = "Kota / Kabupaten wajib diisi!"
            return false
        }
        if (postalCode.trim().isBlank()) {
            validationError = "Kode pos wajib diisi!"
            return false
        }
        if (selectedPaymentMethod.isBlank()) {
            validationError = "Pilih salah satu metode pembayaran!"
            return false
        }
        validationError = null
        return true
    }

    fun handleBayarSekarang() {
        if (!validateForm() || isLoading) return

        val directItemDto = if (isDirectCheckout && directCheckoutItem != null) {
            com.example.sportshop.data.model.DirectItemRequest(
                productId = directCheckoutItem!!.productId,
                quantity = localCheckoutItems.firstOrNull()?.quantity ?: directCheckoutItem!!.quantity,
                size = directCheckoutItem!!.size,
                color = directCheckoutItem!!.color
            )
        } else null

        orderViewModel.checkout(
            request = CreateOrderRequest(
                shippingName = recipientName.trim(),
                address = address.trim(),
                city = city.trim(),
                province = province.trim().ifBlank { "DKI Jakarta" },
                postalCode = postalCode.trim(),
                phone = phone.trim(),
                paymentMethod = selectedPaymentMethod,
                courier = "${selectedCourier.name} (${selectedCourier.estimate})",
                shippingCost = selectedCourier.cost.toInt(),
                notes = notes.trim().ifBlank { null },
                directItem = directItemDto
            )
        )
    }

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        topBar = {
            ShopTopAppBar(
                title = if (isDirectCheckout) "Checkout Langsung" else "Checkout Pesanan",
                onBack = {
                    if (isDirectCheckout) orderViewModel.clearDirectCheckout()
                    onBack()
                }
            )
        },
        bottomBar = {
            Surface(
                color = Color.White,
                shadowElevation = 10.dp,
                modifier = Modifier.fillMaxWidth()
            ) {
                Column(modifier = Modifier.padding(16.dp)) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column {
                            Text("Total Pembayaran", fontSize = 12.sp, color = Color.Gray)
                            Text(
                                text = formatRupiah(total),
                                fontSize = 21.sp,
                                fontWeight = FontWeight.ExtraBold,
                                color = SportGreen
                            )
                        }

                        Button(
                            onClick = { handleBayarSekarang() },
                            modifier = Modifier
                                .height(50.dp)
                                .defaultMinSize(minWidth = 160.dp),
                            enabled = !isLoading && localCheckoutItems.isNotEmpty(),
                            shape = RoundedCornerShape(12.dp),
                            colors = ButtonDefaults.buttonColors(containerColor = SportGreen)
                        ) {
                            if (isLoading) {
                                CircularProgressIndicator(color = Color.White, modifier = Modifier.size(22.dp), strokeWidth = 2.dp)
                            } else {
                                Icon(Icons.Default.Payment, null, modifier = Modifier.size(18.dp))
                                Spacer(Modifier.width(6.dp))
                                Text("Bayar Sekarang", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                            }
                        }
                    }
                }
            }
        }
    ) { padding ->
        Box(
            modifier = Modifier.fillMaxSize().padding(padding),
            contentAlignment = Alignment.TopCenter
        ) {
        Column(
            modifier = Modifier
                .widthIn(max = 760.dp)
                .fillMaxWidth()
                .background(MaterialTheme.colorScheme.background)
                .verticalScroll(rememberScrollState())
                .padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(14.dp)
        ) {
            // Banner Keamanan
            Surface(
                shape = RoundedCornerShape(12.dp),
                color = SportGreenLight,
                border = BorderStroke(1.dp, SportGreen.copy(alpha = 0.3f)),
                modifier = Modifier.fillMaxWidth()
            ) {
                Row(
                    modifier = Modifier.padding(12.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Icon(Icons.Default.Shield, null, tint = SportGreen, modifier = Modifier.size(22.dp))
                    Spacer(Modifier.width(8.dp))
                    Column {
                        Text(
                            text = "Pembayaran Aman via Midtrans",
                            fontSize = 12.sp, fontWeight = FontWeight.Bold, color = SportGreenDark
                        )
                        Text(
                            text = "Data Anda diproses langsung oleh Midtrans. SportShop tidak menyimpan info kartu atau PIN.",
                            fontSize = 11.sp, color = SportGreen, lineHeight = 15.sp
                        )
                    }
                }
            }

            // Pesan Error Validasi atau ViewModel
            val activeError = validationError ?: error
            if (activeError != null) {
                Surface(
                    shape = RoundedCornerShape(10.dp),
                    color = SportErrorLight,
                    border = BorderStroke(1.dp, SportError.copy(alpha = 0.4f)),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(
                        modifier = Modifier.padding(12.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Icon(Icons.Default.ErrorOutline, null, tint = SportError, modifier = Modifier.size(20.dp))
                        Spacer(Modifier.width(8.dp))
                        Text(activeError, color = SportError, fontSize = 13.sp, fontWeight = FontWeight.Medium)
                    }
                }
            }

            // 1. DAFTAR BARANG (Nama, Ukuran, Warna, Harga & Kontrol Jumlah Barang)
            CheckoutSectionCard(
                title = if (isDirectCheckout) "Produk Dibeli (Beli Langsung)" else "Daftar Produk (${localCheckoutItems.size} item)",
                icon = Icons.Default.ShoppingBag
            ) {
                if (localCheckoutItems.isEmpty()) {
                    Text(
                        text = "Tidak ada produk dalam daftar checkout.",
                        color = Color.Gray,
                        fontSize = 13.sp,
                        modifier = Modifier.padding(vertical = 8.dp)
                    )
                } else {
                    localCheckoutItems.forEachIndexed { index, item ->
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(vertical = 6.dp),
                            verticalAlignment = Alignment.Top
                        ) {
                            // Gambar Produk
                            Box(
                                modifier = Modifier
                                    .size(72.dp)
                                    .clip(RoundedCornerShape(8.dp))
                                    .background(Color(0xFFE5E7EB)),
                                contentAlignment = Alignment.Center
                            ) {
                                SubcomposeAsyncImage(
                                    model = ApiClient.resolveUrl(item.imageUrl),
                                    contentDescription = item.name,
                                    modifier = Modifier.fillMaxSize(),
                                    contentScale = ContentScale.Fit,
                                    alignment = Alignment.Center,
                                    loading = {
                                        Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                                            CircularProgressIndicator(modifier = Modifier.size(18.dp), color = SportGreen)
                                        }
                                    },
                                    error = {
                                        Text("⚽", fontSize = 28.sp)
                                    }
                                )
                            }

                            Spacer(Modifier.width(12.dp))

                            // Rincian Produk: Nama, Ukuran, Warna, Harga, & Kontrol Kuantitas
                            Column(modifier = Modifier.weight(1f)) {
                                // Nama Produk
                                Text(
                                    text = item.name,
                                    fontWeight = FontWeight.Bold,
                                    fontSize = 14.sp,
                                    color = Color(0xFF111827),
                                    maxLines = 2,
                                    overflow = TextOverflow.Ellipsis
                                )

                                Spacer(Modifier.height(4.dp))

                                // Ukuran & Warna
                                Row(
                                    verticalAlignment = Alignment.CenterVertically,
                                    horizontalArrangement = Arrangement.spacedBy(6.dp)
                                ) {
                                    if (!item.size.isNullOrBlank()) {
                                        Surface(
                                            color = Color(0xFFF3F4F6),
                                            shape = RoundedCornerShape(4.dp)
                                        ) {
                                            Text(
                                                text = "Ukuran: ${item.size}",
                                                fontSize = 11.sp,
                                                color = Color(0xFF374151),
                                                modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp),
                                                fontWeight = FontWeight.Medium
                                            )
                                        }
                                    }
                                    if (!item.color.isNullOrBlank()) {
                                        Surface(
                                            color = Color(0xFFF3F4F6),
                                            shape = RoundedCornerShape(4.dp)
                                        ) {
                                            Text(
                                                text = "Warna: ${item.color}",
                                                fontSize = 11.sp,
                                                color = Color(0xFF374151),
                                                modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp),
                                                fontWeight = FontWeight.Medium
                                            )
                                        }
                                    }
                                }

                                Spacer(Modifier.height(4.dp))

                                // Harga Satuan dari Data Produk Aplikasi
                                Text(
                                    text = "Harga: ${formatRupiah(item.price)}",
                                    fontSize = 12.sp,
                                    color = Color(0xFF4B5563),
                                    fontWeight = FontWeight.Medium
                                )

                                Spacer(Modifier.height(8.dp))

                                // Kontrol Jumlah Barang (- qty +) dan Subtotal
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically
                                ) {
                                    Row(
                                        verticalAlignment = Alignment.CenterVertically,
                                        horizontalArrangement = Arrangement.spacedBy(4.dp)
                                    ) {
                                        // Tombol Kurang Kuantitas
                                        Box(
                                            modifier = Modifier
                                                .size(40.dp)
                                                .clickable(
                                                    enabled = item.quantity > 1,
                                                    role = Role.Button,
                                                    onClickLabel = "Kurangi jumlah produk"
                                                ) {
                                                if (item.quantity > 1) {
                                                    val newQty = item.quantity - 1
                                                    localCheckoutItems[index] = item.copy(
                                                        quantity = newQty,
                                                        subtotal = item.price * newQty
                                                    )
                                                }
                                            },
                                                contentAlignment = Alignment.Center
                                        ) {
                                            Box(
                                                modifier = Modifier
                                                    .size(28.dp)
                                                    .border(
                                                        1.dp,
                                                        if (item.quantity > 1) Color(0xFFD1D5DB) else Color(0xFFE5E7EB),
                                                        RoundedCornerShape(6.dp)
                                                    ),
                                                contentAlignment = Alignment.Center
                                            ) {
                                                Text("−", fontSize = 13.sp, fontWeight = FontWeight.Bold, color = if (item.quantity > 1) Color(0xFF374151) else Color.LightGray)
                                            }
                                        }

                                        // Kuantitas Text
                                        Text(
                                            text = "${item.quantity}",
                                            fontWeight = FontWeight.Bold,
                                            fontSize = 13.sp,
                                            modifier = Modifier.padding(horizontal = 2.dp)
                                        )

                                        // Tombol Tambah Kuantitas (dibatasi stok produk)
                                        val canIncrease = item.stock > 0 && item.quantity < item.stock
                                        Box(
                                            modifier = Modifier
                                                .size(40.dp)
                                                .clickable(
                                                    enabled = canIncrease,
                                                    role = Role.Button,
                                                    onClickLabel = "Tambah jumlah produk"
                                                ) {
                                                if (canIncrease) {
                                                    val newQty = item.quantity + 1
                                                    localCheckoutItems[index] = item.copy(
                                                        quantity = newQty,
                                                        subtotal = item.price * newQty
                                                    )
                                                }
                                            },
                                                contentAlignment = Alignment.Center
                                        ) {
                                            Box(
                                                modifier = Modifier
                                                    .size(28.dp)
                                                    .border(
                                                        1.dp,
                                                        if (canIncrease) SportGreen else Color(0xFFE5E7EB),
                                                        RoundedCornerShape(6.dp)
                                                    ),
                                                contentAlignment = Alignment.Center
                                            ) {
                                                Text("+", fontSize = 13.sp, fontWeight = FontWeight.Bold, color = if (canIncrease) SportGreen else Color.LightGray)
                                            }
                                        }
                                    }

                                    // Subtotal Produk
                                    Text(
                                        text = formatRupiah(item.subtotal),
                                        fontWeight = FontWeight.ExtraBold,
                                        fontSize = 14.sp,
                                        color = SportGreen
                                    )
                                }
                            }
                        }
                        if (index < localCheckoutItems.size - 1) {
                            HorizontalDivider(modifier = Modifier.padding(vertical = 8.dp), color = Color(0xFFF3F4F6))
                        }
                    }
                }
            }

            // 2. ALAMAT PENGIRIMAN & PENERIMA (Validasi Field Wajib)
            CheckoutSectionCard(title = "Alamat Pengiriman", icon = Icons.Default.LocationOn) {
                OutlinedTextField(
                    value = recipientName,
                    onValueChange = {
                        recipientName = it
                        validationError = null
                    },
                    label = { Text("Nama Penerima *") },
                    isError = isSubmitted && recipientName.trim().isBlank(),
                    supportingText = if (isSubmitted && recipientName.trim().isBlank()) {
                        { Text("Nama penerima wajib diisi", color = Color.Red) }
                    } else null,
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true,
                    shape = RoundedCornerShape(10.dp)
                )
                Spacer(Modifier.height(8.dp))
                OutlinedTextField(
                    value = phone,
                    onValueChange = {
                        phone = it
                        validationError = null
                    },
                    label = { Text("Nomor Telepon / WhatsApp *") },
                    isError = isSubmitted && (phone.trim().isBlank() || phone.trim().length < 8),
                    supportingText = if (isSubmitted && (phone.trim().isBlank() || phone.trim().length < 8)) {
                        { Text("Nomor telepon minimal 8 digit", color = Color.Red) }
                    } else null,
                    modifier = Modifier.fillMaxWidth(),
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                    singleLine = true,
                    shape = RoundedCornerShape(10.dp)
                )
                Spacer(Modifier.height(8.dp))
                OutlinedTextField(
                    value = address,
                    onValueChange = {
                        address = it
                        validationError = null
                    },
                    label = { Text("Alamat Lengkap (Jalan, RT/RW, No. Rumah) *") },
                    isError = isSubmitted && address.trim().isBlank(),
                    supportingText = if (isSubmitted && address.trim().isBlank()) {
                        { Text("Alamat lengkap tidak boleh kosong", color = Color.Red) }
                    } else null,
                    modifier = Modifier.fillMaxWidth(),
                    maxLines = 2,
                    shape = RoundedCornerShape(10.dp)
                )
                Spacer(Modifier.height(8.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    OutlinedTextField(
                        value = city,
                        onValueChange = {
                            city = it
                            validationError = null
                        },
                        label = { Text("Kota / Kab *") },
                        isError = isSubmitted && city.trim().isBlank(),
                        modifier = Modifier.weight(1.2f),
                        singleLine = true,
                        shape = RoundedCornerShape(10.dp)
                    )
                    OutlinedTextField(
                        value = postalCode,
                        onValueChange = {
                            postalCode = it
                            validationError = null
                        },
                        label = { Text("Kode Pos *") },
                        isError = isSubmitted && postalCode.trim().isBlank(),
                        modifier = Modifier.weight(0.8f),
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        singleLine = true,
                        shape = RoundedCornerShape(10.dp)
                    )
                }
                Spacer(Modifier.height(8.dp))
                OutlinedTextField(
                    value = province,
                    onValueChange = { province = it },
                    label = { Text("Provinsi") },
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true,
                    shape = RoundedCornerShape(10.dp)
                )
            }

            // 3. PILIHAN JASA PENGIRIMAN
            CheckoutSectionCard(title = "Pilihan Jasa Kurir", icon = Icons.Default.LocalShipping) {
                courierOptions.forEach { courier ->
                    val isSelected = selectedCourier.id == courier.id
                    Surface(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(vertical = 4.dp)
                            .clip(RoundedCornerShape(10.dp))
                            .clickable { selectedCourier = courier },
                        color = if (isSelected) SportGreen.copy(alpha = 0.08f) else Color(0xFFF9FAFB),
                        shape = RoundedCornerShape(10.dp),
                        border = if (isSelected) BorderStroke(1.dp, SportGreen) else null
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(horizontal = 8.dp, vertical = 6.dp),
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            RadioButton(
                                selected = isSelected,
                                onClick = { selectedCourier = courier },
                                colors = RadioButtonDefaults.colors(selectedColor = SportGreen)
                            )
                            Spacer(Modifier.width(4.dp))
                            Column(modifier = Modifier.weight(1f)) {
                                Text(courier.name, fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
                                Text("Estimasi: ${courier.estimate}", fontSize = 11.sp, color = Color.Gray)
                            }
                            Text(
                                text = formatRupiah(courier.cost),
                                fontSize = 13.sp,
                                fontWeight = FontWeight.Bold,
                                color = SportGreen
                            )
                        }
                    }
                }
            }

            // 4. PILIHAN METODE PEMBAYARAN
            CheckoutSectionCard(title = "Metode Pembayaran", icon = Icons.Default.Payment) {
                Text(
                    text = "Pilih metode pembayaran:",
                    fontSize = 12.sp,
                    color = Color(0xFF4B5563),
                    modifier = Modifier.padding(bottom = 6.dp)
                )

                paymentOptions.forEach { option ->
                    val isSelected = selectedPaymentMethod == option.id
                    Surface(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(vertical = 4.dp)
                            .clip(RoundedCornerShape(10.dp))
                            .clickable { selectedPaymentMethod = option.id },
                        color = if (isSelected) SportGreen.copy(alpha = 0.08f) else Color(0xFFF9FAFB),
                        shape = RoundedCornerShape(10.dp),
                        border = if (isSelected) BorderStroke(1.5.dp, SportGreen) else null
                    ) {
                        Column(modifier = Modifier.padding(10.dp)) {
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                RadioButton(
                                    selected = isSelected,
                                    onClick = { selectedPaymentMethod = option.id },
                                    colors = RadioButtonDefaults.colors(selectedColor = SportGreen)
                                )
                                Spacer(Modifier.width(4.dp))
                                Icon(
                                    imageVector = option.icon,
                                    contentDescription = option.title,
                                    tint = if (isSelected) SportGreen else Color(0xFF4B5563),
                                    modifier = Modifier.size(22.dp)
                                )
                                Spacer(Modifier.width(10.dp))
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(
                                        text = option.title,
                                        fontWeight = FontWeight.Bold,
                                        fontSize = 13.sp,
                                        color = if (isSelected) SportGreen else Color(0xFF111827)
                                    )
                                    Text(
                                        text = option.subtitle,
                                        fontSize = 11.sp,
                                        color = Color.Gray
                                    )
                                }
                            }

                            // Tampilkan instruksi sesuai metode yang dipilih
                            if (isSelected) {
                                Spacer(Modifier.height(6.dp))
                                Card(
                                    colors = CardDefaults.cardColors(containerColor = Color.White),
                                    shape = RoundedCornerShape(8.dp),
                                    modifier = Modifier.fillMaxWidth().padding(start = 32.dp)
                                ) {
                                    Column(Modifier.padding(8.dp)) {
                                        Text(
                                            text = option.instruction,
                                            fontSize = 11.sp,
                                            color = Color(0xFF374151),
                                            lineHeight = 15.sp
                                        )
                                        if (option.isCod) {
                                            Spacer(Modifier.height(2.dp))
                                            Text(
                                                text = "✓ Pembayaran tunai dilakukan saat pesanan diterima.",
                                                fontSize = 11.sp,
                                                color = SportOrange,
                                                fontWeight = FontWeight.Bold
                                            )
                                        } else {
                                            Spacer(Modifier.height(2.dp))
                                            Text(
                                                text = "✓ Halaman pembayaran Midtrans akan terbuka setelah pesanan dibuat.",
                                                fontSize = 11.sp,
                                                color = SportGreen,
                                                fontWeight = FontWeight.SemiBold
                                            )
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            // 5. CATATAN PESANAN
            CheckoutSectionCard(title = "Catatan untuk Penjual (Opsional)", icon = Icons.Default.Info) {
                OutlinedTextField(
                    value = notes,
                    onValueChange = { notes = it },
                    placeholder = { Text("Contoh: Titipkan di satpam, paket mudah pecah...") },
                    modifier = Modifier.fillMaxWidth(),
                    maxLines = 2,
                    shape = RoundedCornerShape(10.dp)
                )
            }

            // 6. RINCIAN BIAYA & TOTAL PEMBAYARAN
            CheckoutSectionCard(title = "Rincian Biaya", icon = Icons.Default.Receipt) {
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("Subtotal Produk (${localCheckoutItems.sumOf { it.quantity }} barang)", color = Color(0xFF4B5563), fontSize = 13.sp)
                    Text(formatRupiah(subtotal), fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
                }
                Spacer(Modifier.height(6.dp))
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("Biaya Pengiriman (${selectedCourier.name})", color = Color(0xFF4B5563), fontSize = 13.sp)
                    Text(formatRupiah(shippingCost), fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
                }
                Spacer(Modifier.height(6.dp))
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("Biaya Layanan & Asuransi", color = Color(0xFF4B5563), fontSize = 13.sp)
                    Text("GRATIS", color = SportGreen, fontWeight = FontWeight.Bold, fontSize = 12.sp)
                }
                HorizontalDivider(modifier = Modifier.padding(vertical = 10.dp))
                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                    Text("Total Pembayaran", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                    Text(
                        text = formatRupiah(total),
                        fontWeight = FontWeight.ExtraBold,
                        color = SportGreen,
                        fontSize = 18.sp
                    )
                }
            }

            Spacer(Modifier.height(24.dp))
        }
        }
    }

    // DIALOG HASIL PESANAN (setelah order berhasil dibuat)
    if (showResultDialog && activeOrderResult != null) {
        val currentOrder = activeOrderResult!!
        val isCodOrder = currentOrder.paymentMethod?.equals("cod", ignoreCase = true) == true
        val isOnlineOrder = !isCodOrder

        Dialog(
            onDismissRequest = { /* Diwajibkan memilih tombol aksi */ },
            properties = DialogProperties(dismissOnBackPress = false, dismissOnClickOutside = false)
        ) {
            Card(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(8.dp),
                shape = RoundedCornerShape(20.dp),
                colors = CardDefaults.cardColors(containerColor = Color.White),
                elevation = CardDefaults.cardElevation(defaultElevation = 8.dp)
            ) {
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .verticalScroll(rememberScrollState())
                        .padding(20.dp),
                    horizontalAlignment = Alignment.CenterHorizontally
                ) {
                    // Icon Status
                    Box(
                        modifier = Modifier
                            .size(64.dp)
                            .background(
                                color = if (isCodOrder) Color(0xFFE3F2FD) else Color(0xFFFFF3E0),
                                shape = CircleShape
                            ),
                        contentAlignment = Alignment.Center
                    ) {
                        Icon(
                            imageVector = if (isCodOrder) Icons.Default.CheckCircle else Icons.Default.Payment,
                            contentDescription = null,
                            tint = if (isCodOrder) Color(0xFF1976D2) else SportOrange,
                            modifier = Modifier.size(36.dp)
                        )
                    }

                    Spacer(Modifier.height(12.dp))

                    Text(
                        text = if (isCodOrder) "Pesanan COD Berhasil Dibuat" else "Pesanan Dibuat — Lanjutkan Bayar",
                        fontSize = 17.sp,
                        fontWeight = FontWeight.ExtraBold,
                        color = Color(0xFF111827),
                        textAlign = TextAlign.Center
                    )

                    Spacer(Modifier.height(4.dp))

                    Text(
                        text = "Nomor Pesanan: ${currentOrder.orderNumber}",
                        fontSize = 12.sp,
                        fontWeight = FontWeight.Bold,
                        color = SportGreen
                    )

                    Spacer(Modifier.height(14.dp))

                    // Badge Status
                    Row(
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Surface(
                            color = if (isCodOrder) Color(0xFF1976D2).copy(alpha = 0.12f) else SportOrange.copy(alpha = 0.15f),
                            shape = RoundedCornerShape(6.dp)
                        ) {
                            Text(
                                text = currentOrder.paymentStatus,
                                color = if (isCodOrder) Color(0xFF1976D2) else SportOrange,
                                fontWeight = FontWeight.Bold,
                                fontSize = 11.sp,
                                modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp)
                            )
                        }

                        Surface(
                            color = Color(0xFFF3F4F6),
                            shape = RoundedCornerShape(6.dp)
                        ) {
                            Text(
                                text = "Status: ${currentOrder.status.uppercase()}",
                                color = Color(0xFF4B5563),
                                fontWeight = FontWeight.SemiBold,
                                fontSize = 11.sp,
                                modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp)
                            )
                        }
                    }

                    Spacer(Modifier.height(16.dp))

                    // Ringkasan Produk
                    Card(
                        modifier = Modifier.fillMaxWidth(),
                        colors = CardDefaults.cardColors(containerColor = Color(0xFFF9FAFB)),
                        shape = RoundedCornerShape(12.dp)
                    ) {
                        Column(Modifier.padding(12.dp)) {
                            Text("Rincian Pesanan", fontWeight = FontWeight.Bold, fontSize = 12.sp, color = Color.Gray)
                            Spacer(Modifier.height(6.dp))
                            currentOrder.items?.forEach { itm ->
                                Row(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .padding(vertical = 3.dp),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically
                                ) {
                                    Column(Modifier.weight(1f)) {
                                        Text(itm.productName, fontWeight = FontWeight.SemiBold, fontSize = 12.sp, maxLines = 1, overflow = TextOverflow.Ellipsis)
                                        Text(
                                            text = buildString {
                                                if (!itm.size.isNullOrBlank()) append("Ukuran: ${itm.size}")
                                                if (!itm.color.isNullOrBlank()) {
                                                    if (isNotEmpty()) append(" • ")
                                                    append("Warna: ${itm.color}")
                                                }
                                                if (isNotEmpty()) append(" • ")
                                                append("${itm.quantity}x")
                                            },
                                            fontSize = 10.sp,
                                            color = Color.Gray
                                        )
                                    }
                                    Text(formatRupiah(itm.subtotal), fontWeight = FontWeight.Bold, fontSize = 12.sp)
                                }
                            }
                            HorizontalDivider(modifier = Modifier.padding(vertical = 8.dp))
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                Text("Metode Bayar", fontSize = 11.sp, color = Color.Gray)
                                Text(
                                    if (isCodOrder) "Bayar di Tempat (COD)" else "Online via Midtrans",
                                    fontSize = 11.sp, fontWeight = FontWeight.Medium
                                )
                            }
                            Spacer(Modifier.height(4.dp))
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                Text("Total Tagihan", fontWeight = FontWeight.Bold, fontSize = 13.sp)
                                Text(formatRupiah(currentOrder.total), fontWeight = FontWeight.ExtraBold, color = SportGreen, fontSize = 14.sp)
                            }
                        }
                    }

                    Spacer(Modifier.height(16.dp))

                    // Instruksi berdasarkan metode
                    if (isOnlineOrder) {
                        Card(
                            colors = CardDefaults.cardColors(containerColor = Color(0xFFFFF3E0)),
                            shape = RoundedCornerShape(10.dp),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Column(Modifier.padding(10.dp), horizontalAlignment = Alignment.CenterHorizontally) {
                                Text(
                                    text = "Langkah berikutnya: Selesaikan pembayaran via Midtrans",
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.Bold,
                                    color = Color(0xFFF57F17),
                                    textAlign = TextAlign.Center
                                )
                                Spacer(Modifier.height(8.dp))

                                val loadingPayment = paymentState is PaymentState.LoadingPayment
                                Button(
                                    onClick = {
                                        val state = paymentState
                                        if (state is PaymentState.ReadyToPay) {
                                            showResultDialog = false
                                            orderViewModel.clearOrderCreated()
                                            if (isDirectCheckout) orderViewModel.clearDirectCheckout()
                                            onOrderSuccess(currentOrder.id)
                                        } else {
                                            orderViewModel.startPayment(currentOrder.id)
                                        }
                                    },
                                    modifier = Modifier.fillMaxWidth().height(42.dp),
                                    colors = ButtonDefaults.buttonColors(containerColor = SportGreen),
                                    shape = RoundedCornerShape(8.dp),
                                    enabled = !loadingPayment
                                ) {
                                    if (loadingPayment) {
                                        CircularProgressIndicator(color = Color.White, modifier = Modifier.size(18.dp), strokeWidth = 2.dp)
                                        Spacer(Modifier.width(6.dp))
                                    } else {
                                        Icon(Icons.Default.Payment, null, modifier = Modifier.size(16.dp))
                                        Spacer(Modifier.width(4.dp))
                                    }
                                    Text("Lanjut ke Pembayaran", fontSize = 12.sp, fontWeight = FontWeight.Bold)
                                }
                            }
                        }
                        Spacer(Modifier.height(10.dp))

                        OutlinedButton(
                            onClick = {
                                showResultDialog = false
                                orderViewModel.clearOrderCreated()
                                if (isDirectCheckout) orderViewModel.clearDirectCheckout()
                                onNavigateToHome()
                            },
                            modifier = Modifier.fillMaxWidth().height(42.dp),
                            shape = RoundedCornerShape(10.dp),
                            border = BorderStroke(1.dp, Color.Gray),
                            colors = ButtonDefaults.outlinedButtonColors(contentColor = Color.Gray)
                        ) {
                            Text("Bayar Nanti (Lihat Riwayat)", fontSize = 12.sp, fontWeight = FontWeight.Medium)
                        }
                    } else {
                        // COD: Keterangan & 2 tombol navigasi
                        Card(
                            colors = CardDefaults.cardColors(containerColor = Color(0xFFE3F2FD)),
                            shape = RoundedCornerShape(10.dp),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Row(Modifier.padding(10.dp), verticalAlignment = Alignment.CenterVertically) {
                                Icon(Icons.Default.Info, null, tint = Color(0xFF1976D2), modifier = Modifier.size(20.dp))
                                Spacer(Modifier.width(8.dp))
                                Text(
                                    text = "Pesanan COD segera diproses. Pembayaran dilakukan kepada kurir saat paket tiba di alamat Anda.",
                                    fontSize = 11.sp,
                                    color = Color(0xFF0D47A1),
                                    lineHeight = 15.sp
                                )
                            }
                        }
                        Spacer(Modifier.height(14.dp))

                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.spacedBy(10.dp)
                        ) {
                            OutlinedButton(
                                onClick = {
                                    showResultDialog = false
                                    orderViewModel.clearOrderCreated()
                                    if (isDirectCheckout) orderViewModel.clearDirectCheckout()
                                    onNavigateToHome()
                                },
                                modifier = Modifier.weight(1f).height(46.dp),
                                shape = RoundedCornerShape(10.dp),
                                border = BorderStroke(1.dp, SportGreen),
                                colors = ButtonDefaults.outlinedButtonColors(contentColor = SportGreen)
                            ) {
                                Text("Ke Beranda", fontSize = 13.sp, fontWeight = FontWeight.Bold)
                            }

                            Button(
                                onClick = {
                                    showResultDialog = false
                                    val targetId = currentOrder.id
                                    orderViewModel.clearOrderCreated()
                                    if (isDirectCheckout) orderViewModel.clearDirectCheckout()
                                    onOrderSuccess(targetId)
                                },
                                modifier = Modifier.weight(1f).height(46.dp),
                                shape = RoundedCornerShape(10.dp),
                                colors = ButtonDefaults.buttonColors(containerColor = SportGreen)
                            ) {
                                Text("Lihat Pesanan", fontSize = 13.sp, fontWeight = FontWeight.Bold)
                            }
                        }
                    }
                }
            }
        }
    }

    // ── POP-UP PEMILIHAN PEMBAYARAN MIDTRANS (SNAP MODAL DIALOG) ─────────────────
    if (paymentState is PaymentState.ReadyToPay) {
        val ready = paymentState as PaymentState.ReadyToPay
        MidtransPaymentPopupDialog(
            redirectUrl = ready.redirectUrl,
            orderId = ready.orderId,
            onDismiss = {
                orderViewModel.resetPaymentState()
                onOrderSuccess(ready.orderId)
            },
            onFinished = { orderId ->
                orderViewModel.onPaymentWebViewClosed(orderId)
                onOrderSuccess(orderId)
            }
        )
    }

    // ── DIALOG LOADING SAAT MENYIAPKAN MIDTRANS ──────────────────────────────────
    if (paymentState is PaymentState.CreatingOrder || paymentState is PaymentState.LoadingPayment) {
        Dialog(
            onDismissRequest = { /* jangan dismiss saat proses sedang berjalan */ },
            properties = DialogProperties(dismissOnBackPress = false, dismissOnClickOutside = false)
        ) {
            Card(
                shape = RoundedCornerShape(20.dp),
                colors = CardDefaults.cardColors(containerColor = Color.White),
                modifier = Modifier.padding(16.dp),
                elevation = CardDefaults.cardElevation(defaultElevation = 8.dp)
            ) {
                Column(
                    modifier = Modifier.padding(24.dp),
                    horizontalAlignment = Alignment.CenterHorizontally
                ) {
                    CircularProgressIndicator(color = SportGreen, modifier = Modifier.size(44.dp), strokeWidth = 3.dp)
                    Spacer(Modifier.height(16.dp))
                    Text(
                        text = if (paymentState is PaymentState.CreatingOrder) "Membuat pesanan..." else "Membuka Pop-up Midtrans...",
                        fontSize = 15.sp,
                        fontWeight = FontWeight.Bold,
                        color = Color(0xFF1E293B)
                    )
                    Spacer(Modifier.height(6.dp))
                    Text(
                        text = "Menghubungkan gateway pembayaran resmi",
                        fontSize = 12.sp,
                        color = Color.Gray,
                        textAlign = TextAlign.Center
                    )
                }
            }
        }
    }

    // ── DIALOG ERROR PEMBAYARAN / UNAUTHENTICATED ────────────────────────────────
    if (paymentState is PaymentState.Failed) {
        val failed = paymentState as PaymentState.Failed
        val isUnauthenticated = failed.message.contains("Unauthenticated", ignoreCase = true)

        if (isUnauthenticated) {
            AlertDialog(
                onDismissRequest = { orderViewModel.resetPaymentState() },
                title = { Text("Silakan Masuk / Login", fontWeight = FontWeight.Bold, color = SportGreen) },
                text = {
                    Text(
                        "Untuk melakukan checkout pesanan dan membuka pembayaran Midtrans, Anda perlu masuk ke akun Anda terlebih dahulu.",
                        fontSize = 13.sp
                    )
                },
                confirmButton = {
                    Button(
                        onClick = {
                            orderViewModel.resetPaymentState()
                            onLoginRequired()
                        },
                        colors = ButtonDefaults.buttonColors(containerColor = SportGreen)
                    ) {
                        Text("Masuk Sekarang", fontWeight = FontWeight.Bold)
                    }
                },
                dismissButton = {
                    TextButton(onClick = { orderViewModel.resetPaymentState() }) {
                        Text("Batal", color = Color.Gray)
                    }
                }
            )
        } else {
            AlertDialog(
                onDismissRequest = { orderViewModel.resetPaymentState() },
                title = { Text("Gagal Membuka Pembayaran", fontWeight = FontWeight.Bold, color = Color.Red) },
                text = { Text(failed.message, fontSize = 13.sp) },
                confirmButton = {
                    TextButton(onClick = { orderViewModel.resetPaymentState() }) {
                        Text("OK", color = SportGreen, fontWeight = FontWeight.Bold)
                    }
                }
            )
        }
    }
}

@Composable
fun CheckoutSectionCard(
    title: String,
    icon: ImageVector,
    content: @Composable ColumnScope.() -> Unit
) {
    Surface(
        shape = RoundedCornerShape(18.dp),
        color = Color.White,
        border = BorderStroke(1.dp, SportLine),
        shadowElevation = 1.dp,
        modifier = Modifier.fillMaxWidth()
    ) {
        Column(modifier = Modifier.padding(16.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Icon(icon, null, tint = SportGreen, modifier = Modifier.size(20.dp))
                Spacer(Modifier.width(8.dp))
                Text(
                    text = title,
                    fontWeight = FontWeight.Bold,
                    fontSize = 15.sp,
                    color = SportInk
                )
            }
            Spacer(Modifier.height(12.dp))
            content()
        }
    }
}
