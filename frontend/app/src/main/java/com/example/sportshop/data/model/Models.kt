package com.example.sportshop.data.model

import com.google.gson.annotations.SerializedName

// ── Auth ──────────────────────────────────────────────────────────────────────

data class LoginRequest(
    val email: String,
    val password: String,
    @SerializedName("turnstile_token") val turnstileToken: String
)

data class GoogleSignInRequest(
    @SerializedName("id_token") val idToken: String,
    @SerializedName("turnstile_token") val turnstileToken: String
)

data class RegisterRequest(
    val name: String,
    val email: String,
    val password: String,
    @SerializedName("password_confirmation") val passwordConfirmation: String,
    @SerializedName("turnstile_token") val turnstileToken: String,
    val phone: String? = null
)

data class PasswordResetRequest(
    val email: String,
    @SerializedName("turnstile_token") val turnstileToken: String
)

data class ConfirmPasswordResetRequest(
    val email: String,
    val code: String,
    val password: String,
    @SerializedName("password_confirmation") val passwordConfirmation: String
)

data class TurnstileConfigResponse(
    @SerializedName("site_key") val siteKey: String,
    val hostname: String?
)

data class RegistrationOtpResponse(
    val message: String,
    val email: String,
    @SerializedName("expires_in") val expiresIn: Int,
    @SerializedName("resend_after") val resendAfter: Int
)

data class VerifyRegistrationOtpRequest(val email: String, val code: String)

data class ResendRegistrationOtpRequest(val email: String)

data class AuthResponse(
    val message: String,
    val user: UserModel,
    val token: String
)

data class UserModel(
    val id: Int,
    val name: String,
    val email: String,
    val phone: String?,
    val role: String,
    val avatar: String?,
    @SerializedName("avatar_url") val avatarUrl: String? = null,
    @SerializedName("orders_count") val ordersCount: Int = 0,
    @SerializedName("wishlist_count") val wishlistCount: Int = 0
)

data class ProfileImageUpload(
    val bytes: ByteArray,
    val mimeType: String
)

// ── Category ──────────────────────────────────────────────────────────────────

data class CategoryModel(
    val id: Int,
    val name: String,
    val slug: String,
    val type: String? = null,
    @SerializedName("image_url") val imageUrl: String? = null,
    @SerializedName("product_count") val productCount: Int = 0
)

data class CategoryListResponse(val data: List<CategoryModel>)

// ── Product ───────────────────────────────────────────────────────────────────

data class ProductImageModel(
    val id: Int,
    @SerializedName("image_url") val imageUrl: String,
    @SerializedName("sort_order") val sortOrder: Int = 0
)

data class ProductModel(
    val id: Int,
    val name: String,
    val slug: String,
    val brand: String,
    val category: CategoryRef?,
    val price: Long,
    @SerializedName("sale_price") val salePrice: Long?,
    @SerializedName("discount_percent") val discountPercent: Int = 0,
    @SerializedName("image_url") val imageUrl: String?,
    val rating: Float = 0f,
    @SerializedName("review_count") val reviewCount: Int = 0,
    @SerializedName("sold_count") val soldCount: Int = 0,
    @SerializedName("is_new") val isNew: Boolean = false,
    @SerializedName("is_featured") val isFeatured: Boolean = false,
    val sizes: List<String> = emptyList(),
    val stock: Int = 0,
    @SerializedName("field_type") val fieldType: String? = null,
    val colors: String? = null,
    // Detail extras
    val description: String? = null,
    val material: String? = null,
    val technology: String? = null,
    val weight: Int? = null,
    @SerializedName("club_team") val clubTeam: String? = null,
    val season: String? = null,
    @SerializedName("jersey_material") val jerseyMaterial: String? = null,
    val reviews: List<ReviewModel>? = null,
    val variants: List<ProductVariantModel>? = null,
    val images: List<ProductImageModel>? = null
) {
    val finalPrice: Long get() = salePrice ?: price
}

data class ProductVariantModel(
    val id: Int,
    @SerializedName("product_id") val productId: Int,
    val size: String?,
    val color: String?,
    val stock: Int,
    @SerializedName("price_override") val priceOverride: Long? = null
)

data class CategoryRef(val id: Int, val name: String)

data class ProductListResponse(
    val data: List<ProductModel>,
    val meta: PaginationMeta
)

data class ProductDetailResponse(val data: ProductModel)

data class PaginationMeta(
    @SerializedName("current_page") val currentPage: Int,
    @SerializedName("last_page") val lastPage: Int,
    @SerializedName("per_page") val perPage: Int,
    val total: Int
)

// ── Review ────────────────────────────────────────────────────────────────────

data class ReviewModel(
    val id: Int,
    @SerializedName("user_name") val userName: String?,
    val rating: Int,
    val comment: String?,
    @SerializedName("created_at") val createdAt: String?
)

data class ReviewRequest(
    @SerializedName("product_id") val productId: Int,
    val rating: Int,
    val comment: String?
)

// ── Cart ──────────────────────────────────────────────────────────────────────

data class CartItemModel(
    val id: Int,
    @SerializedName("product_id") val productId: Int,
    @SerializedName("product_variant_id") val productVariantId: Int? = null,
    val name: String,
    val brand: String = "",
    @SerializedName("image_url") val imageUrl: String?,
    val size: String?,
    val color: String? = null,
    val price: Long,
    val quantity: Int,
    val subtotal: Long,
    val stock: Int = 10,
    @SerializedName("weight_gram") val weightGram: Int = 500
)

