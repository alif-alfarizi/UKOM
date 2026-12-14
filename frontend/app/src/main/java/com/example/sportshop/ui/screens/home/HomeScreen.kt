package com.example.sportshop.ui.screens.home

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.BasicTextField
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.DirectionsRun
import androidx.compose.material.icons.filled.Favorite
import androidx.compose.material.icons.filled.FavoriteBorder
import androidx.compose.material.icons.filled.Percent
import androidx.compose.material.icons.filled.Search
import androidx.compose.material.icons.filled.ShoppingBag
import androidx.compose.material.icons.filled.SportsBasketball
import androidx.compose.material.icons.filled.SportsSoccer
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.filled.Tune
import androidx.compose.material3.Badge
import androidx.compose.material3.BadgedBox
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextDecoration
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.compose.LifecycleEventEffect
import coil.compose.SubcomposeAsyncImage
import com.example.sportshop.R
import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.ui.components.PullToRefreshContainer
import com.example.sportshop.ui.components.ShopEmptyState
import com.example.sportshop.ui.components.formatRupiah
import com.example.sportshop.viewmodel.CartViewModel
import com.example.sportshop.viewmodel.HomeViewModel
import com.example.sportshop.viewmodel.WishlistViewModel
import java.util.Locale

private val HomeGreen = Color(0xFF005430)
private val HomeOrange = Color(0xFFA43D00)
private val HomeBackground = Color(0xFFF6FBF4)
private val HomeSurfaceLow = Color(0xFFF1F5EE)
private val HomeOutline = Color(0xFFBEC9BF)
private val HomeText = Color(0xFF181D19)
private val HomeMuted = Color(0xFF3F4941)
private val HomeFontFamily = FontFamily.SansSerif

private data class HomeProductDisplay(
    val brand: String,
    val name: String,
    val category: String,
    val originalPrice: Long?,
    val price: Long,
    val discountPercent: Int,
    val rating: Float,
    val stock: Int,
    val imageUrl: String?,
    val productId: Int?
)

private data class HomeCategory(val label: String, val icon: ImageVector?)

private val homeCategories = listOf(
    HomeCategory("Semua", null),
    HomeCategory("Lari", Icons.AutoMirrored.Filled.DirectionsRun),
    HomeCategory("Sepak Bola", Icons.Default.SportsSoccer),
    HomeCategory("Futsal", Icons.Default.SportsSoccer),
    HomeCategory("Basket", Icons.Default.SportsBasketball),
    HomeCategory("Casual", null)
)

