package com.example.sportshop.data.api

import com.example.sportshop.data.model.*
import okhttp3.MultipartBody
import okhttp3.RequestBody
import retrofit2.Response
import retrofit2.http.*

interface ApiService {

    // ── Auth ──────────────────────────────────────────────────────────────────

    @GET("captcha/config")
    suspend fun getTurnstileConfig(): Response<TurnstileConfigResponse>

    @POST("register")
    suspend fun register(@Body request: RegisterRequest): Response<RegistrationOtpResponse>

    @POST("register/verify")
    suspend fun verifyRegistrationOtp(@Body request: VerifyRegistrationOtpRequest): Response<AuthResponse>

    @POST("register/resend-otp")
    suspend fun resendRegistrationOtp(@Body request: ResendRegistrationOtpRequest): Response<RegistrationOtpResponse>

    @POST("password/forgot")
    suspend fun requestPasswordReset(@Body request: PasswordResetRequest): Response<MessageResponse>

    @POST("password/reset")
    suspend fun confirmPasswordReset(@Body request: ConfirmPasswordResetRequest): Response<MessageResponse>

    @POST("login")
    suspend fun login(@Body request: LoginRequest): Response<AuthResponse>

    @POST("login/google")
    suspend fun googleLogin(@Body request: GoogleSignInRequest): Response<AuthResponse>

    @POST("logout")
    suspend fun logout(): Response<MessageResponse>

    @GET("me")
    suspend fun me(): Response<UserModel>

    @GET("profile")
    suspend fun getProfile(): Response<UserModel>

    @PUT("profile")
    suspend fun updateProfile(@Body body: Map<String, String>): Response<UserModel>

    @Multipart
    @POST("profile")
    suspend fun updateProfileWithAvatar(
        @Part("_method") method: RequestBody,
        @Part("name") name: RequestBody,
        @Part("phone") phone: RequestBody,
        @Part avatarFile: MultipartBody.Part
    ): Response<UserModel>

    @PUT("profile/password")
    suspend fun changePassword(@Body body: Map<String, String>): Response<MessageResponse>

    // ── Products ──────────────────────────────────────────────────────────────

    @GET("products")
    suspend fun getProducts(
        @Query("page") page: Int = 1,
        @Query("per_page") perPage: Int = 12,
        @Query("category_id") categoryId: Int? = null,
        @Query("category_slug") categorySlug: String? = null,
        @Query("brand") brand: String? = null,
        @Query("min_price") minPrice: Long? = null,
        @Query("max_price") maxPrice: Long? = null,
        @Query("sort") sort: String? = null,
        @Query("q") query: String? = null,
        @Query("field_type") fieldType: String? = null
    ): Response<ProductListResponse>

    @GET("products/{id}")
    suspend fun getProduct(@Path("id") id: Int): Response<ProductDetailResponse>

    @GET("products/category/{id}")
    suspend fun getProductsByCategory(
        @Path("id") categoryId: Int,
        @Query("page") page: Int = 1
    ): Response<ProductListResponse>

    @GET("products/featured")
    suspend fun getFeaturedProducts(): Response<ProductListResponse>

    @GET("products/new-arrivals")
    suspend fun getNewArrivals(): Response<ProductListResponse>

    @GET("products/on-sale")
    suspend fun getOnSaleProducts(): Response<ProductListResponse>

    @GET("products/search/{query}")
    suspend fun searchProducts(
        @Path("query") query: String,
        @Query("page") page: Int = 1
    ): Response<ProductListResponse>

    // ── Categories ────────────────────────────────────────────────────────────

    @GET("categories")
    suspend fun getCategories(): Response<CategoryListResponse>

    @GET("categories/{id}")
    suspend fun getCategory(@Path("id") id: Int): Response<CategoryModel>

    // ── Addresses ─────────────────────────────────────────────────────────────

    @GET("addresses")
    suspend fun getAddresses(): Response<List<AddressModel>>

    @POST("addresses")
    suspend fun createAddress(@Body request: AddressRequest): Response<AddressModel>

    @PUT("addresses/{id}")
    suspend fun updateAddress(@Path("id") id: Int, @Body request: AddressRequest): Response<AddressModel>

    @DELETE("addresses/{id}")
    suspend fun deleteAddress(@Path("id") id: Int): Response<MessageResponse>

    @PUT("addresses/{id}/default")
    suspend fun setDefaultAddress(@Path("id") id: Int): Response<MessageResponse>

    // ── Shipping ──────────────────────────────────────────────────────────────

    @GET("shipping/rates")
    suspend fun getShippingRates(): Response<List<ShippingRateModel>>

    // ── Cart ──────────────────────────────────────────────────────────────────

    @GET("cart")
    suspend fun getCart(): Response<CartResponse>

    @POST("cart")
    suspend fun addToCart(@Body request: AddToCartRequest): Response<CartResponse>

    @PUT("cart/{id}")
    suspend fun updateCartItem(
        @Path("id") cartItemId: Int,
        @Body request: UpdateCartRequest
    ): Response<CartResponse>

    @DELETE("cart/{id}")
    suspend fun removeCartItem(@Path("id") cartItemId: Int): Response<CartResponse>

    @DELETE("cart")
    suspend fun clearCart(): Response<MessageResponse>

    // ── Orders ────────────────────────────────────────────────────────────────

    @POST("orders")
    suspend fun createOrder(@Body request: CreateOrderRequest): Response<OrderDetailResponse>

    @GET("orders")
    suspend fun getOrderHistory(
        @Query("page") page: Int = 1,
        @Query("status") status: String? = null
    ): Response<OrderListResponse>

    @GET("orders/{id}")
    suspend fun getOrder(@Path("id") id: Int): Response<OrderDetailResponse>

    @PUT("orders/{id}/cancel")
    suspend fun cancelOrder(@Path("id") id: Int): Response<MessageResponse>

    // ── Payment (Midtrans Snap) ────────────────────────────────────────────────

    @POST("orders/{orderId}/payment")
    suspend fun createPayment(@Path("orderId") orderId: Int): Response<PaymentResponse>

    @GET("orders/{orderId}/payment/status")
    suspend fun checkPaymentStatus(@Path("orderId") orderId: Int): Response<CheckPaymentStatusResponse>

    // ── Reviews ───────────────────────────────────────────────────────────────

    @POST("review")
    suspend fun submitReview(@Body request: ReviewRequest): Response<ReviewModel>

    @GET("review/product/{productId}")
    suspend fun getProductReviews(
        @Path("productId") productId: Int,
        @Query("page") page: Int = 1
    ): Response<ProductListResponse>

    // ── Wishlist ──────────────────────────────────────────────────────────────

    @GET("wishlist")
    suspend fun getWishlist(): Response<WishlistResponse>

    @POST("wishlist/toggle")
    suspend fun toggleWishlist(@Body body: Map<String, Int>): Response<WishlistToggleResponse>

    @DELETE("wishlist/{productId}")
    suspend fun removeFromWishlist(@Path("productId") productId: Int): Response<MessageResponse>
}
