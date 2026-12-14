package com.example.sportshop.ui.screens.cart

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowForward
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.SubcomposeAsyncImage
import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.data.model.CartItemModel
import com.example.sportshop.ui.components.ShopEmptyState
import com.example.sportshop.ui.components.PullToRefreshContainer
import com.example.sportshop.ui.components.ShopTopAppBar
import com.example.sportshop.ui.components.formatRupiah
import com.example.sportshop.ui.theme.*
import com.example.sportshop.viewmodel.CartViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun CartScreen(
    viewModel: CartViewModel,
    isLoggedIn: Boolean,
    userName: String?,
    onBack: () -> Unit,
    onCheckout: () -> Unit,
    onLoginRequired: () -> Unit
) {
    val items by viewModel.items.collectAsState()
    val subtotal by viewModel.subtotal.collectAsState()
    val isLoading by viewModel.isLoading.collectAsState()
    var showClearConfirmation by remember { mutableStateOf(false) }
    var itemToRemove by remember { mutableStateOf<CartItemModel?>(null) }

    LaunchedEffect(Unit) { viewModel.loadCart() }

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        topBar = {
            ShopTopAppBar(
                title = "Keranjang Belanja",
                subtitle = "${items.sumOf { it.quantity }} item",
                actions = {
                    if (items.isNotEmpty()) {
                        IconButton(onClick = { showClearConfirmation = true }) {
                            Icon(Icons.Default.DeleteSweep, "Hapus Semua", tint = SportError, modifier = Modifier.size(22.dp))
                        }
                    }
                }
            )
        },
        bottomBar = {
            if (items.isNotEmpty()) {
                Surface(color = Color.White, shadowElevation = 12.dp, modifier = Modifier.fillMaxWidth()) {
                    Column(modifier = Modifier.padding(horizontal = 16.dp, vertical = 14.dp)) {
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                            Column {
                                Text("Total Pembayaran", fontSize = 11.sp, color = SportMuted)
                                Text(formatRupiah(subtotal), fontSize = 20.sp, fontWeight = FontWeight.ExtraBold, color = SportGreen)
                            }
                            Button(
                                onClick = onCheckout,
                                modifier = Modifier.height(50.dp),
                                shape = RoundedCornerShape(13.dp),
                                colors = ButtonDefaults.buttonColors(containerColor = SportGreen)
                            ) {
                                Text("Checkout", fontSize = 14.sp, fontWeight = FontWeight.Bold)
                                Spacer(Modifier.width(6.dp))
                                Icon(Icons.AutoMirrored.Filled.ArrowForward, null, modifier = Modifier.size(17.dp))
                            }
                        }
                    }
                }
            }
        }
    ) { padding ->
        PullToRefreshContainer(
            refreshing = isLoading,
            onRefresh = { viewModel.loadCart() },
            modifier = Modifier.fillMaxSize().padding(padding)
        ) {
            when {
                isLoading && items.isEmpty() -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                    CircularProgressIndicator(color = SportGreen, strokeWidth = 2.5.dp, modifier = Modifier.size(32.dp))
                }
                items.isEmpty() -> Box(
                    modifier = Modifier.fillMaxSize().background(MaterialTheme.colorScheme.background),
                    contentAlignment = Alignment.Center
                ) {
                    ShopEmptyState(
                        icon = Icons.Default.ShoppingBag,
                        title = "Keranjang masih kosong",
                        description = "Yuk temukan perlengkapan olahraga favorit dan tambahkan ke keranjang!",
                        actionLabel = "Jelajahi Produk",
                        onAction = onBack
                    )
                }
                else -> LazyColumn(
                    contentPadding = PaddingValues(start = 14.dp, end = 14.dp, top = 14.dp, bottom = 100.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp),
                    modifier = Modifier.fillMaxSize().background(MaterialTheme.colorScheme.background)
                ) {
                    if (!isLoggedIn) {
                        item {
                            Surface(
                                shape = RoundedCornerShape(14.dp),
                                color = SportGreenLight,
                                border = BorderStroke(1.dp, SportGreen.copy(alpha = 0.3f)),
                                modifier = Modifier.fillMaxWidth()
                            ) {
                                Row(
                                    modifier = Modifier.padding(12.dp),
                                    verticalAlignment = Alignment.CenterVertically
                                ) {
                                    Icon(Icons.Default.Info, null, tint = SportGreen, modifier = Modifier.size(18.dp))
                                    Spacer(Modifier.width(10.dp))
                                    Text(
                                        "Masuk untuk menyimpan keranjang ke akun Anda.",
                                        color = SportGreenDark,
                                        fontSize = 12.sp,
                                        modifier = Modifier.weight(1f)
                                    )
                                    Spacer(Modifier.width(8.dp))
                                    Surface(
                                        shape = RoundedCornerShape(50),
                                        color = SportGreen,
                                        modifier = Modifier.clickable(onClick = onLoginRequired)
                                    ) {
                                        Text(
                                            "Masuk",
                                            fontSize = 11.sp,
                                            color = Color.White,
                                            fontWeight = FontWeight.Bold,
                                            modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp)
                                        )
                                    }
                                }
                            }
                        }
                    }

                    items(items, key = { it.id }) { item ->
                        CartItemCard(
                            item = item,
                            onIncrease = { viewModel.updateItem(item.id, item.quantity + 1) },
                            onDecrease = {
                                if (item.quantity > 1) viewModel.updateItem(item.id, item.quantity - 1)
                                else itemToRemove = item
                            },
                            onRemove = { itemToRemove = item }
                        )
                    }
                }
            }
        }
    }

    // Remove single item dialog
    itemToRemove?.let { item ->
        AlertDialog(
            onDismissRequest = { itemToRemove = null },
            shape = RoundedCornerShape(18.dp),
            containerColor = Color.White,
            title = { Text("Hapus produk ini?", fontWeight = FontWeight.Bold, fontSize = 16.sp, color = SportInk) },
            text = { Text("\"${item.name}\" akan dihapus dari keranjang.", fontSize = 13.sp, color = SportMuted) },
            confirmButton = {
                Button(
                    onClick = { itemToRemove = null; viewModel.removeItem(item.id) },
                    shape = RoundedCornerShape(10.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = SportError)
                ) { Text("Hapus", fontWeight = FontWeight.Bold) }
            },
            dismissButton = {
                OutlinedButton(onClick = { itemToRemove = null }, shape = RoundedCornerShape(10.dp)) {
                    Text("Batal", fontWeight = FontWeight.SemiBold, color = SportInk)
                }
            }
        )
    }

    // Clear all dialog
    if (showClearConfirmation) {
        AlertDialog(
            onDismissRequest = { showClearConfirmation = false },
            shape = RoundedCornerShape(18.dp),
            containerColor = Color.White,
            icon = {
                Surface(shape = CircleShape, color = SportErrorLight, modifier = Modifier.size(44.dp)) {
                    Box(contentAlignment = Alignment.Center) { Icon(Icons.Default.DeleteSweep, null, tint = SportError, modifier = Modifier.size(22.dp)) }
                }
            },
            title = { Text("Kosongkan Keranjang?", fontWeight = FontWeight.Bold, fontSize = 16.sp, color = SportInk) },
            text = { Text("Semua produk di keranjang akan dihapus. Tindakan ini tidak dapat dibatalkan.", fontSize = 13.sp, color = SportMuted, lineHeight = 19.sp) },
            confirmButton = {
                Button(
                    onClick = { showClearConfirmation = false; viewModel.clearCart() },
                    shape = RoundedCornerShape(10.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = SportError)
                ) { Text("Hapus Semua", fontWeight = FontWeight.Bold) }
            },
            dismissButton = {
                OutlinedButton(onClick = { showClearConfirmation = false }, shape = RoundedCornerShape(10.dp)) {
                    Text("Batal", fontWeight = FontWeight.SemiBold, color = SportInk)
                }
            }
        )
    }
}

