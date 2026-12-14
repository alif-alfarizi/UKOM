package com.example.sportshop.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.example.sportshop.data.model.CartItemModel
import com.example.sportshop.data.model.CreateOrderRequest
import com.example.sportshop.data.model.OrderModel
import com.example.sportshop.data.model.PaymentResponse
import com.example.sportshop.data.repository.OrderRepository
import com.example.sportshop.data.repository.Result
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

sealed class PaymentState {
    object Idle : PaymentState()
    object CreatingOrder : PaymentState()
    object LoadingPayment : PaymentState()
    data class ReadyToPay(val redirectUrl: String, val orderId: Int) : PaymentState()
    object CheckingStatus : PaymentState()
    data class Paid(val order: OrderModel) : PaymentState()
    data class Pending(val order: OrderModel) : PaymentState()
    data class Failed(val message: String) : PaymentState()
}

class OrderViewModel(private val repository: OrderRepository = OrderRepository()) : ViewModel() {

    private val _orders = MutableStateFlow<List<OrderModel>>(emptyList())
    val orders: StateFlow<List<OrderModel>> = _orders.asStateFlow()

    private val _currentOrder = MutableStateFlow<OrderModel?>(null)
    val currentOrder: StateFlow<OrderModel?> = _currentOrder.asStateFlow()

    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _error = MutableStateFlow<String?>(null)
    val error: StateFlow<String?> = _error.asStateFlow()

    private val _orderCreated = MutableStateFlow<OrderModel?>(null)
    val orderCreated: StateFlow<OrderModel?> = _orderCreated.asStateFlow()

    private val _paymentState = MutableStateFlow<PaymentState>(PaymentState.Idle)
    val paymentState: StateFlow<PaymentState> = _paymentState.asStateFlow()

    // Penampung item untuk "Beli Langsung" tanpa keranjang
    private val _directCheckoutItem = MutableStateFlow<CartItemModel?>(null)
    val directCheckoutItem: StateFlow<CartItemModel?> = _directCheckoutItem.asStateFlow()

    fun prepareDirectCheckout(item: CartItemModel) {
        _directCheckoutItem.value = item
    }

    fun clearDirectCheckout() {
        _directCheckoutItem.value = null
    }

    fun loadHistory() {
        viewModelScope.launch {
            _isLoading.value = true
            when (val r = repository.getHistory()) {
                is Result.Success -> _orders.value = r.data.data
                is Result.Error   -> _error.value = r.message
            }
            _isLoading.value = false
        }
    }

    fun loadOrder(id: Int) {
        viewModelScope.launch {
            _isLoading.value = true
            when (val r = repository.getOrder(id)) {
                is Result.Success -> _currentOrder.value = r.data
                is Result.Error   -> _error.value = r.message
            }
            _isLoading.value = false
        }
    }

    /**
     * Buat pesanan ke backend dan langsung minta Snap token jika bukan COD.
     * Alur: createOrder → (jika online) requestPayment → emit ReadyToPay
     */
    fun checkout(request: CreateOrderRequest) {
        viewModelScope.launch {
            _paymentState.value = PaymentState.CreatingOrder
            _isLoading.value = true

            when (val orderResult = repository.createOrder(request)) {
                is Result.Error -> {
                    _paymentState.value = PaymentState.Failed(orderResult.message)
                    _error.value = orderResult.message
                    _isLoading.value = false
                    return@launch
                }
                is Result.Success -> {
                    val order = orderResult.data
                    _orderCreated.value = order

                    if (request.paymentMethod == "cod") {
                        // COD: langsung selesai, tidak perlu Snap
                        _paymentState.value = PaymentState.Idle
                        _isLoading.value = false
                        return@launch
                    }

                    // Minta Snap token untuk pembayaran online
                    startPayment(order.id)
                }
            }
        }
    }

    fun startPayment(orderId: Int) {
        viewModelScope.launch {
            _paymentState.value = PaymentState.LoadingPayment
            _isLoading.value = true

            when (val r = repository.requestPayment(orderId)) {
                is Result.Success -> {
                    _paymentState.value = PaymentState.ReadyToPay(r.data.redirectUrl, orderId)
                }
                is Result.Error -> {
                    _paymentState.value = PaymentState.Failed(r.message)
                    _error.value = r.message
                }
            }
            _isLoading.value = false
        }
    }

    /**
     * Dipanggil saat WebView ditutup. Sinkronkan dan polling status pembayaran
     * langsung ke backend & Midtrans API.
     */
    fun onPaymentWebViewClosed(orderId: Int) {
        viewModelScope.launch {
            _paymentState.value = PaymentState.CheckingStatus

            // Cek langsung pertama kali tanpa menunggu lama
            when (val firstCheck = repository.checkPaymentStatus(orderId)) {
                is Result.Success -> {
                    val order = firstCheck.data
                    _currentOrder.value = order
                    _orders.value = _orders.value.map { if (it.id == order.id) order else it }
                    if (order.paymentStatus == "LUNAS") {
                        _paymentState.value = PaymentState.Paid(order)
                        return@launch
                    }
                }
                is Result.Error -> Unit
            }

            // Polling hingga 6 kali (tiap 2.5 detik) untuk menunggu webhook/status settlement
            repeat(6) { attempt ->
                delay(2_500)
                when (val r = repository.checkPaymentStatus(orderId)) {
                    is Result.Success -> {
                        val order = r.data
                        _currentOrder.value = order
                        _orders.value = _orders.value.map { if (it.id == order.id) order else it }
                        when {
                            order.paymentStatus == "LUNAS" -> {
                                _paymentState.value = PaymentState.Paid(order)
                                return@launch
                            }
                            order.paymentStatus in listOf("GAGAL", "DIBATALKAN", "KEDALUWARSA") -> {
                                _paymentState.value = PaymentState.Failed(
                                    "Pembayaran ${order.paymentStatus.lowercase()}."
                                )
                                return@launch
                            }
                            else -> {
                                if (attempt == 5) {
                                    _paymentState.value = PaymentState.Pending(order)
                                }
                            }
                        }
                    }
                    is Result.Error -> {
                        if (attempt == 5) {
                            _paymentState.value = PaymentState.Failed(r.message)
                        }
                    }
                }
            }
        }
    }

    /**
     * Cek status pembayaran ke backend & Midtrans secara manual (tombol "Periksa Status").
     */
    fun checkPaymentStatus(orderId: Int) {
        viewModelScope.launch {
            _isLoading.value = true
            when (val r = repository.checkPaymentStatus(orderId)) {
                is Result.Success -> {
                    val order = r.data
                    _currentOrder.value = order
                    _orders.value = _orders.value.map { if (it.id == order.id) order else it }
                    when {
                        order.paymentStatus == "LUNAS" -> _paymentState.value = PaymentState.Paid(order)
                        order.paymentStatus in listOf("GAGAL", "DIBATALKAN", "KEDALUWARSA") -> {
                            _paymentState.value = PaymentState.Failed("Pembayaran ${order.paymentStatus.lowercase()}.")
                        }
                        else -> _paymentState.value = PaymentState.Pending(order)
                    }
                }
                is Result.Error -> {
                    _error.value = r.message
                }
            }
            _isLoading.value = false
        }
    }

    fun cancelOrder(id: Int) {
        viewModelScope.launch {
            when (repository.cancelOrder(id)) {
                is Result.Success -> loadHistory()
                is Result.Error   -> Unit
            }
        }
    }

    fun resetPaymentState() {
        _paymentState.value = PaymentState.Idle
    }

    fun clearOrderCreated() { _orderCreated.value = null }
    fun clearError() { _error.value = null }
}
