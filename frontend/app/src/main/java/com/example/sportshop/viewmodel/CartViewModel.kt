package com.example.sportshop.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.example.sportshop.data.model.CartItemModel
import com.example.sportshop.data.repository.CartRepository
import com.example.sportshop.data.repository.Result
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

class CartViewModel(private val repository: CartRepository = CartRepository()) : ViewModel() {

    private val _items = MutableStateFlow<List<CartItemModel>>(emptyList())
    val items: StateFlow<List<CartItemModel>> = _items.asStateFlow()

    private val _subtotal = MutableStateFlow(0L)
    val subtotal: StateFlow<Long> = _subtotal.asStateFlow()

    private val _count = MutableStateFlow(0)
    val count: StateFlow<Int> = _count.asStateFlow()

    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _error = MutableStateFlow<String?>(null)
    val error: StateFlow<String?> = _error.asStateFlow()

    private val _message = MutableStateFlow<String?>(null)
    val message: StateFlow<String?> = _message.asStateFlow()

    fun loadCart() {
        viewModelScope.launch {
            _isLoading.value = true
            when (val r = repository.getCart()) {
                is Result.Success -> {
                    _items.value = r.data.data
                    _subtotal.value = r.data.subtotal
                    _count.value = r.data.count
                }
                is Result.Error -> _error.value = r.message
            }
            _isLoading.value = false
        }
    }

    fun addToCart(productId: Int, quantity: Int, size: String?) {
        viewModelScope.launch {
            _isLoading.value = true
            when (val r = repository.addToCart(productId, quantity, size)) {
                is Result.Success -> {
                    _items.value = r.data.data
                    _subtotal.value = r.data.subtotal
                    _count.value = r.data.count
                    _message.value = "Added to cart!"
                }
                is Result.Error -> _error.value = r.message
            }
            _isLoading.value = false
        }
    }

    fun updateItem(cartItemId: Int, quantity: Int) {
        viewModelScope.launch {
            when (val r = repository.updateItem(cartItemId, quantity)) {
                is Result.Success -> {
                    _items.value = r.data.data
                    _subtotal.value = r.data.subtotal
                    _count.value = r.data.count
                }
                is Result.Error -> _error.value = r.message
            }
        }
    }

    fun removeItem(cartItemId: Int) {
        viewModelScope.launch {
            when (val r = repository.removeItem(cartItemId)) {
                is Result.Success -> {
                    _items.value = r.data.data
                    _subtotal.value = r.data.subtotal
                    _count.value = r.data.count
                }
                is Result.Error -> _error.value = r.message
            }
        }
    }

    fun clearCart() {
        viewModelScope.launch {
            repository.clearCart()
            _items.value = emptyList()
            _subtotal.value = 0L
            _count.value = 0
        }
    }

    fun clearMessage() { _message.value = null }
    fun clearError() { _error.value = null }
}
