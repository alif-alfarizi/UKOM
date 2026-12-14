package com.example.sportshop.ui.screens.product

import androidx.compose.animation.AnimatedVisibility
import androidx.compose.animation.fadeIn
import androidx.compose.animation.fadeOut
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.GridItemSpan
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Clear
import androidx.compose.material.icons.filled.Refresh
import androidx.compose.material.icons.filled.Search
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.sportshop.ui.components.ProductCard
import com.example.sportshop.ui.components.PullToRefreshContainer
import com.example.sportshop.ui.components.ShopEmptyState
import com.example.sportshop.ui.components.ShopTopAppBar
import com.example.sportshop.ui.theme.*
import com.example.sportshop.viewmodel.ProductViewModel

private data class ShoeCategoryFilter(val label: String, val slug: String?)

private val shoeCategoryFilters = listOf(
    ShoeCategoryFilter("Semua", null),
    ShoeCategoryFilter("Lari", "sepatu-lari"),
    ShoeCategoryFilter("Sepak Bola", "sepatu-sepak-bola"),
    ShoeCategoryFilter("Futsal", "sepatu-futsal"),
    ShoeCategoryFilter("Basket", "sepatu-basket"),
    ShoeCategoryFilter("Casual", "sepatu-casual")
)

private fun categorySlugForTitle(title: String): String? = when {
    title.contains("Sepak Bola", ignoreCase = true) -> "sepatu-sepak-bola"
    title.contains("Lari", ignoreCase = true) -> "sepatu-lari"
    title.contains("Futsal", ignoreCase = true) -> "sepatu-futsal"
    title.contains("Basket", ignoreCase = true) -> "sepatu-basket"
    title.contains("Casual", ignoreCase = true) -> "sepatu-casual"
    title.contains("Jersey", ignoreCase = true) || title.contains("Pakaian", ignoreCase = true) -> "jersey-dan-pakaian"
    title.contains("Tas", ignoreCase = true) || title.contains("Aksesoris", ignoreCase = true) -> "tas-dan-aksesoris"
    title.contains("Gym", ignoreCase = true) -> "perlengkapan-gym"
    title.contains("Bola", ignoreCase = true) || title.contains("Raket", ignoreCase = true) -> "bola-dan-raket"
    else -> null
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProductListScreen(
    viewModel: ProductViewModel,
    title: String = "Semua Produk",
    onProductClick: (Int) -> Unit,
    onBack: () -> Unit
) {
    val products by viewModel.products.collectAsState()
    val isLoading by viewModel.isLoading.collectAsState()
    val error by viewModel.error.collectAsState()

    var searchText by remember { mutableStateOf(viewModel.currentQuery ?: "") }
    var showSearch by remember { mutableStateOf(false) }
    var selectedCategorySlug by remember(title) { mutableStateOf(categorySlugForTitle(title)) }

    LaunchedEffect(selectedCategorySlug) {
        viewModel.loadProducts(page = 1, categorySlug = selectedCategorySlug)
    }

    Scaffold(
        containerColor = MaterialTheme.colorScheme.background,
        topBar = {
            if (showSearch) {
                Surface(
                    color = Color.White,
                    shadowElevation = 2.dp,
                    border = BorderStroke(1.dp, SportLineLight)
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 12.dp, vertical = 8.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Surface(
                            shape = RoundedCornerShape(12.dp),
                            color = SportSurfaceSubtle,
                            border = BorderStroke(1.dp, SportLine),
                            modifier = Modifier.weight(1f)
                        ) {
                            Row(
                                modifier = Modifier.padding(horizontal = 10.dp, vertical = 2.dp),
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Icon(
                                    imageVector = Icons.Default.Search,
                                    contentDescription = null,
                                    tint = SportGreen,
                                    modifier = Modifier.size(18.dp)
                                )
                                Spacer(Modifier.width(6.dp))
                                TextField(
                                    value = searchText,
                                    onValueChange = {
                                        searchText = it
                                        viewModel.search(it)
                                    },
                                    placeholder = {
                                        Text("Cari di katalog produk...", fontSize = 13.sp, color = SportMuted)
                                    },
                                    singleLine = true,
                                    colors = TextFieldDefaults.colors(
                                        focusedContainerColor = Color.Transparent,
                                        unfocusedContainerColor = Color.Transparent,
                                        disabledContainerColor = Color.Transparent,
                                        focusedIndicatorColor = Color.Transparent,
                                        unfocusedIndicatorColor = Color.Transparent
                                    ),
                                    modifier = Modifier.weight(1f)
                                )
                            }
                        }

                        Spacer(Modifier.width(8.dp))

                        TextButton(onClick = {
                            searchText = ""
                            viewModel.search("")
                            showSearch = false
                        }) {
                            Text("Batal", color = SportInk, fontWeight = FontWeight.Bold, fontSize = 13.sp)
                        }
                    }
                }
            } else {
                ShopTopAppBar(
                    title = title,
                    subtitle = if (!isLoading) "${products.size} produk ditemukan" else "Memuat...",
                    onBack = onBack,
                    actions = {
                        IconButton(onClick = { showSearch = true }) {
                            Icon(
                                imageVector = Icons.Default.Search,
                                contentDescription = "Pencarian",
                                tint = SportInk,
                                modifier = Modifier.size(20.dp)
                            )
                        }
                    }
                )
            }
        }
    ) { padding ->
        PullToRefreshContainer(
            refreshing = isLoading,
            onRefresh = {
                viewModel.loadProducts(
                    page = 1,
                    categorySlug = selectedCategorySlug,
                    query = searchText.takeIf { it.isNotBlank() },
                    preserveExistingProducts = true
                )
            },
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .background(MaterialTheme.colorScheme.background)
        ) {
            when {
                error != null && products.isEmpty() -> {
                    ShopEmptyState(
                        icon = Icons.Default.Refresh,
                        title = "Gagal memuat produk",
                        description = error ?: "Terjadi kesalahan saat mengambil katalog.",
                        actionLabel = "Coba Lagi",
                        onAction = { viewModel.loadProducts() },
                        modifier = Modifier.align(Alignment.Center)
                    )
                }

                products.isEmpty() && !isLoading -> {
                    ShopEmptyState(
                        icon = Icons.Default.Search,
                        title = "Produk tidak ditemukan",
                        description = if (searchText.isNotBlank()) {
                            "Tidak ada produk dengan kata kunci \"$searchText\"."
                        } else {
                            "Belum ada produk yang tersedia pada kategori ini."
                        },
                        actionLabel = if (searchText.isNotBlank()) "Hapus Pencarian" else "Muat Ulang",
                        onAction = {
                            searchText = ""
                            viewModel.search("")
                        },
                        modifier = Modifier.align(Alignment.Center)
                    )
                }

                else -> {
                    LazyVerticalGrid(
                        columns = GridCells.Adaptive(minSize = 156.dp),
                        contentPadding = PaddingValues(14.dp),
                        horizontalArrangement = Arrangement.spacedBy(12.dp),
                        verticalArrangement = Arrangement.spacedBy(14.dp),
                        modifier = Modifier.fillMaxSize()
                    ) {
                        item(span = { GridItemSpan(maxLineSpan) }) {
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .horizontalScroll(rememberScrollState()),
                                horizontalArrangement = Arrangement.spacedBy(8.dp)
                            ) {
                                shoeCategoryFilters.forEach { category ->
                                    FilterChip(
                                        selected = selectedCategorySlug == category.slug,
                                        onClick = { selectedCategorySlug = category.slug },
                                        label = { Text(category.label) }
                                    )
                                }
                            }
                        }

                        items(products, key = { it.id }) { product ->
                            ProductCard(
                                product = product,
                                onClick = { onProductClick(product.id) },
                                modifier = Modifier.fillMaxWidth()
                            )
                        }

                        if (isLoading && products.isEmpty()) {
                            item(span = { GridItemSpan(maxLineSpan) }) {
                                Box(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .padding(24.dp),
                                    contentAlignment = Alignment.Center
                                ) {
                                    CircularProgressIndicator(
                                        color = SportGreen,
                                        strokeWidth = 2.5.dp,
                                        modifier = Modifier.size(28.dp)
                                    )
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}
