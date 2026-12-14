package com.example.sportshop

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.foundation.layout.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.lifecycleScope
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import com.example.sportshop.data.api.ApiClient
import com.example.sportshop.data.local.TokenManager
import com.example.sportshop.data.repository.*
import com.example.sportshop.navigation.NavGraph
import com.example.sportshop.navigation.Screen
import com.example.sportshop.navigation.bottomNavItems
import com.example.sportshop.ui.theme.SportOrange
import com.example.sportshop.ui.theme.SportShopTheme
import com.example.sportshop.viewmodel.*
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.launch
import kotlinx.coroutines.runBlocking
import kotlinx.coroutines.withContext
import java.net.InetSocketAddress
import java.net.Socket

class     MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()

        val tokenManager = TokenManager(applicationContext)

        // Wire up ApiClient with token from DataStore and handle session expiration gracefully
        ApiClient.init(
            provider = {
                runBlocking { tokenManager.tokenFlow.first() }
            },
            onUnauthorizedCallback = {
                lifecycleScope.launch {
                    tokenManager.clearAll()
                }
            }
        )

        // Auto-detect hanya untuk konfigurasi server lokal; URL ngrok dipakai langsung.
        lifecycleScope.launch {
            autoDetectServer()
        }

        val authRepository = AuthRepository(tokenManager)
        val productRepository = ProductRepository()
        val cartRepository = CartRepository()
        val orderRepository = OrderRepository()
        val wishlistRepository = WishlistRepository()

        setContent {
            SportShopTheme {
                val navController = rememberNavController()

                val authViewModel: AuthViewModel = remember {
                    AuthViewModel(authRepository, tokenManager)
                }
                val homeViewModel: HomeViewModel = remember { HomeViewModel(productRepository) }
                val productViewModel: ProductViewModel = remember { ProductViewModel(productRepository) }
                val cartViewModel: CartViewModel = remember { CartViewModel(cartRepository) }
                val orderViewModel: OrderViewModel = remember { OrderViewModel(orderRepository) }
                val wishlistViewModel: WishlistViewModel = remember { WishlistViewModel(wishlistRepository) }

                val token by authViewModel.tokenFlow.collectAsState()
                val cartCount by cartViewModel.count.collectAsState()

                // Load cart/wishlist on startup if logged in, otherwise reset
                LaunchedEffect(token) {
                    if (token != null) {
                        cartViewModel.loadCart()
                        wishlistViewModel.load()
                    } else {
                        cartViewModel.clearCart()
                    }
                }

                val navBackStackEntry by navController.currentBackStackEntryAsState()
                val currentRoute = navBackStackEntry?.destination?.route

                val showBottomBar = token != null &&
                    currentRoute != null &&
                    currentRoute != Screen.Splash.route &&
                    currentRoute != Screen.Login.route &&
                    currentRoute != Screen.Register.route &&
                    currentRoute != Screen.ForgotPassword.route &&
                    !currentRoute.startsWith("product/") &&
                    currentRoute != Screen.Checkout.route &&
                    !currentRoute.startsWith("order/")

                Scaffold(
                    modifier = Modifier.fillMaxSize(),
                    containerColor = if (currentRoute == Screen.Splash.route) {
                        Color(0xFF0B1423)
                    } else {
                        Color(0xFFF6FBF4)
                    },
                    bottomBar = {
                        if (showBottomBar) {
                            NavigationBar(
                                containerColor = Color(0xFFFFFFFF),
                                tonalElevation = 0.dp,
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .windowInsetsPadding(WindowInsets.navigationBars)
                            ) {
                                bottomNavItems.forEach { item ->
                                    val selected = currentRoute == item.screen.route ||
                                        (item.screen == Screen.ProductList && currentRoute?.startsWith("products") == true)
                                    NavigationBarItem(
                                        selected = selected,
                                        onClick = {
                                            if (!selected) {
                                                navController.navigate(
                                                    if (item.screen == Screen.ProductList) Screen.ProductList.createRoute()
                                                    else item.screen.route
                                                ) {
                                                    popUpTo(Screen.Home.route) { saveState = true }
                                                    launchSingleTop = true
                                                    restoreState = true
                                                }
                                            }
                                        },
                                        icon = {
                                            BadgedBox(badge = {
                                                if (item.screen == Screen.Cart && cartCount > 0) {
                                                    Badge(
                                                        containerColor = SportOrange,
                                                        contentColor = Color.White
                                                    ) { Text(cartCount.toString()) }
                                                }
                                            }) {
                                                Icon(
                                                    item.icon,
                                                    contentDescription = item.label,
                                                    modifier = Modifier.size(20.dp)
                                                )
                                            }
                                        },
                                        label = {
                                            Text(
                                                item.label,
                                                fontSize = 11.sp,
                                                fontWeight = androidx.compose.ui.text.font.FontWeight.Medium
                                            )
                                        },
                                        colors = NavigationBarItemDefaults.colors(
                                            selectedIconColor = Color(0xFF005430),
                                            selectedTextColor = Color(0xFF005430),
                                            unselectedIconColor = Color(0xFF3F4941),
                                            unselectedTextColor = Color(0xFF3F4941),
                                            indicatorColor = Color(0xFFDAE5DA)
                                        )
                                    )
                                }
                            }
                        }
                    }
                ) { paddingValues ->
                    Box(
                        modifier = Modifier
                            .padding(paddingValues)
                            .consumeWindowInsets(paddingValues)
                    ) {
                        NavGraph(
                            navController = navController,
                            authViewModel = authViewModel,
                            homeViewModel = homeViewModel,
                            productViewModel = productViewModel,
                            cartViewModel = cartViewModel,
                            orderViewModel = orderViewModel,
                            wishlistViewModel = wishlistViewModel
                        )
                    }
                }
            }
        }
    }

    /**
     * Coba koneksi TCP ke daftar IP kandidat server.
     * IP yang berhasil digunakan sebagai BASE_URL.
     * Emulator memakai gateway host; perangkat fisik memakai IP Wi-Fi laptop.
     */
    private suspend fun autoDetectServer() = withContext(Dispatchers.IO) {
        if (!ApiClient.isUsingLocalBaseUrl()) return@withContext

        val port = 8000
        val candidates = if (ApiClient.isRunningOnEmulator()) {
            listOf("10.0.2.2", BuildConfig.HOST_IP)
        } else {
            listOf(BuildConfig.HOST_IP)
        }.distinct()

        for (ip in candidates) {
            try {
                Socket().use { socket ->
                    socket.connect(InetSocketAddress(ip, port), 2000)
                }
                val newUrl = "http://$ip:$port/api/"
                ApiClient.setBaseUrl(newUrl)
                return@withContext
            } catch (_: Exception) {
                // Coba IP berikutnya
            }
        }
    }
}
