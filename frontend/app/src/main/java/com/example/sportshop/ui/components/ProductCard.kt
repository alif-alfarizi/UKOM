package com.example.sportshop.ui.components

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Favorite
import androidx.compose.material.icons.filled.FavoriteBorder
import androidx.compose.material.icons.filled.Star
import androidx.compose.material3.*
import androidx.compose.runtime.Composable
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
import coil.compose.SubcomposeAsyncImage
import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.data.model.ProductModel
import com.example.sportshop.ui.theme.*
import java.text.NumberFormat
import java.util.Locale

fun formatRupiah(amount: Long): String {
    val formatter = NumberFormat.getNumberInstance(Locale.forLanguageTag("id-ID"))
    return "Rp ${formatter.format(amount)}"
}

@Composable
fun ProductCard(
    product: ProductModel,
    onClick: () -> Unit,
    onWishlistToggle: (() -> Unit)? = null,
    isInWishlist: Boolean = false,
    modifier: Modifier = Modifier
) {
    val categoryName = product.category?.name ?: ""
    val categoryIcon = when {
        categoryName.contains("Lari", ignoreCase = true) -> "👟"
        categoryName.contains("Futsal", ignoreCase = true) -> "⚽"
        categoryName.contains("Basket", ignoreCase = true) -> "🏀"
        categoryName.contains("Jersey", ignoreCase = true) || categoryName.contains("Pakaian", ignoreCase = true) -> "👕"
        categoryName.contains("Tas", ignoreCase = true) || categoryName.contains("Aksesoris", ignoreCase = true) -> "🎒"
        categoryName.contains("Gym", ignoreCase = true) -> "🏋️"
        categoryName.contains("Bola", ignoreCase = true) || categoryName.contains("Raket", ignoreCase = true) -> "🏸"
        categoryName.contains("Sepatu", ignoreCase = true) -> "👟"
        else -> "🏷️"
    }

    Surface(
        modifier = modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(16.dp))
            .clickable(onClick = onClick),
        shape = RoundedCornerShape(16.dp),
        color = Color.White,
        border = BorderStroke(1.dp, SportLine),
        shadowElevation = 1.dp
    ) {
        Column {
            // Product Image Container
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .aspectRatio(1f)
                    .background(SportSurfaceSubtle)
            ) {
                SubcomposeAsyncImage(
                    model = ApiClient.resolveUrl(product.imageUrl),
                    contentDescription = product.name,
                    modifier = Modifier.fillMaxSize(),
                    contentScale = ContentScale.Fit,
                    alignment = Alignment.Center,
                    loading = {
                        Box(
                            modifier = Modifier
                                .fillMaxSize()
                                .background(SportSurfaceSubtle),
                            contentAlignment = Alignment.Center
                        ) {
                            CircularProgressIndicator(
                                modifier = Modifier.size(22.dp),
                                color = SportGreen,
                                strokeWidth = 2.dp
                            )
                        }
                    },
                    error = {
                        Box(
                            modifier = Modifier
                                .fillMaxSize()
                                .background(SportGreenLight),
                            contentAlignment = Alignment.Center
                        ) {
                            Column(horizontalAlignment = Alignment.CenterHorizontally) {
                                Text(
                                    text = categoryIcon,
                                    fontSize = 38.sp
                                )
                                Spacer(Modifier.height(4.dp))
                                Text(
                                    text = product.brand.ifBlank { "SPORTSHOP" },
                                    fontSize = 9.sp,
                                    color = SportGreenDark,
                                    fontWeight = FontWeight.Bold,
                                    letterSpacing = 0.5.sp
                                )
                            }
                        }
                    }
                )

                // Top Left: Category Badge Pill
                val displayCategory = if (categoryName.isNotBlank()) categoryName else "Olahraga"
                Surface(
                    shape = RoundedCornerShape(50),
                    color = Color.Black.copy(alpha = 0.65f),
                    modifier = Modifier
                        .padding(8.dp)
                        .align(Alignment.TopStart)
                ) {
                    Text(
                        text = displayCategory,
                        color = Color.White,
                        fontSize = 9.sp,
                        fontWeight = FontWeight.Bold,
                        modifier = Modifier.padding(horizontal = 7.dp, vertical = 2.5.dp)
                    )
                }

                // Discount Badge (Left below category if available)
                if (product.discountPercent > 0) {
                    Surface(
                        shape = RoundedCornerShape(6.dp),
                        color = SportOrange,
                        modifier = Modifier
                            .padding(start = 8.dp, top = 32.dp)
                            .align(Alignment.TopStart)
                    ) {
                        Text(
                            text = "-${product.discountPercent}%",
                            color = Color.White,
                            fontSize = 9.sp,
                            fontWeight = FontWeight.ExtraBold,
                            modifier = Modifier.padding(horizontal = 5.dp, vertical = 1.5.dp)
                        )
                    }
                }

                // Top Right: Wishlist Toggle Button
                if (onWishlistToggle != null) {
                    Surface(
                        shape = CircleShape,
                        color = Color.White.copy(alpha = 0.95f),
                        shadowElevation = 2.dp,
                        modifier = Modifier
                            .align(Alignment.TopEnd)
                            .padding(6.dp)
                            .size(32.dp)
                            .clickable(onClick = onWishlistToggle)
                    ) {
                        Box(contentAlignment = Alignment.Center) {
                            Icon(
                                imageVector = if (isInWishlist) Icons.Default.Favorite else Icons.Default.FavoriteBorder,
                                contentDescription = "Simpan ke Wishlist",
                                tint = if (isInWishlist) SportError else SportMuted,
                                modifier = Modifier.size(17.dp)
                            )
                        }
                    }
                }
            }

            // Product Details Section
            Column(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 11.dp, vertical = 10.dp)
            ) {
                // Brand Text
                Text(
                    text = product.brand.uppercase(),
                    fontSize = 9.5.sp,
                    color = SportGreen,
                    fontWeight = FontWeight.ExtraBold,
                    letterSpacing = 0.5.sp,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )

                Spacer(Modifier.height(2.dp))

                // Product Name
                Text(
                    text = product.name,
                    fontSize = 12.5.sp,
                    fontWeight = FontWeight.SemiBold,
                    lineHeight = 16.5.sp,
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis,
                    color = SportInk,
                    modifier = Modifier.heightIn(min = 34.dp)
                )

                Spacer(Modifier.height(6.dp))

                // Pricing
                if (product.salePrice != null) {
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(4.dp)
                    ) {
                        Text(
                            text = formatRupiah(product.salePrice),
                            fontSize = 13.5.sp,
                            fontWeight = FontWeight.ExtraBold,
                            color = SportGreen
                        )
                        Text(
                            text = formatRupiah(product.price),
                            fontSize = 10.sp,
                            color = SportMuted,
                            textDecoration = TextDecoration.LineThrough
                        )
                    }
                } else {
                    Text(
                        text = formatRupiah(product.price),
                        fontSize = 13.5.sp,
                        fontWeight = FontWeight.ExtraBold,
                        color = SportInk
                    )
                }

                Spacer(Modifier.height(8.dp))

                // Footer Info Row: Rating & Stock Availability
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.SpaceBetween
                ) {
                    // Rating Badge
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        modifier = Modifier
                            .background(SportWarningLight, RoundedCornerShape(4.dp))
                            .padding(horizontal = 5.dp, vertical = 2.dp)
                    ) {
                        Icon(
                            imageVector = Icons.Default.Star,
                            contentDescription = null,
                            tint = Color(0xFFF59E0B),
                            modifier = Modifier.size(11.dp)
                        )
                        Spacer(Modifier.width(2.dp))
                        Text(
                            text = String.format(Locale.US, "%.1f", product.rating),
                            fontSize = 10.sp,
                            fontWeight = FontWeight.Bold,
                            color = Color(0xFFB45309)
                        )
                    }

                    // Stock Availability Status
                    val isLowStock = product.stock in 1..10
                    val isOutOfStock = product.stock <= 0
                    val (stockBg, stockColor, stockLabel) = when {
                        isOutOfStock -> Triple(SportErrorLight, SportError, "Habis")
                        isLowStock -> Triple(SportWarningLight, SportWarning, "Sisa ${product.stock}")
                        else -> Triple(SportSuccessLight, SportSuccess, "Stok ${product.stock}")
                    }

                    Surface(
                        shape = RoundedCornerShape(4.dp),
                        color = stockBg
                    ) {
                        Text(
                            text = stockLabel,
                            fontSize = 9.5.sp,
                            fontWeight = FontWeight.Bold,
                            color = stockColor,
                            modifier = Modifier.padding(horizontal = 5.dp, vertical = 2.dp)
                        )
                    }
                }
            }
        }
    }
}

@Composable
fun SectionTitle(
    text: String,
    onSeeAll: (() -> Unit)? = null
) {
    ShopSectionHeader(
        title = text,
        onSeeAll = onSeeAll
    )
}