@Composable
fun HomeScreen(
    viewModel: HomeViewModel,
    cartViewModel: CartViewModel,
    userName: String?,
    wishlistViewModel: WishlistViewModel? = null,
    onProductClick: (Int) -> Unit,
    onSearchClick: () -> Unit = {},
    onCategoryClick: (String) -> Unit = {},
    onSeeAllFeatured: () -> Unit = {},
    onSeeAllNew: () -> Unit = {},
    onSeeAllSale: () -> Unit = {},
    onCartClick: () -> Unit
) {
    var searchQuery by remember { mutableStateOf("") }
    var selectedCategory by remember { mutableStateOf("Semua") }

    val cartCount by cartViewModel.count.collectAsState()
    val wishlistItems by wishlistViewModel?.items?.collectAsState()
        ?: remember { mutableStateOf(emptyList()) }
    val featuredProducts by viewModel.featured.collectAsState()
    val isLoading by viewModel.isLoading.collectAsState()
    val error by viewModel.error.collectAsState()

    LifecycleEventEffect(Lifecycle.Event.ON_RESUME) {
        viewModel.loadAll()
    }

    val displayedProducts = remember(featuredProducts) {
        featuredProducts.filter { it.isFeatured }.map { product ->
            HomeProductDisplay(
                brand = product.brand,
                name = product.name,
                category = product.category?.name.orEmpty(),
                originalPrice = product.price.takeIf { product.salePrice != null },
                price = product.finalPrice,
                discountPercent = product.discountPercent,
                rating = product.rating,
                stock = product.stock,
                imageUrl = product.imageUrl,
                productId = product.id
            )
        }
    }

    val filteredProducts = remember(searchQuery, selectedCategory, displayedProducts) {
        displayedProducts.filter { product ->
            val matchesQuery = searchQuery.isBlank() ||
                product.name.contains(searchQuery, ignoreCase = true) ||
                product.brand.contains(searchQuery, ignoreCase = true)
            val matchesCategory = selectedCategory == "Semua" ||
                product.category.contains(selectedCategory, ignoreCase = true)
            matchesQuery && matchesCategory
        }.take(12)
    }

    Scaffold(
        containerColor = HomeBackground,
        topBar = {
            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .background(HomeBackground)
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 16.dp, vertical = 12.dp),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Image(
                            painter = painterResource(R.drawable.sport_shop_logo),
                            contentDescription = "Logo SportShop",
                            modifier = Modifier
                                .size(40.dp)
                                .clip(RoundedCornerShape(12.dp)),
                            contentScale = ContentScale.Crop
                        )
                        Spacer(Modifier.width(12.dp))
                        Column {
                            Text(
                                "SportShop",
                                color = HomeText,
                                fontFamily = HomeFontFamily,
                                fontSize = 14.sp,
                                fontWeight = FontWeight.SemiBold,
                                lineHeight = 17.sp
                            )
                            Text(
                                "Sepatu Olahraga Pelajar",
                                color = HomeMuted,
                                fontFamily = HomeFontFamily,
                                fontSize = 12.sp,
                                lineHeight = 15.sp
                            )
                        }
                    }

                    BadgedBox(
                        badge = {
                            if (cartCount > 0) {
                                Badge(
                                    containerColor = HomeOrange,
                                    contentColor = Color.White
                                ) {
                                    Text(cartCount.toString(), fontSize = 10.sp, fontWeight = FontWeight.Bold)
                                }
                            }
                        }
                    ) {
                        IconButton(
                            onClick = onCartClick,
                            modifier = Modifier
                                .size(40.dp)
                                .clip(CircleShape)
                                .background(Color.White)
                        ) {
                            Icon(
                                Icons.Default.ShoppingBag,
                                contentDescription = "Buka keranjang belanja",
                                tint = HomeText,
                                modifier = Modifier.size(20.dp)
                            )
                        }
                    }
                }
                androidx.compose.material3.HorizontalDivider(color = HomeOutline.copy(alpha = 0.5f))
            }
        }
    ) { paddingValues ->
        PullToRefreshContainer(
            refreshing = isLoading,
            onRefresh = { viewModel.loadAll() },
            modifier = Modifier.fillMaxSize().padding(paddingValues)
        ) {
            LazyColumn(
                modifier = Modifier.fillMaxSize(),
                contentPadding = PaddingValues(start = 16.dp, end = 16.dp, top = 16.dp, bottom = 16.dp),
                verticalArrangement = Arrangement.spacedBy(28.dp)
            ) {
                item {
                    HomeSearchField(
                        value = searchQuery,
                        onValueChange = { searchQuery = it },
                        onFilterClick = onSearchClick
                    )
                }

                item { StudentPromoBanner(onPromoClick = onSeeAllSale) }

                item {
                    CategorySection(
                        selectedCategory = selectedCategory,
                        onCategorySelected = {
                            selectedCategory = it
                            onCategoryClick(it)
                        },
                        onSeeAllClick = onSeeAllFeatured
                    )
                }

                item {
                    ProductSection(
                        products = filteredProducts,
                        totalProducts = filteredProducts.size,
                        featuredProductCount = displayedProducts.size,
                        isLoading = isLoading && displayedProducts.isEmpty(),
                        error = error,
                        onRetry = { viewModel.loadAll() },
                        onProductClick = onProductClick,
                        onWishlistToggle = { id -> wishlistViewModel?.toggle(id) },
                        isInWishlist = { id -> wishlistItems.any { it.productId == id } }
                    )
                }
            }
        }
    }
}

