package com.example.sportshop.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.example.sportshop.data.model.CategoryModel
import com.example.sportshop.data.model.ProductModel
import com.example.sportshop.data.repository.ProductRepository
import com.example.sportshop.data.repository.Result
import kotlinx.coroutines.coroutineScope
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

class HomeViewModel(private val repository: ProductRepository = ProductRepository()) : ViewModel() {

    private val _featured = MutableStateFlow<List<ProductModel>>(emptyList())
    val featured: StateFlow<List<ProductModel>> = _featured.asStateFlow()

    private val _newArrivals = MutableStateFlow<List<ProductModel>>(emptyList())
    val newArrivals: StateFlow<List<ProductModel>> = _newArrivals.asStateFlow()

    private val _onSale = MutableStateFlow<List<ProductModel>>(emptyList())
    val onSale: StateFlow<List<ProductModel>> = _onSale.asStateFlow()

    private val _categories = MutableStateFlow<List<CategoryModel>>(emptyList())
    val categories: StateFlow<List<CategoryModel>> = _categories.asStateFlow()

    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _error = MutableStateFlow<String?>(null)
    val error: StateFlow<String?> = _error.asStateFlow()

    fun loadAll() {
        viewModelScope.launch {
            _isLoading.value = true
            _error.value = null
            try {
                coroutineScope {
                    launch {
                        when (val r = repository.getFeatured()) {
                            is Result.Success -> _featured.value = r.data.data
                            is Result.Error -> {
                                _featured.value = emptyList()
                                _error.value = r.message
                            }
                        }
                    }
                    launch {
                        when (val r = repository.getNewArrivals()) {
                            is Result.Success -> _newArrivals.value = r.data.data
                            is Result.Error -> _newArrivals.value = emptyList()
                        }
                    }
                    launch {
                        when (val r = repository.getOnSale()) {
                            is Result.Success -> _onSale.value = r.data.data
                            is Result.Error -> _onSale.value = emptyList()
                        }
                    }
                    launch {
                        when (val r = repository.getCategories()) {
                            is Result.Success -> _categories.value = r.data
                            is Result.Error -> _categories.value = emptyList()
                        }
                    }
                }
            } catch (e: Exception) {
                _error.value = e.message
            } finally {
                _isLoading.value = false
            }
        }
    }
}
