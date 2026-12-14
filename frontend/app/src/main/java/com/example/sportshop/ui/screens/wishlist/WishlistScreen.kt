package com.example.sportshop.ui.screens.wishlist

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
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
import androidx.compose.ui.text.style.TextDecoration
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.data.model.WishlistItemModel
import com.example.sportshop.ui.components.PullToRefreshContainer
import com.example.sportshop.ui.components.ShopEmptyState
import com.example.sportshop.ui.components.ShopTopAppBar
import com.example.sportshop.ui.components.formatRupiah
import com.example.sportshop.ui.theme.*
import com.example.sportshop.viewmodel.WishlistViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun WishlistScreen(
    viewModel: WishlistViewModel,
    isLoggedIn: Boolean,
    onBack: () -> Unit,
    onProductClick: (Int) -> Unit,
    onLoginRequired: () -> Unit
) {
    val items by viewModel.items.collectAsState()
    val isLoading by viewModel.isLoading.collectAsState()

    LaunchedEffect(isLoggedIn) {
        if (isLoggedIn) viewModel.load()
    }

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        topBar = {
            ShopTopAppBar(
                title = "Wishlist",
                subtitle = if (items.isNotEmpty()) "${items.size} produk tersimpan" else null,
                onBack = onBack
            )
        }
    ) { padding ->
        PullToRefreshContainer(
            refreshing = isLoading,
            onRefresh = { if (isLoggedIn) viewModel.load() },
            modifier = Modifier.fillMaxSize().padding(padding)
        ) {
            when {
                !isLoggedIn -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                    ShopEmptyState(
                        icon = Icons.Default.FavoriteBorder,
                        title = "Masuk untuk melihat wishlist",
                        description = "Simpan produk favorit agar mudah ditemukan kembali kapan saja.",
                        actionLabel = "Masuk Sekarang",
                        onAction = onLoginRequired
                    )
                }

                isLoading && items.isEmpty() -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                    CircularProgressIndicator(color = SportGreen, strokeWidth = 2.5.dp, modifier = Modifier.size(32.dp))
                }

                items.isEmpty() -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                    ShopEmptyState(
                        icon = Icons.Default.FavoriteBorder,
                        title = "Wishlist masih kosong",
                        description = "Tambahkan produk yang kamu sukai agar mudah ditemukan kembali."
                    )
                }

                else -> LazyVerticalGrid(
                    columns = GridCells.Adaptive(minSize = 160.dp),
                    contentPadding = PaddingValues(14.dp),
                    horizontalArrangement = Arrangement.spacedBy(12.dp),
                    verticalArrangement = Arrangement.spacedBy(14.dp),
                    modifier = Modifier.fillMaxSize()
                ) {
                    items(items, key = { it.id }) { item ->
                        WishlistCard(
                            item = item,
                            onClick = { onProductClick(item.productId) },
                            onRemove = { viewModel.remove(item.productId) }
                        )
                    }
                }
            }
        }
    }
}

@Composable
fun WishlistCard(item: WishlistItemModel, onClick: () -> Unit, onRemove: () -> Unit) {
    Surface(
        shape = RoundedCornerShape(16.dp),
        color = Color.White,
        border = BorderStroke(1.dp, SportLine),
        shadowElevation = 1.dp,
        modifier = Modifier.fillMaxWidth().clickable(onClick = onClick)
    ) {
        Column {
            Box(modifier = Modifier.fillMaxWidth().aspectRatio(1f)) {
                AsyncImage(
                    model = ApiClient.resolveUrl(item.imageUrl),
                    contentDescription = item.name,
                    modifier = Modifier.fillMaxSize().clip(RoundedCornerShape(topStart = 16.dp, topEnd = 16.dp)).background(SportGreenLight),
                    contentScale = ContentScale.Fit,
                    alignment = Alignment.Center
                )
                // Remove button
                Surface(
                    shape = CircleShape,
                    color = Color.White.copy(alpha = 0.95f),
                    shadowElevation = 2.dp,
                    modifier = Modifier.align(Alignment.TopEnd).padding(7.dp).size(30.dp).clickable(onClick = onRemove)
                ) {
                    Box(contentAlignment = Alignment.Center) {
                        Icon(Icons.Default.Delete, "Hapus dari wishlist", tint = SportError, modifier = Modifier.size(16.dp))
                    }
                }
                // Discount badge
                if ((item.salePrice ?: 0) < item.price) {
                    Surface(
                        shape = RoundedCornerShape(50), color = SportOrange,
                        modifier = Modifier.align(Alignment.TopStart).padding(7.dp)
                    ) {
                        Text("SALE", color = Color.White, fontSize = 8.5.sp, fontWeight = FontWeight.ExtraBold,
                            modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp))
                    }
                }
            }
            Column(modifier = Modifier.padding(10.dp)) {
                Text(item.brand ?: "", color = SportGreen, fontSize = 9.5.sp, fontWeight = FontWeight.ExtraBold, letterSpacing = 0.5.sp)
                Text(item.name ?: "", fontWeight = FontWeight.SemiBold, maxLines = 2, overflow = TextOverflow.Ellipsis,
                    fontSize = 12.5.sp, color = SportInk, lineHeight = 17.sp, modifier = Modifier.heightIn(min = 34.dp))
                Spacer(Modifier.height(5.dp))
                if (item.salePrice != null) {
                    Text(formatRupiah(item.salePrice), color = SportGreen, fontWeight = FontWeight.ExtraBold, fontSize = 13.sp)
                    Text(formatRupiah(item.price), fontSize = 10.sp, color = SportMuted, textDecoration = TextDecoration.LineThrough)
                } else {
                    Text(formatRupiah(item.price), fontWeight = FontWeight.ExtraBold, fontSize = 13.sp, color = SportInk)
                }
                Spacer(Modifier.height(5.dp))
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Surface(shape = RoundedCornerShape(4.dp), color = SportWarningLight) {
                        Row(modifier = Modifier.padding(horizontal = 5.dp, vertical = 2.dp), verticalAlignment = Alignment.CenterVertically) {
                            Icon(Icons.Default.Star, null, tint = Color(0xFFF59E0B), modifier = Modifier.size(10.dp))
                            Spacer(Modifier.width(2.dp))
                            Text("${item.rating}", fontSize = 10.sp, color = Color(0xFFB45309), fontWeight = FontWeight.Bold)
                        }
                    }
                    if (!item.category.isNullOrBlank()) {
                        Spacer(Modifier.width(6.dp))
                        Text("• ${item.category}", fontSize = 10.sp, color = SportMuted)
                    }
                }
            }
        }
    }
}