@Composable
private fun HomeSearchField(
    value: String,
    onValueChange: (String) -> Unit,
    onFilterClick: () -> Unit
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .height(44.dp)
            .clip(RoundedCornerShape(12.dp))
            .background(Color.White)
            .border(1.dp, HomeOutline, RoundedCornerShape(12.dp))
            .padding(horizontal = 12.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Icon(
            Icons.Default.Search,
            contentDescription = "Cari",
            tint = Color(0xFF6F7A71),
            modifier = Modifier.size(20.dp)
        )
        Spacer(Modifier.width(8.dp))
        Box(modifier = Modifier.weight(1f)) {
            if (value.isEmpty()) {
                Text(
                    "Cari sepatu lari, futsal, basket...",
                    color = Color(0xFF6F7A71),
                    fontFamily = HomeFontFamily,
                    fontSize = 12.sp,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )
            }
            BasicTextField(
                value = value,
                onValueChange = onValueChange,
                singleLine = true,
                textStyle = TextStyle(
                    color = HomeText,
                    fontFamily = HomeFontFamily,
                    fontSize = 12.sp
                ),
                modifier = Modifier.fillMaxWidth()
            )
        }
        Spacer(Modifier.width(8.dp))
        IconButton(
            onClick = onFilterClick,
            modifier = Modifier
                .size(32.dp)
                .clip(RoundedCornerShape(6.dp))
                .background(HomeSurfaceLow)
        ) {
            Icon(Icons.Default.Tune, contentDescription = "Filter pencarian", tint = HomeGreen, modifier = Modifier.size(18.dp))
        }
    }
}

@Composable
private fun StudentPromoBanner(onPromoClick: () -> Unit) {
    BoxWithConstraints(
        modifier = Modifier
            .fillMaxWidth()
            .aspectRatio(1376f / 768f)
            .clip(RoundedCornerShape(20.dp))
    ) {
        Image(
            painter = painterResource(R.drawable.banner_sportshop_promo_pelajar),
            contentDescription = "Promo pelajar: diskon hingga 35 persen untuk sepatu lari dan futsal",
            modifier = Modifier.fillMaxSize(),
            contentScale = ContentScale.FillBounds
        )
        Box(
            modifier = Modifier
                .offset(x = maxWidth * 0.067f, y = maxHeight * 0.773f)
                .size(width = maxWidth * 0.31f, height = maxHeight * 0.115f)
                .clickable(
                    onClickLabel = "Lihat Promo",
                    role = Role.Button,
                    onClick = onPromoClick
                )
        )
    }
}

@Composable
private fun CategorySection(
    selectedCategory: String,
    onCategorySelected: (String) -> Unit,
    onSeeAllClick: () -> Unit
) {
    Column {
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text(
                "Kategori Sepatu",
                color = HomeText,
                fontFamily = HomeFontFamily,
                fontSize = 16.sp,
                fontWeight = FontWeight.SemiBold
            )
            Text(
                "Lihat semua",
                color = HomeGreen,
                fontFamily = HomeFontFamily,
                fontSize = 12.sp,
                fontWeight = FontWeight.SemiBold,
                modifier = Modifier.clickable(onClick = onSeeAllClick)
            )
        }
        Spacer(Modifier.height(12.dp))
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .horizontalScroll(rememberScrollState()),
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            homeCategories.forEach { category ->
                val selected = selectedCategory == category.label
                Surface(
                    shape = CircleShape,
                    color = if (selected) HomeGreen else Color.White,
                    border = if (selected) null else BorderStroke(1.dp, HomeOutline),
                    modifier = Modifier
                        .height(36.dp)
                        .clickable { onCategorySelected(category.label) }
                ) {
                    Row(
                        modifier = Modifier.padding(horizontal = 14.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(6.dp)
                    ) {
                        category.icon?.let {
                            Icon(
                                it,
                                contentDescription = null,
                                tint = if (selected) Color.White else HomeGreen,
                                modifier = Modifier.size(16.dp)
                            )
                        }
                        Text(
                            category.label,
                            color = if (selected) Color.White else HomeText,
                            fontFamily = HomeFontFamily,
                            fontSize = 12.sp,
                            fontWeight = FontWeight.SemiBold
                        )
                    }
                }
            }
        }
    }
}

