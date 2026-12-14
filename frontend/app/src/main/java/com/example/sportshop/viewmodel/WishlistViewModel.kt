package com.example.sportshop.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.example.sportshop.data.model.WishlistItemModel
import com.example.sportshop.data.repository.Result
import com.example.sportshop.data.repository.WishlistRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

class WishlistViewModel(private val repository: WishlistRepository = WishlistRepository()) : ViewModel() {

    private val _items = MutableStateFlow<List<WishlistItemModel>>(emptyList())
    val items: StateFlow<List<WishlistItemModel>> = _items.asStateFlow()

    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _message = MutableStateFlow<String?>(null)
    val message: StateFlow<String?> = _message.asStateFlow()

    fun load() {
        viewModelScope.launch {
            _isLoading.value = true
            when (val r = repository.getWishlist()) {
                is Result.Success -> _items.value = r.data.data
                else -> Unit
            }
            _isLoading.value = false
        }
    }

    fun toggle(productId: Int) {
        viewModelScope.launch {
            when (val r = repository.toggle(productId)) {
                is Result.Success -> {
                    _message.value = r.data.message
                    load()
                }
                else -> Unit
            }
        }
    }

    fun remove(productId: Int) {
        viewModelScope.launch {
            repository.remove(productId)
            _items.value = _items.value.filter { it.productId != productId }
        }
    }

    fun clearMessage() { _message.value = null }
}