data class CartResponse(
    val data: List<CartItemModel>,
    val subtotal: Long,
    val count: Int,
    @SerializedName("total_weight_gram") val totalWeightGram: Int? = null
)

data class AddToCartRequest(
    @SerializedName("product_id") val productId: Int,
    @SerializedName("product_variant_id") val productVariantId: Int? = null,
    val quantity: Int,
    val size: String? = null,
    val color: String? = null
)

data class UpdateCartRequest(val quantity: Int)

// ── Address ───────────────────────────────────────────────────────────────────

data class AddressModel(
    val id: Int,
    val label: String,
    @SerializedName("recipient_name") val recipientName: String,
    val phone: String,
    val address: String,
    val city: String,
    val province: String? = null,
    @SerializedName("postal_code") val postalCode: String,
    @SerializedName("is_default") val isDefault: Boolean = false
)

data class AddressRequest(
    val label: String,
    @SerializedName("recipient_name") val recipientName: String,
    val phone: String,
    val address: String,
    val city: String,
    val province: String? = null,
    @SerializedName("postal_code") val postalCode: String,
    @SerializedName("is_default") val isDefault: Boolean = false
)

// ── Shipping ──────────────────────────────────────────────────────────────────

data class ShippingRateModel(
    val id: Int,
    val courier: String,
    val service: String,
    val name: String,
    @SerializedName("base_cost") val baseCost: Long,
    @SerializedName("cost_per_kg") val costPerKg: Long,
    @SerializedName("etd_days") val etdDays: String,
    @SerializedName("is_active") val isActive: Boolean = true
)

// ── Order ─────────────────────────────────────────────────────────────────────

data class OrderModel(
    val id: Int,
    @SerializedName("order_number") val orderNumber: String,
    val status: String,
    @SerializedName("payment_method") val paymentMethod: String?,
    @SerializedName("payment_status") val paymentStatus: String,
    val subtotal: Long,
    @SerializedName("shipping_cost") val shippingCost: Long,
    val total: Long,
    val courier: String?,
    @SerializedName("tracking_number") val trackingNumber: String?,
    @SerializedName("shipping_name") val shippingName: String?,
    @SerializedName("shipping_phone") val shippingPhone: String?,
    @SerializedName("shipping_address") val shippingAddress: String?,
    @SerializedName("shipping_city") val shippingCity: String?,
    @SerializedName("shipping_province") val shippingProvince: String?,
    @SerializedName("shipping_postal") val shippingPostal: String?,
    val notes: String?,
    @SerializedName("created_at") val createdAt: String?,
    val items: List<OrderItemModel>?
)

data class OrderItemModel(
    val id: Int,
    @SerializedName("product_id") val productId: Int,
    @SerializedName("product_name") val productName: String,
    @SerializedName("image_url") val imageUrl: String?,
    val size: String?,
    val color: String? = null,
    val price: Long,
    val quantity: Int,
    val subtotal: Long
)

data class CreateOrderRequest(
    @SerializedName("shipping_name") val shippingName: String,
    val address: String,
    val city: String,
    val province: String? = null,
    @SerializedName("postal_code") val postalCode: String? = null,
    val phone: String,
    @SerializedName("payment_method") val paymentMethod: String,
    val courier: String?,
    @SerializedName("shipping_cost") val shippingCost: Int? = null,
    val notes: String? = null,
    @SerializedName("direct_item") val directItem: DirectItemRequest? = null
)

data class DirectItemRequest(
    @SerializedName("product_id") val productId: Int,
    val quantity: Int,
    val size: String? = null,
    val color: String? = null
)

data class OrderListResponse(
    val data: List<OrderModel>,
    val meta: PaginationMeta
)

data class OrderDetailResponse(val data: OrderModel)

// ── Wishlist ──────────────────────────────────────────────────────────────────

data class WishlistItemModel(
    val id: Int,
    @SerializedName("product_id") val productId: Int,
    val name: String?,
    val brand: String?,
    val price: Long,
    @SerializedName("sale_price") val salePrice: Long?,
    @SerializedName("image_url") val imageUrl: String?,
    val rating: Float,
    val category: String?,
    val sizes: List<String>
)

data class WishlistResponse(val data: List<WishlistItemModel>, val count: Int)

data class WishlistToggleResponse(
    val message: String,
    @SerializedName("in_wishlist") val inWishlist: Boolean,
    val data: WishlistItemModel?
)

// ── Generic ───────────────────────────────────────────────────────────────────

data class MessageResponse(val message: String)

data class ApiError(val message: String, val errors: Map<String, List<String>>?)

// ── Payment (Midtrans) ────────────────────────────────────────────────────────

data class PaymentResponse(
    @SerializedName("order_id") val orderId: Int,
    @SerializedName("order_number") val orderNumber: String,
    @SerializedName("snap_token") val snapToken: String,
    @SerializedName("redirect_url") val redirectUrl: String,
    @SerializedName("client_key") val clientKey: String,
    @SerializedName("expires_at") val expiresAt: String?
)

data class CheckPaymentStatusResponse(
    @SerializedName("success") val success: Boolean,
    @SerializedName("order") val order: OrderModel?,
    @SerializedName("payment_status") val paymentStatus: String?,
    @SerializedName("midtrans_status") val midtransStatus: String?,
    @SerializedName("message") val message: String?
)