@Composable
private fun ProductSection(
    products: List<HomeProductDisplay>,
    totalProducts: Int,
    featuredProductCount: Int,
    isLoading: Boolean,
    error: String?,
    onRetry: () -> Unit,
    onProductClick: (Int) -> Unit,
    onWishlistToggle: (Int) -> Unit,
    isInWishlist: (Int) -> Boolean
) {
    Column {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(bottom = 12.dp),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text(
                "Produk Unggulan",
                color = HomeText,
                fontFamily = HomeFontFamily,
                fontSize = 16.sp,
                fontWeight = FontWeight.SemiBold
            )
            Text(
                "$totalProducts produk",
                color = HomeMuted,
                fontFamily = HomeFontFamily,
                fontSize = 12.sp
            )
        }

        when {
            isLoading -> Box(
                modifier = Modifier.fillMaxWidth().padding(vertical = 32.dp),
                contentAlignment = Alignment.Center
            ) {
                CircularProgressIndicator(color = HomeGreen, strokeWidth = 2.dp)
            }
            products.isEmpty() && error != null -> ShopEmptyState(
                icon = Icons.Default.Search,
                title = "Gagal memuat katalog",
                description = error,
                actionLabel = "Coba Lagi",
                onAction = onRetry
            )
            products.isEmpty() && featuredProductCount == 0 -> ShopEmptyState(
                icon = Icons.Default.Search,
                title = "Belum ada produk unggulan",
                description = "Produk yang ditandai sebagai unggulan oleh admin akan muncul di Beranda.",
                actionLabel = "Muat Ulang",
                onAction = onRetry
            )
            products.isEmpty() -> ShopEmptyState(
                icon = Icons.Default.Search,
                title = "Produk tidak ditemukan",
                description = "Coba kata kunci atau kategori lain.",
                actionLabel = "Tampilkan Semua",
                onAction = onRetry
            )
            else -> products.chunked(2).forEach { rowProducts ->
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(IntrinsicSize.Min),
                    horizontalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    rowProducts.forEach { product ->
                        HomeProductCard(
                            product = product,
                            isInWishlist = product.productId?.let(isInWishlist) == true,
                            onClick = {
                                product.productId?.let(onProductClick)
                            },
                            onWishlistClick = {
                                product.productId?.let(onWishlistToggle)
                            },
                            modifier = Modifier.weight(1f)
                        )
                    }
                    if (rowProducts.size == 1) Spacer(Modifier.weight(1f))
                }
                Spacer(Modifier.height(12.dp))
            }
        }
    }
}

