package com.example.sportshop.ui.screens.product

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.pager.HorizontalPager
import androidx.compose.foundation.pager.rememberPagerState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextDecoration
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.SubcomposeAsyncImage
import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.data.model.CartItemModel
import com.example.sportshop.ui.components.formatRupiah
import com.example.sportshop.ui.components.ShopTopAppBar
import com.example.sportshop.ui.theme.*
import com.example.sportshop.viewmodel.CartViewModel
import com.example.sportshop.viewmodel.ProductViewModel
import com.example.sportshop.viewmodel.WishlistViewModel
import kotlinx.coroutines.launch

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProductDetailScreen(
    productId: Int,
    productViewModel: ProductViewModel,
    cartViewModel: CartViewModel,
    wishlistViewModel: WishlistViewModel,
    isLoggedIn: Boolean,
    onBack: () -> Unit,
    onCartClick: () -> Unit,
    onLoginRequired: () -> Unit,
    onCheckoutNow: (CartItemModel) -> Unit = {}
) {
    val product by productViewModel.detail.collectAsState()
    val isLoading by productViewModel.isLoading.collectAsState()
    val wishlistItems by wishlistViewModel.items.collectAsState()
    val cartCount by cartViewModel.count.collectAsState()

    var selectedSize by remember { mutableStateOf<String?>(null) }
    var showSizeError by remember { mutableStateOf(false) }
    var quantity by remember { mutableIntStateOf(1) }

    val snackbarHostState = remember { SnackbarHostState() }
    val coroutineScope = rememberCoroutineScope()

    val isInWishlist = wishlistItems.any { it.productId == (product?.id ?: -1) }

    LaunchedEffect(productId) {
        productViewModel.loadDetail(productId)
    }

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        snackbarHost = {
            SnackbarHost(snackbarHostState) { data ->
                Snackbar(
                    snackbarData = data,
                    shape = RoundedCornerShape(12.dp),
                    containerColor = SportInk,
                    contentColor = Color.White,
                    actionColor = SportGreenLight
                )
            }
        },
        topBar = {
            ShopTopAppBar(
                title = product?.name ?: "Detail Produk",
                onBack = onBack,
                actions = {
                    // Wishlist Toggle
                    IconButton(onClick = {
                        if (!isLoggedIn) onLoginRequired()
                        else wishlistViewModel.toggle(productId)
                    }) {
                        Icon(
                            imageVector = if (isInWishlist) Icons.Default.Favorite else Icons.Default.FavoriteBorder,
                            contentDescription = "Wishlist",
                            tint = if (isInWishlist) SportError else SportInk,
                            modifier = Modifier.size(22.dp)
                        )
                    }
                    // Cart Badge Button
                    BadgedBox(
                        badge = {
                            if (cartCount > 0) {
                                Badge(containerColor = SportOrange) {
                                    Text(cartCount.toString(), fontWeight = FontWeight.Bold)
                                }
                            }
                        },
                        modifier = Modifier.padding(end = 6.dp)
                    ) {
                        IconButton(onClick = onCartClick) {
                            Icon(
                                Icons.Default.ShoppingCart,
                                contentDescription = "Lihat Keranjang",
                                tint = SportInk,
                                modifier = Modifier.size(22.dp)
                            )
                        }
                    }
                }
            )
        },
        bottomBar = {
            if (product != null) {
                Surface(
                    color = Color.White,
                    shadowElevation = 12.dp,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp, vertical = 12.dp),
                        horizontalArrangement = Arrangement.spacedBy(10.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        // Add to Cart
                        OutlinedButton(
                            onClick = {
                                if (product!!.sizes.isNotEmpty() && selectedSize == null) {
                                    showSizeError = true
                                    coroutineScope.launch {
                                        snackbarHostState.showSnackbar("Pilih ukuran terlebih dahulu!")
                                    }
                                    return@OutlinedButton
                                }
                                cartViewModel.addToCart(productId, quantity, selectedSize)
                                coroutineScope.launch {
                                    snackbarHostState.showSnackbar("✓ Ditambahkan ke keranjang ($quantity item)")
                                }
                            },
                            modifier = Modifier.weight(1f).height(50.dp),
                            shape = RoundedCornerShape(13.dp),
                            border = BorderStroke(1.5.dp, SportGreen),
                            colors = ButtonDefaults.outlinedButtonColors(contentColor = SportGreen)
                        ) {
                            Icon(Icons.Default.AddShoppingCart, null, modifier = Modifier.size(17.dp), tint = SportGreen)
                            Spacer(Modifier.width(5.dp))
                            Text("Keranjang", fontWeight = FontWeight.Bold, fontSize = 13.sp, color = SportGreen, maxLines = 1)
                        }

                        // Buy Now
                        Button(
                            onClick = {
                                if (product!!.sizes.isNotEmpty() && selectedSize == null) {
                                    showSizeError = true
                                    coroutineScope.launch {
                                        snackbarHostState.showSnackbar("Pilih ukuran terlebih dahulu!")
                                    }
                                    return@Button
                                }
                                val p = product!!
                                val directItem = CartItemModel(
                                    id = p.id, productId = p.id, name = p.name, brand = p.brand,
                                    imageUrl = p.imageUrl, size = selectedSize, color = p.colors,
                                    price = p.finalPrice, quantity = quantity,
                                    subtotal = p.finalPrice * quantity, stock = p.stock
                                )
                                onCheckoutNow(directItem)
                            },
                            modifier = Modifier.weight(1f).height(50.dp),
                            shape = RoundedCornerShape(13.dp),
                            colors = ButtonDefaults.buttonColors(containerColor = SportOrange)
                        ) {
                            Icon(Icons.Default.ShoppingCartCheckout, null, modifier = Modifier.size(17.dp))
                            Spacer(Modifier.width(5.dp))
                            Text("Beli Sekarang", fontWeight = FontWeight.Bold, fontSize = 13.sp, maxLines = 1)
                        }
                    }
                }
            }
        }
    ) { padding ->
        if (isLoading) {
            Box(Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = SportGreen, strokeWidth = 2.5.dp, modifier = Modifier.size(32.dp))
            }
            return@Scaffold
        }

        val p = product ?: return@Scaffold
        val categoryIcon = when {
            p.category?.name?.contains("Lari", ignoreCase = true) == true -> "👟"
            p.category?.name?.contains("Futsal", ignoreCase = true) == true -> "⚽"
            p.category?.name?.contains("Basket", ignoreCase = true) == true -> "🏀"
            p.category?.name?.contains("Jersey", ignoreCase = true) == true -> "👕"
            p.category?.name?.contains("Pakaian", ignoreCase = true) == true -> "👕"
            p.category?.name?.contains("Tas", ignoreCase = true) == true -> "🎒"
            p.category?.name?.contains("Gym", ignoreCase = true) == true -> "🏋️"
            else -> "🏅"
        }

        LazyColumn(
            modifier = Modifier.fillMaxSize().padding(padding).background(MaterialTheme.colorScheme.background),
            contentPadding = PaddingValues(bottom = 16.dp)
        ) {
            // ── Hero Image ──
            item {
                val galleryImages = buildList {
                    p.imageUrl?.takeIf { it.isNotBlank() }?.let(::add)
                    p.images?.mapNotNull { it.imageUrl.takeIf { url -> url.isNotBlank() } }?.let { addAll(it) }
                }.distinct()
                val pagerState = rememberPagerState(pageCount = { galleryImages.ifEmpty { listOf("") }.size })

                Box(
                    modifier = Modifier.fillMaxWidth().aspectRatio(1f).background(SportSurfaceSubtle)
                ) {
                    HorizontalPager(
                        state = pagerState,
                        modifier = Modifier.fillMaxSize()
                    ) { page ->
                        val imageUrl = galleryImages.getOrNull(page)
                        SubcomposeAsyncImage(
                            model = ApiClient.resolveUrl(imageUrl),
                            contentDescription = "${p.name} foto ${page + 1}",
                            modifier = Modifier.fillMaxSize(),
                            contentScale = ContentScale.Fit,
                            alignment = Alignment.Center,
                            loading = {
                                Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                                    CircularProgressIndicator(color = SportGreen, strokeWidth = 2.dp, modifier = Modifier.size(28.dp))
                                }
                            },
                            error = {
                                Box(
                                    modifier = Modifier.fillMaxSize().background(
                                        Brush.verticalGradient(listOf(SportGreenLight, SportSurface))
                                    ),
                                    contentAlignment = Alignment.Center
                                ) {
                                    Column(horizontalAlignment = Alignment.CenterHorizontally) {
                                        Text(categoryIcon, fontSize = 72.sp)
                                        Spacer(Modifier.height(6.dp))
                                        Text(p.brand, fontWeight = FontWeight.Bold, fontSize = 15.sp, color = SportGreen)
                                    }
                                }
                            }
                        )
                    }
                    // Discount tag overlay
                    if (p.discountPercent > 0) {
                        Surface(
                            shape = RoundedCornerShape(8.dp),
                            color = SportOrange,
                            modifier = Modifier.align(Alignment.TopEnd).padding(12.dp)
                        ) {
                            Text(
                                text = "-${p.discountPercent}%",
                                color = Color.White,
                                fontSize = 13.sp,
                                fontWeight = FontWeight.ExtraBold,
                                modifier = Modifier.padding(horizontal = 8.dp, vertical = 3.dp)
                            )
                        }
                    }

                    if (galleryImages.size > 1) {
                        Row(
                            modifier = Modifier.align(Alignment.BottomCenter).padding(bottom = 12.dp),
                            horizontalArrangement = Arrangement.spacedBy(6.dp)
                        ) {
                            galleryImages.forEachIndexed { index, _ ->
                                Box(
                                    modifier = Modifier
                                        .size(if (pagerState.currentPage == index) 8.dp else 6.dp)
                                        .clip(CircleShape)
                                        .background(
                                            if (pagerState.currentPage == index) SportGreen else SportInk.copy(alpha = 0.35f)
                                        )
                                )
                            }
                        }
                    }
                }
            }

            // ── Main Info Card ──
            item {
                Surface(
                    color = Color.White,
                    modifier = Modifier.fillMaxWidth().padding(14.dp),
                    shape = RoundedCornerShape(18.dp),
                    shadowElevation = 1.dp,
                    border = BorderStroke(1.dp, SportLine)
                ) {
                    Column(modifier = Modifier.padding(16.dp)) {
                        // Category + Brand Row
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Surface(shape = RoundedCornerShape(50), color = SportGreenLight) {
                                Text(
                                    text = p.category?.name ?: "Olahraga",
                                    color = SportGreen, fontSize = 11.sp, fontWeight = FontWeight.Bold,
                                    modifier = Modifier.padding(horizontal = 10.dp, vertical = 3.dp)
                                )
                            }
                            Text(
                                text = p.brand.uppercase(),
                                color = SportGreen, fontWeight = FontWeight.ExtraBold, fontSize = 12.sp,
                                letterSpacing = 0.5.sp
                            )
                        }

                        Spacer(Modifier.height(10.dp))

                        // Product Name
                        Text(p.name, fontSize = 20.sp, fontWeight = FontWeight.ExtraBold, color = SportInk, lineHeight = 26.sp)

                        Spacer(Modifier.height(8.dp))

                        // Rating & Sold
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Surface(shape = RoundedCornerShape(6.dp), color = SportWarningLight) {
                                Row(
                                    modifier = Modifier.padding(horizontal = 7.dp, vertical = 3.dp),
                                    verticalAlignment = Alignment.CenterVertically
                                ) {
                                    Icon(Icons.Default.Star, null, tint = Color(0xFFF59E0B), modifier = Modifier.size(13.dp))
                                    Spacer(Modifier.width(3.dp))
                                    Text("${p.rating}", fontWeight = FontWeight.Bold, fontSize = 12.sp, color = Color(0xFFB45309))
                                }
                            }
                            Spacer(Modifier.width(8.dp))
                            Text("${p.reviewCount} ulasan", color = SportMuted, fontSize = 12.sp)
                            Spacer(Modifier.width(10.dp))
                            Text("•", color = SportLine)
                            Spacer(Modifier.width(10.dp))
                            Text("${p.soldCount} terjual", color = SportMuted, fontSize = 12.sp)
                        }

                        HorizontalDivider(modifier = Modifier.padding(vertical = 12.dp), color = SportLineLight)

                        // Price Block
                        if (p.salePrice != null) {
                            Text(formatRupiah(p.salePrice), fontSize = 25.sp, color = SportGreen, fontWeight = FontWeight.ExtraBold)
                            Spacer(Modifier.height(2.dp))
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Text(formatRupiah(p.price), color = SportMuted, textDecoration = TextDecoration.LineThrough, fontSize = 13.sp)
                                Spacer(Modifier.width(8.dp))
                                Surface(shape = RoundedCornerShape(4.dp), color = SportOrangeLight) {
                                    Text("-${p.discountPercent}%", color = SportOrange, fontSize = 11.sp, fontWeight = FontWeight.Bold,
                                        modifier = Modifier.padding(horizontal = 6.dp, vertical = 1.dp))
                                }
                            }
                        } else {
                            Text(formatRupiah(p.price), fontSize = 25.sp, color = SportInk, fontWeight = FontWeight.ExtraBold)
                        }

                        Spacer(Modifier.height(10.dp))

                        // Color & Stock Row
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                            if (!p.colors.isNullOrBlank()) {
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Text("Warna: ", color = SportMuted, fontSize = 12.sp)
                                    Text(p.colors, fontWeight = FontWeight.SemiBold, fontSize = 12.sp, color = SportInk)
                                }
                            }
                            val isLow = p.stock in 1..10
                            val isOut = p.stock <= 0
                            val (stockBg, stockTxt, stockLabel) = when {
                                isOut -> Triple(SportErrorLight, SportError, "Stok Habis")
                                isLow -> Triple(SportWarningLight, SportWarning, "Sisa ${p.stock}")
                                else -> Triple(SportSuccessLight, SportSuccess, "Stok: ${p.stock}")
                            }
                            Surface(shape = RoundedCornerShape(6.dp), color = stockBg) {
                                Text(stockLabel, fontWeight = FontWeight.Bold, fontSize = 11.sp, color = stockTxt,
                                    modifier = Modifier.padding(horizontal = 8.dp, vertical = 3.dp))
                            }
                        }
                    }
                }
            }

            // ── Size Selector ──
            if (p.sizes.isNotEmpty()) {
                item {
                    Surface(
                        color = Color.White, shape = RoundedCornerShape(18.dp), shadowElevation = 1.dp,
                        border = BorderStroke(1.dp, SportLine),
                        modifier = Modifier.fillMaxWidth().padding(horizontal = 14.dp, vertical = 4.dp)
                    ) {
                        Column(modifier = Modifier.padding(16.dp)) {
                            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                Text("Pilih Ukuran", fontWeight = FontWeight.Bold, fontSize = 15.sp, color = SportInk)
                                if (selectedSize != null) {
                                    Surface(shape = RoundedCornerShape(50), color = SportGreenLight) {
                                        Text("Dipilih: $selectedSize", color = SportGreen, fontWeight = FontWeight.Bold, fontSize = 11.sp,
                                            modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.dp))
                                    }
                                }
                            }
                            if (showSizeError) {
                                Spacer(Modifier.height(4.dp))
                                Text("⚠ Wajib pilih ukuran sebelum checkout!", color = SportError, fontSize = 11.sp)
                            }
                            Spacer(Modifier.height(10.dp))
                            LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                items(p.sizes) { size ->
                                    val isSel = size == selectedSize
                                    Surface(
                                        shape = RoundedCornerShape(10.dp),
                                        color = if (isSel) SportGreen else Color.White,
                                        border = BorderStroke(1.5.dp, if (isSel) SportGreen else SportLine),
                                        shadowElevation = if (isSel) 2.dp else 0.dp,
                                        modifier = Modifier.clickable { selectedSize = size; showSizeError = false }
                                    ) {
                                        Text(
                                            text = size,
                                            color = if (isSel) Color.White else SportInk,
                                            fontWeight = if (isSel) FontWeight.Bold else FontWeight.Medium,
                                            fontSize = 13.sp,
                                            modifier = Modifier.padding(horizontal = 18.dp, vertical = 10.dp)
                                        )
                                    }
                                }
                            }
                        }
                    }
                }
            }

            // ── Quantity Selector ──
            item {
                Surface(
                    color = Color.White, shape = RoundedCornerShape(18.dp), shadowElevation = 1.dp,
                    border = BorderStroke(1.dp, SportLine),
                    modifier = Modifier.fillMaxWidth().padding(horizontal = 14.dp, vertical = 4.dp)
                ) {
                    Row(
                        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 14.dp),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column {
                            Text("Jumlah Pembelian", fontWeight = FontWeight.Bold, fontSize = 14.sp, color = SportInk)
                            Text("Stok tersedia: ${p.stock}", color = SportMuted, fontSize = 11.sp)
                        }
                        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            // Minus
                            Surface(
                                shape = RoundedCornerShape(9.dp),
                                color = if (quantity > 1) SportSurfaceSubtle else SportSurface,
                                border = BorderStroke(1.dp, if (quantity > 1) SportLine else SportLineLight),
                                modifier = Modifier.size(36.dp).clickable(enabled = quantity > 1) { quantity-- }
                            ) {
                                Box(contentAlignment = Alignment.Center) {
                                    Text("−", fontWeight = FontWeight.Bold, fontSize = 18.sp,
                                        color = if (quantity > 1) SportInk else SportLine)
                                }
                            }
                            // Count
                            Surface(shape = RoundedCornerShape(9.dp), color = SportGreenLight) {
                                Text(quantity.toString(), fontWeight = FontWeight.ExtraBold, fontSize = 15.sp,
                                    color = SportGreen, modifier = Modifier.padding(horizontal = 16.dp, vertical = 8.dp))
                            }
                            // Plus
                            Surface(
                                shape = RoundedCornerShape(9.dp),
                                color = if (quantity < p.stock) SportGreenLight else SportSurface,
                                border = BorderStroke(1.dp, if (quantity < p.stock) SportGreen else SportLineLight),
                                modifier = Modifier.size(36.dp).clickable(enabled = quantity < p.stock) { quantity++ }
                            ) {
                                Box(contentAlignment = Alignment.Center) {
                                    Text("+", fontWeight = FontWeight.Bold, fontSize = 18.sp,
                                        color = if (quantity < p.stock) SportGreen else SportLine)
                                }
                            }
                        }
                    }
                }
            }

            // ── Description ──
            if (!p.description.isNullOrBlank()) {
                item {
                    Surface(
                        color = Color.White, shape = RoundedCornerShape(18.dp), shadowElevation = 1.dp,
                        border = BorderStroke(1.dp, SportLine),
                        modifier = Modifier.fillMaxWidth().padding(horizontal = 14.dp, vertical = 4.dp)
                    ) {
                        Column(modifier = Modifier.padding(16.dp)) {
                            Text("Deskripsi Produk", fontWeight = FontWeight.Bold, fontSize = 15.sp, color = SportInk)
                            Spacer(Modifier.height(8.dp))
                            Text(p.description, color = SportInkSecondary, fontSize = 13.sp, lineHeight = 20.sp)
                        }
                    }
                }
            }

            // ── Specifications ──
            item {
                Surface(
                    color = Color.White, shape = RoundedCornerShape(18.dp), shadowElevation = 1.dp,
                    border = BorderStroke(1.dp, SportLine),
                    modifier = Modifier.fillMaxWidth().padding(horizontal = 14.dp, vertical = 4.dp)
                ) {
                    Column(modifier = Modifier.padding(16.dp)) {
                        Text("Spesifikasi Produk", fontWeight = FontWeight.Bold, fontSize = 15.sp, color = SportInk)
                        Spacer(Modifier.height(10.dp))
                        val specs = buildList {
                            add("Kategori" to (p.category?.name ?: "-"))
                            add("Merek" to p.brand)
                            if (!p.colors.isNullOrBlank()) add("Warna" to p.colors)
                            p.fieldType?.let { add("Tipe Lapangan" to it) }
                            p.clubTeam?.let { add("Klub / Tim" to it) }
                            p.material?.let { add("Material" to it) }
                            p.technology?.let { add("Teknologi" to it) }
                            p.season?.let { add("Musim" to it) }
                            p.jerseyMaterial?.let { add("Bahan Kain" to it) }
                            p.weight?.let { add("Berat" to "$it gram") }
                            add("Kondisi" to "100% Baru & Segel")
                        }
                        specs.forEachIndexed { i, (label, value) ->
                            Row(modifier = Modifier.fillMaxWidth().padding(vertical = 5.dp), horizontalArrangement = Arrangement.SpaceBetween) {
                                Text(label, color = SportMuted, fontSize = 12.5.sp, modifier = Modifier.weight(1f))
                                Text(value, fontWeight = FontWeight.SemiBold, fontSize = 12.5.sp, color = SportInk, modifier = Modifier.weight(1.5f))
                            }
                            if (i < specs.size - 1) HorizontalDivider(color = SportLineLight)
                        }
                    }
                }
            }

            // ── Reviews ──
            item {
                Surface(
                    color = Color.White, shape = RoundedCornerShape(18.dp), shadowElevation = 1.dp,
                    border = BorderStroke(1.dp, SportLine),
                    modifier = Modifier.fillMaxWidth().padding(horizontal = 14.dp, vertical = 4.dp)
                ) {
                    Column(modifier = Modifier.padding(16.dp)) {
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                            Text("Ulasan Pembeli", fontWeight = FontWeight.Bold, fontSize = 15.sp, color = SportInk)
                            Surface(shape = RoundedCornerShape(50), color = SportWarningLight) {
                                Row(modifier = Modifier.padding(horizontal = 8.dp, vertical = 3.dp), verticalAlignment = Alignment.CenterVertically) {
                                    Icon(Icons.Default.Star, null, tint = Color(0xFFF59E0B), modifier = Modifier.size(12.dp))
                                    Spacer(Modifier.width(3.dp))
                                    Text("${p.rating}/5", fontWeight = FontWeight.Bold, fontSize = 11.sp, color = Color(0xFFB45309))
                                }
                            }
                        }
                        Spacer(Modifier.height(10.dp))
                        val reviews = p.reviews ?: emptyList()
                        if (reviews.isEmpty()) {
                            Text("Belum ada ulasan untuk produk ini.", color = SportMuted, fontSize = 13.sp)
                        } else {
                            reviews.forEach { r ->
                                Column(modifier = Modifier.padding(vertical = 7.dp)) {
                                    Row(verticalAlignment = Alignment.CenterVertically) {
                                        Surface(shape = CircleShape, color = SportGreen, modifier = Modifier.size(30.dp)) {
                                            Box(contentAlignment = Alignment.Center) {
                                                Text((r.userName ?: "U").take(1).uppercase(), color = Color.White, fontSize = 13.sp, fontWeight = FontWeight.Bold)
                                            }
                                        }
                                        Spacer(Modifier.width(10.dp))
                                        Column(modifier = Modifier.weight(1f)) {
                                            Text(r.userName ?: "Pengguna", fontWeight = FontWeight.SemiBold, fontSize = 12.sp, color = SportInk)
                                            Row {
                                                repeat(r.rating) { Icon(Icons.Default.Star, null, tint = Color(0xFFF59E0B), modifier = Modifier.size(11.dp)) }
                                                repeat(5 - r.rating) { Icon(Icons.Default.Star, null, tint = SportLineLight, modifier = Modifier.size(11.dp)) }
                                            }
                                        }
                                        Text(r.createdAt?.take(10) ?: "", color = SportMuted, fontSize = 10.sp)
                                    }
                                    if (!r.comment.isNullOrBlank()) {
                                        Spacer(Modifier.height(5.dp))
                                        Text(r.comment, fontSize = 12.5.sp, color = SportInkSecondary, lineHeight = 18.sp)
                                    }
                                }
                                HorizontalDivider(color = SportLineLight)
                            }
                        }
                    }
                }
            }

            item { Spacer(Modifier.height(16.dp)) }
        }
    }
}
