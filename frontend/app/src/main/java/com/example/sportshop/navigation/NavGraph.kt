package com.example.sportshop.navigation

import android.net.Uri
import androidx.compose.runtime.*
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.navArgument
import com.example.sportshop.ui.screens.SplashScreen
import com.example.sportshop.ui.screens.auth.LoginScreen
import com.example.sportshop.ui.screens.auth.ForgotPasswordScreen
import com.example.sportshop.ui.screens.auth.RegisterScreen
import com.example.sportshop.ui.screens.cart.CartScreen
import com.example.sportshop.ui.screens.checkout.CheckoutScreen
import com.example.sportshop.ui.screens.home.HomeScreen
import com.example.sportshop.ui.screens.order.OrderDetailScreen
import com.example.sportshop.ui.screens.order.OrderHistoryScreen
import com.example.sportshop.ui.screens.payment.PaymentResultScreen
import com.example.sportshop.ui.screens.payment.PaymentWebViewScreen
import com.example.sportshop.ui.screens.product.ProductDetailScreen
import com.example.sportshop.ui.screens.product.ProductListScreen
import com.example.sportshop.ui.screens.profile.ProfileScreen
import com.example.sportshop.ui.screens.wishlist.WishlistScreen
import com.example.sportshop.viewmodel.*
import com.example.sportshop.viewmodel.PaymentState