@Composable
private fun HomeProductCard(
    product: HomeProductDisplay,
    isInWishlist: Boolean,
    onClick: () -> Unit,
    onWishlistClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    Surface(
        modifier = modifier
            .fillMaxHeight()
            .clip(RoundedCornerShape(16.dp))
            .clickable(enabled = product.productId != null, onClick = onClick),
        shape = RoundedCornerShape(16.dp),
        color = Color.White,
        border = BorderStroke(1.dp, HomeOutline)
    ) {
        Column(modifier = Modifier.fillMaxSize()) {
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .aspectRatio(1f)
                    .background(HomeSurfaceLow)
            ) {
                SubcomposeAsyncImage(
                    model = product.imageUrl?.let(ApiClient::resolveUrl),
                    contentDescription = product.name,
                    contentScale = ContentScale.Fit,
                    alignment = Alignment.Center,
                    modifier = Modifier.fillMaxSize()
                )
                if (product.discountPercent > 0) {
                    Surface(
                        color = HomeOrange,
                        shape = RoundedCornerShape(
                            topStart = 4.dp,
                            topEnd = 12.dp,
                            bottomEnd = 12.dp,
                            bottomStart = 12.dp
                        ),
                        border = BorderStroke(1.dp, Color.White.copy(alpha = 0.8f)),
                        shadowElevation = 4.dp,
                        modifier = Modifier
                            .align(Alignment.TopStart)
                            .padding(8.dp)
                    ) {
                        Row(
                            modifier = Modifier.padding(start = 4.dp, end = 9.dp, top = 4.dp, bottom = 4.dp),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.spacedBy(5.dp)
                        ) {
                            Box(
                                modifier = Modifier
                                    .size(18.dp)
                                    .clip(CircleShape)
                                    .background(Color.White),
                                contentAlignment = Alignment.Center
                            ) {
                                Icon(
                                    Icons.Default.Percent,
                                    contentDescription = null,
                                    tint = HomeOrange,
                                    modifier = Modifier.size(12.dp)
                                )
                            }
                            Text(
                                "DISKON ${product.discountPercent}%",
                                color = Color.White,
                                fontSize = 9.sp,
                                fontWeight = FontWeight.ExtraBold,
                                letterSpacing = 0.3.sp
                            )
                        }
                    }
                }
                Box(
                    modifier = Modifier
                        .align(Alignment.TopEnd)
                        .padding(8.dp)
                        .size(32.dp)
                        .clip(CircleShape)
                        .background(Color.White.copy(alpha = 0.92f))
                        .clickable(enabled = product.productId != null, onClick = onWishlistClick),
                    contentAlignment = Alignment.Center
                ) {
                    Icon(
                        if (isInWishlist) Icons.Default.Favorite else Icons.Default.FavoriteBorder,
                        contentDescription = "Simpan ${product.name} ke wishlist",
                        tint = if (isInWishlist) HomeOrange else HomeMuted,
                        modifier = Modifier.size(18.dp)
                    )
                }
            }

            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .fillMaxHeight()
                    .padding(12.dp)
            ) {
                Text(
                    product.brand.uppercase(),
                    color = HomeGreen,
                    fontFamily = HomeFontFamily,
                    fontSize = 10.sp,
                    fontWeight = FontWeight.SemiBold,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )
                Spacer(Modifier.height(3.dp))
                Text(
                    product.name,
                    color = HomeText,
                    fontFamily = HomeFontFamily,
                    fontSize = 13.sp,
                    lineHeight = 17.sp,
                    fontWeight = FontWeight.SemiBold,
                    maxLines = 2,
                    minLines = 2,
                    overflow = TextOverflow.Ellipsis
                )
                Spacer(Modifier.height(8.dp))
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(42.dp),
                    verticalArrangement = Arrangement.Bottom
                ) {
                    product.originalPrice?.let {
                        Text(
                            formatRupiah(it),
                            color = HomeMuted,
                            fontFamily = HomeFontFamily,
                            fontSize = 11.sp,
                            lineHeight = 14.sp,
                            textDecoration = TextDecoration.LineThrough,
                            maxLines = 1
                        )
                    }
                    Text(
                        formatRupiah(product.price),
                        color = HomeText,
                        fontFamily = HomeFontFamily,
                        fontSize = 15.sp,
                        lineHeight = 19.sp,
                        fontWeight = FontWeight.SemiBold,
                        maxLines = 1
                    )
                }
                Spacer(Modifier.weight(1f))
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Icon(
                            Icons.Default.Star,
                            contentDescription = null,
                            tint = Color(0xFFF59E0B),
                            modifier = Modifier.requiredSize(14.dp)
                        )
                        Spacer(Modifier.width(3.dp))
                        Text(
                            String.format(Locale.US, "%.1f", product.rating),
                            color = HomeMuted,
                            fontFamily = HomeFontFamily,
                            fontSize = 11.sp,
                            maxLines = 1
                        )
                    }
                    Text(
                        if (product.stock > 0) "Stok ${product.stock}" else "Habis",
                        color = if (product.stock > 0) HomeGreen else HomeOrange,
                        fontFamily = HomeFontFamily,
                        fontSize = 10.sp,
                        fontWeight = FontWeight.SemiBold,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )
                }
            }
        }
    }
}
