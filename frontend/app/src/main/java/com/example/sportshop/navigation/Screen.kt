package com.example.sportshop.navigation

import android.net.Uri
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.ui.graphics.vector.ImageVector

sealed class Screen(val route: String) {
    object Splash : Screen("splash")
    object Login : Screen("login")
    object Register : Screen("register")
    object ForgotPassword : Screen("forgot-password")
    object Home : Screen("home")
    object ProductList : Screen("products?title={title}") {
        fun createRoute(title: String = "Semua Produk") = "products?title=${Uri.encode(title)}"
    }
    object ProductDetail : Screen("product/{id}") {
        fun createRoute(id: Int) = "product/$id"
    }
    object Cart : Screen("cart")
    object Checkout : Screen("checkout")
    object OrderHistory : Screen("orders")
    object OrderDetail : Screen("order/{id}") {
        fun createRoute(id: Int) = "order/$id"
    }
    object PaymentWebView : Screen("payment-webview/{orderId}/{redirectUrl}") {
        fun createRoute(orderId: Int, redirectUrl: String): String {
            val encoded = android.util.Base64.encodeToString(
                redirectUrl.toByteArray(Charsets.UTF_8),
                android.util.Base64.URL_SAFE or android.util.Base64.NO_WRAP
            )
            return "payment-webview/$orderId/$encoded"
        }
    }
    object PaymentResult : Screen("payment-result/{orderId}") {
        fun createRoute(orderId: Int) = "payment-result/$orderId"
    }
    object Wishlist : Screen("wishlist")
    object Profile : Screen("profile")
}

data class BottomNavItem(
    val screen: Screen,
    val icon: ImageVector,
    val label: String
)

val bottomNavItems = listOf(
    BottomNavItem(Screen.Home, Icons.Default.Home, "Beranda"),
    BottomNavItem(Screen.ProductList, Icons.Default.GridView, "Produk"),
    BottomNavItem(Screen.Cart, Icons.Default.ShoppingBag, "Keranjang"),
    BottomNavItem(Screen.Wishlist, Icons.Default.Favorite, "Wishlist"),
    BottomNavItem(Screen.Profile, Icons.Default.Person, "Profil")
)
