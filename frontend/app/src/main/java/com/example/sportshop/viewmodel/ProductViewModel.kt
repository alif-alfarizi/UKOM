package com.example.sportshop.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.example.sportshop.data.model.ProductModel
import com.example.sportshop.data.repository.ProductRepository
import com.example.sportshop.data.repository.Result
import kotlinx.coroutines.Job
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

class ProductViewModel(private val repository: ProductRepository = ProductRepository()) : ViewModel() {

    private val _products = MutableStateFlow<List<ProductModel>>(emptyList())
    val products: StateFlow<List<ProductModel>> = _products.asStateFlow()

    private val _detail = MutableStateFlow<ProductModel?>(null)
    val detail: StateFlow<ProductModel?> = _detail.asStateFlow()

    private val _isLoading = MutableStateFlow(false)
    val isLoading: StateFlow<Boolean> = _isLoading.asStateFlow()

    private val _error = MutableStateFlow<String?>(null)
    val error: StateFlow<String?> = _error.asStateFlow()

    private val _currentPage = MutableStateFlow(1)
    private val _lastPage = MutableStateFlow(1)
    val canLoadMore: Boolean get() = _currentPage.value < _lastPage.value

    var currentQuery = ""
    var currentCategoryId: Int? = null
    var currentCategorySlug: String? = null
    var currentSort: String? = null

    private var searchJob: Job? = null
    private var productLoadRequestId = 0

    fun loadProducts(
        page: Int = 1,
        categoryId: Int? = currentCategoryId,
        categorySlug: String? = currentCategorySlug,
        sort: String? = currentSort,
        query: String? = if (currentQuery.isBlank()) null else currentQuery,
        preserveExistingProducts: Boolean = false
    ) {
        currentCategoryId = categoryId
        currentCategorySlug = categorySlug
        currentSort = sort
        val requestId = ++productLoadRequestId
        viewModelScope.launch {
            _isLoading.value = true
            _error.value = null
            if (page == 1 && !preserveExistingProducts) _products.value = emptyList()
            when (val r = repository.getProducts(
                page = page,
                perPage = 100,
                categoryId = categoryId,
                categorySlug = categorySlug,
                sort = sort,
                query = query
            )) {
                is Result.Success -> {
                    if (requestId != productLoadRequestId) return@launch
                    if (page == 1) _products.value = r.data.data
                    else _products.value = _products.value + r.data.data
                    _currentPage.value = r.data.meta.currentPage
                    _lastPage.value = r.data.meta.lastPage
                }
                is Result.Error -> {
                    if (requestId != productLoadRequestId) return@launch
                    if (page == 1 && !preserveExistingProducts) _products.value = emptyList()
                    _error.value = r.message
                }
            }
            _isLoading.value = false
        }
    }

    fun loadMore() {
        if (canLoadMore && !_isLoading.value) loadProducts(_currentPage.value + 1)
    }

    fun search(query: String) {
        currentQuery = query
        searchJob?.cancel()
        searchJob = viewModelScope.launch {
            delay(400)
            loadProducts(page = 1, query = if (query.isBlank()) null else query)
        }
    }

    fun loadDetail(id: Int) {
        viewModelScope.launch {
            _isLoading.value = true
            _detail.value = null
            _error.value = null
            when (val r = repository.getProduct(id)) {
                is Result.Success -> _detail.value = r.data
                is Result.Error -> _error.value = r.message
            }
            _isLoading.value = false
        }
    }

    fun clearDetail() { _detail.value = null }
}