@Composable
fun NavGraph(
    navController: NavHostController,
    authViewModel: AuthViewModel,
    homeViewModel: HomeViewModel,
    productViewModel: ProductViewModel,
    cartViewModel: CartViewModel,
    orderViewModel: OrderViewModel,
    wishlistViewModel: WishlistViewModel
) {
    val token by authViewModel.tokenFlow.collectAsState()
    val isLoggedIn = token != null
    val userName by authViewModel.userNameFlow.collectAsState()

    // Proteksi login wajib: jika pengguna belum login atau logout, arahkan ke LoginScreen
    LaunchedEffect(isLoggedIn) {
        if (!isLoggedIn) {
            val currentRoute = navController.currentDestination?.route
            if (currentRoute != null &&
                currentRoute != Screen.Splash.route &&
                currentRoute != Screen.Login.route &&
                currentRoute != Screen.Register.route &&
                currentRoute != Screen.ForgotPassword.route
            ) {
                navController.navigate(Screen.Login.route) {
                    popUpTo(0) { inclusive = true }
                }
            }
        }
    }

    NavHost(navController = navController, startDestination = Screen.Splash.route) {

        composable(Screen.Splash.route) {
            SplashScreen(
                isLoggedIn = isLoggedIn,
                onNavigateToHome = {
                    navController.navigate(Screen.Home.route) {
                        popUpTo(Screen.Splash.route) { inclusive = true }
                    }
                },
                onNavigateToLogin = {
                    navController.navigate(Screen.Login.route) {
                        popUpTo(Screen.Splash.route) { inclusive = true }
                    }
                }
            )
        }

        composable(Screen.Login.route) {
            LoginScreen(
                viewModel = authViewModel,
                onLoginSuccess = {
                    cartViewModel.loadCart()
                    wishlistViewModel.load()
                    navController.navigate(Screen.Home.route) {
                        popUpTo(Screen.Login.route) { inclusive = true }
                    }
                },
                onNavigateToRegister = { navController.navigate(Screen.Register.route) },
                onNavigateToForgotPassword = { navController.navigate(Screen.ForgotPassword.route) }
            )
        }

        composable(Screen.ForgotPassword.route) {
            ForgotPasswordScreen(
                viewModel = authViewModel,
                onBack = {
                    authViewModel.clearPasswordResetState()
                    navController.popBackStack()
                }
            )
        }

        composable(Screen.Register.route) {
            RegisterScreen(
                viewModel = authViewModel,
                onRegisterSuccess = {
                    cartViewModel.loadCart()
                    navController.navigate(Screen.Home.route) {
                        popUpTo(Screen.Register.route) { inclusive = true }
                    }
                },
                onNavigateToLogin = { navController.popBackStack() }
            )
        }

        composable(Screen.Home.route) {
            HomeScreen(
                viewModel = homeViewModel,
                cartViewModel = cartViewModel,
                userName = userName,
                onProductClick = { id -> navController.navigate(Screen.ProductDetail.createRoute(id)) },
                onSearchClick = { navController.navigate(Screen.ProductList.createRoute()) },
                onCategoryClick = { category ->
                    val title = if (category == "Semua") "Semua Produk" else category
                    navController.navigate(Screen.ProductList.createRoute(title))
                },
                onSeeAllFeatured = { navController.navigate(Screen.ProductList.createRoute("Produk Unggulan")) },
                onSeeAllNew = { navController.navigate(Screen.ProductList.createRoute("Produk Terbaru")) },
                onSeeAllSale = { navController.navigate(Screen.ProductList.createRoute("Promo & Diskon")) },
                onCartClick = { navController.navigate(Screen.Cart.route) }
            )
        }

        composable(
            route = Screen.ProductList.route,
            arguments = listOf(navArgument("title") { type = NavType.StringType; defaultValue = "Semua Produk" })
        ) { backStackEntry ->
            val title = backStackEntry.arguments?.getString("title") ?: "Semua Produk"
            ProductListScreen(
                viewModel = productViewModel,
                title = title,
                onProductClick = { id -> navController.navigate(Screen.ProductDetail.createRoute(id)) },
                onBack = { navController.popBackStack() }
            )
        }

        composable(
            route = Screen.ProductDetail.route,
            arguments = listOf(navArgument("id") { type = NavType.IntType })
        ) { backStackEntry ->
            val id = backStackEntry.arguments?.getInt("id") ?: return@composable
            ProductDetailScreen(
                productId = id,
                productViewModel = productViewModel,
                cartViewModel = cartViewModel,
                wishlistViewModel = wishlistViewModel,
                isLoggedIn = isLoggedIn,
                onBack = { navController.popBackStack() },
                onCartClick = { navController.navigate(Screen.Cart.route) },
                onLoginRequired = { navController.navigate(Screen.Login.route) },
                onCheckoutNow = { directItem ->
                    orderViewModel.prepareDirectCheckout(directItem)
                    if (!isLoggedIn) {
                        navController.navigate(Screen.Login.route)
                    } else {
                        navController.navigate(Screen.Checkout.route)
                    }
                }
            )
        }

        composable(Screen.Cart.route) {
            CartScreen(
                viewModel = cartViewModel,
                isLoggedIn = isLoggedIn,
                userName = userName,
                onBack = { navController.popBackStack() },
                onCheckout = {
                    orderViewModel.clearDirectCheckout()
                    if (!isLoggedIn) {
                        navController.navigate(Screen.Login.route)
                    } else {
                        navController.navigate(Screen.Checkout.route)
                    }
                },
                onLoginRequired = { navController.navigate(Screen.Login.route) }
            )
        }

        composable(Screen.Checkout.route) {
            CheckoutScreen(
                cartViewModel = cartViewModel,
                orderViewModel = orderViewModel,
                onBack = {
                    orderViewModel.clearDirectCheckout()
                    navController.popBackStack()
                },
                onOrderSuccess = { orderId ->
                    // Ambil paymentState saat ini untuk cek apakah ada redirect_url
                    val state = orderViewModel.paymentState.value
                    if (state is PaymentState.ReadyToPay) {
                        navController.navigate(
                            Screen.PaymentWebView.createRoute(orderId, state.redirectUrl)
                        ) {
                            popUpTo(Screen.Checkout.route) { inclusive = true }
                        }
                    } else {
                        // COD atau state lain: langsung ke detail
                        navController.navigate(Screen.OrderDetail.createRoute(orderId)) {
                            popUpTo(Screen.Checkout.route) { inclusive = true }
                        }
                    }
                },
                onNavigateToHome = {
                    navController.navigate(Screen.Home.route) {
                        popUpTo(Screen.Home.route) { inclusive = true }
                    }
                },
                onLoginRequired = {
                    navController.navigate(Screen.Login.route)
                }
            )
        }

        composable(
            route = Screen.PaymentWebView.route,
            arguments = listOf(
                navArgument("orderId") { type = NavType.IntType },
                navArgument("redirectUrl") { type = NavType.StringType }
            )
        ) { backStackEntry ->
            val orderId = backStackEntry.arguments?.getInt("orderId") ?: return@composable
            val raw = backStackEntry.arguments?.getString("redirectUrl") ?: ""
            val redirectUrl = try {
                String(android.util.Base64.decode(raw, android.util.Base64.URL_SAFE), Charsets.UTF_8)
            } catch (_: Exception) {
                Uri.decode(raw)
            }

            PaymentWebViewScreen(
                redirectUrl = redirectUrl,
                orderId     = orderId,
                onFinished  = { id ->
                    orderViewModel.onPaymentWebViewClosed(id)
                    navController.navigate(Screen.PaymentResult.createRoute(id)) {
                        popUpTo(Screen.PaymentWebView.route) { inclusive = true }
                    }
                },
                onBack = { navController.popBackStack() }
            )
        }

        composable(
            route = Screen.PaymentResult.route,
            arguments = listOf(navArgument("orderId") { type = NavType.IntType })
        ) { backStackEntry ->
            val orderId = backStackEntry.arguments?.getInt("orderId") ?: return@composable
            val paymentState by orderViewModel.paymentState.collectAsState()

            LaunchedEffect(paymentState) {
                if (paymentState is PaymentState.ReadyToPay) {
                    val state = paymentState as PaymentState.ReadyToPay
                    navController.navigate(
                        Screen.PaymentWebView.createRoute(state.orderId, state.redirectUrl)
                    )
                    orderViewModel.resetPaymentState()
                }
            }

            PaymentResultScreen(
                orderId = orderId,
                viewModel = orderViewModel,
                onNavigateToHome = {
                    navController.navigate(Screen.Home.route) {
                        popUpTo(Screen.Home.route) { inclusive = true }
                    }
                },
                onNavigateToOrderDetail = { id ->
                    navController.navigate(Screen.OrderDetail.createRoute(id))
                },
                onPayAgain = { id ->
                    orderViewModel.startPayment(id)
                }
            )
        }

        composable(Screen.OrderHistory.route) {
            OrderHistoryScreen(
                viewModel = orderViewModel,
                onBack = { navController.popBackStack() },
                onOrderClick = { id -> navController.navigate(Screen.OrderDetail.createRoute(id)) }
            )
        }

        composable(
            route = Screen.OrderDetail.route,
            arguments = listOf(navArgument("id") { type = NavType.IntType })
        ) { backStackEntry ->
            val id = backStackEntry.arguments?.getInt("id") ?: return@composable
            val paymentState by orderViewModel.paymentState.collectAsState()

            LaunchedEffect(paymentState) {
                if (paymentState is PaymentState.ReadyToPay) {
                    val state = paymentState as PaymentState.ReadyToPay
                    navController.navigate(
                        Screen.PaymentWebView.createRoute(state.orderId, state.redirectUrl)
                    )
                    orderViewModel.resetPaymentState()
                }
            }

            OrderDetailScreen(
                orderId = id,
                viewModel = orderViewModel,
                onBack = { navController.popBackStack() },
                onPayNow = { orderId -> orderViewModel.startPayment(orderId) }
            )
        }

        composable(Screen.Wishlist.route) {
            WishlistScreen(
                viewModel = wishlistViewModel,
                isLoggedIn = isLoggedIn,
                onBack = { navController.popBackStack() },
                onProductClick = { id -> navController.navigate(Screen.ProductDetail.createRoute(id)) },
                onLoginRequired = { navController.navigate(Screen.Login.route) }
            )
        }

        composable(Screen.Profile.route) {
            ProfileScreen(
                authViewModel = authViewModel,
                isLoggedIn = isLoggedIn,
                onLoginRequired = { navController.navigate(Screen.Login.route) },
                onOrdersClick = { navController.navigate(Screen.OrderHistory.route) },
                onWishlistClick = { navController.navigate(Screen.Wishlist.route) },
                onLogout = {
                    authViewModel.logout()
                    cartViewModel.clearCart()
                    navController.navigate(Screen.Login.route) {
                        popUpTo(0) { inclusive = true }
                    }
                }
            )
        }
    }
}