@Composable
fun CartItemCard(
    item: CartItemModel,
    onIncrease: () -> Unit,
    onDecrease: () -> Unit,
    onRemove: () -> Unit
) {
    Surface(
        shape = RoundedCornerShape(16.dp),
        color = Color.White,
        border = BorderStroke(1.dp, SportLine),
        shadowElevation = 1.dp,
        modifier = Modifier.fillMaxWidth()
    ) {
        Column(modifier = Modifier.fillMaxWidth().padding(13.dp)) {
            Row(verticalAlignment = Alignment.Top) {
                // Product Image
                SubcomposeAsyncImage(
                    model = ApiClient.resolveUrl(item.imageUrl),
                    contentDescription = item.name,
                    modifier = Modifier.size(78.dp).clip(RoundedCornerShape(12.dp)).background(SportGreenLight),
                    contentScale = ContentScale.Fit,
                    alignment = Alignment.Center,
                    error = {
                        Box(Modifier.fillMaxSize().background(SportGreenLight), contentAlignment = Alignment.Center) {
                            Text(if (item.name.contains("Jersey", ignoreCase = true)) "👕" else "👟", fontSize = 30.sp)
                        }
                    }
                )
                Spacer(Modifier.width(12.dp))

                Column(modifier = Modifier.weight(1f)) {
                    // Brand + Size tags
                    Row(horizontalArrangement = Arrangement.spacedBy(5.dp)) {
                        if (item.brand.isNotBlank()) {
                            Surface(shape = RoundedCornerShape(50), color = SportGreenLight) {
                                Text(item.brand.uppercase(), color = SportGreen, fontSize = 9.5.sp, fontWeight = FontWeight.ExtraBold,
                                    modifier = Modifier.padding(horizontal = 7.dp, vertical = 2.dp))
                            }
                        }
                        item.size?.takeIf { it.isNotBlank() }?.let {
                            Surface(shape = RoundedCornerShape(50), color = SportSurfaceSubtle, border = BorderStroke(1.dp, SportLine)) {
                                Text("Ukuran $it", color = SportInk, fontSize = 9.5.sp, fontWeight = FontWeight.SemiBold,
                                    modifier = Modifier.padding(horizontal = 7.dp, vertical = 2.dp))
                            }
                        }
                    }
                    Spacer(Modifier.height(3.dp))
                    Text(item.name, fontWeight = FontWeight.SemiBold, fontSize = 13.5.sp, color = SportInk, maxLines = 2, lineHeight = 18.sp)
                    if (!item.color.isNullOrBlank()) {
                        Text("Warna: ${item.color}", color = SportMuted, fontSize = 11.sp)
                    }
                    Spacer(Modifier.height(4.dp))
                    Text(formatRupiah(item.price), color = SportGreen, fontWeight = FontWeight.Bold, fontSize = 13.sp)
                }

                // Delete Button
                IconButton(onClick = onRemove, modifier = Modifier.size(34.dp)) {
                    Icon(Icons.Default.Delete, "Hapus", tint = SportError.copy(alpha = 0.8f), modifier = Modifier.size(18.dp))
                }
            }

            Spacer(Modifier.height(10.dp))
            HorizontalDivider(color = SportLineLight)
            Spacer(Modifier.height(10.dp))

            // Quantity controls + Subtotal
            Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                // Minus
                Surface(
                    shape = RoundedCornerShape(9.dp),
                    color = SportSurfaceSubtle,
                    border = BorderStroke(1.dp, SportLine),
                    modifier = Modifier.size(34.dp)
                ) {
                    IconButton(onClick = onDecrease, modifier = Modifier.fillMaxSize()) {
                        Icon(Icons.Default.Remove, "Kurang", modifier = Modifier.size(16.dp), tint = SportInk)
                    }
                }
                Text(
                    text = "${item.quantity}",
                    fontWeight = FontWeight.Bold,
                    fontSize = 15.sp,
                    color = SportInk,
                    modifier = Modifier.padding(horizontal = 14.dp)
                )
                // Plus
                Surface(
                    shape = RoundedCornerShape(9.dp),
                    color = SportGreen,
                    modifier = Modifier.size(34.dp)
                ) {
                    IconButton(onClick = onIncrease, modifier = Modifier.fillMaxSize()) {
                        Icon(Icons.Default.Add, "Tambah", modifier = Modifier.size(16.dp), tint = Color.White)
                    }
                }
                Spacer(Modifier.weight(1f))
                Text(formatRupiah(item.subtotal), fontWeight = FontWeight.ExtraBold, color = SportInk, fontSize = 14.sp)
            }
        }
    }
}
