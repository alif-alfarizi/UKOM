package com.example.sportshop.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.example.sportshop.data.local.TokenManager
import com.example.sportshop.data.model.AuthResponse
import com.example.sportshop.data.model.ProfileImageUpload
import com.example.sportshop.data.model.RegistrationOtpResponse
import com.example.sportshop.data.model.UserModel
import com.example.sportshop.data.repository.AuthRepository
import com.example.sportshop.data.repository.Result
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch

sealed class AuthState {
    object Idle : AuthState()
    object Loading : AuthState()
    data class Success(val data: AuthResponse) : AuthState()
    data class RegistrationOtpSent(val data: RegistrationOtpResponse) : AuthState()
    data class Error(val message: String) : AuthState()
}

sealed class PasswordResetState {
    object Idle : PasswordResetState()
    object Loading : PasswordResetState()
    data class CodeSent(val message: String) : PasswordResetState()
    data class Success(val message: String) : PasswordResetState()
    data class Error(val message: String) : PasswordResetState()
}

sealed class ProfileActionState {
    object Idle : ProfileActionState()
    object Loading : ProfileActionState()
    data class Success(val message: String) : ProfileActionState()
    data class Error(val message: String) : ProfileActionState()
}

data class TurnstileConfigState(
    val siteKey: String? = null,
    val hostname: String? = null,
    val isLoading: Boolean = false,
    val error: String? = null
)

class AuthViewModel(
    private val repository: AuthRepository,
    private val tokenManager: TokenManager
) : ViewModel() {

    private val _authState = MutableStateFlow<AuthState>(AuthState.Idle)
    val authState: StateFlow<AuthState> = _authState.asStateFlow()

    private val _passwordResetState = MutableStateFlow<PasswordResetState>(PasswordResetState.Idle)
    val passwordResetState: StateFlow<PasswordResetState> = _passwordResetState.asStateFlow()

    private val _turnstileConfig = MutableStateFlow(TurnstileConfigState())
    val turnstileConfig: StateFlow<TurnstileConfigState> = _turnstileConfig.asStateFlow()

    val tokenFlow = tokenManager.tokenFlow.stateIn(viewModelScope, SharingStarted.Eagerly, null)
    val userNameFlow = tokenManager.userNameFlow.stateIn(viewModelScope, SharingStarted.Eagerly, null)
    val userEmailFlow = tokenManager.userEmailFlow.stateIn(viewModelScope, SharingStarted.Eagerly, null)

    private val _profile = MutableStateFlow<UserModel?>(null)
    val profile: StateFlow<UserModel?> = _profile.asStateFlow()

    private val _profileActionState = MutableStateFlow<ProfileActionState>(ProfileActionState.Idle)
    val profileActionState: StateFlow<ProfileActionState> = _profileActionState.asStateFlow()

    fun loadTurnstileConfig() {
        if (_turnstileConfig.value.isLoading || _turnstileConfig.value.siteKey != null) return

        viewModelScope.launch {
            _turnstileConfig.value = TurnstileConfigState(isLoading = true)
            _turnstileConfig.value = when (val result = repository.getTurnstileConfig()) {
                is Result.Success -> TurnstileConfigState(
                    siteKey = result.data.siteKey,
                    hostname = result.data.hostname
                )
                is Result.Error -> TurnstileConfigState(error = result.message)
            }
        }
    }

    fun login(email: String, password: String, turnstileToken: String) {
        viewModelScope.launch {
            _authState.value = AuthState.Loading
            _authState.value = when (val r = repository.login(email, password, turnstileToken)) {
                is Result.Success -> AuthState.Success(r.data)
                is Result.Error -> AuthState.Error(r.message)
            }
        }
    }

    fun loginWithGoogle(idToken: String, turnstileToken: String) {
        viewModelScope.launch {
            _authState.value = AuthState.Loading
            _authState.value = when (val result = repository.loginWithGoogle(idToken, turnstileToken)) {
                is Result.Success -> AuthState.Success(result.data)
                is Result.Error -> AuthState.Error(result.message)
            }
        }
    }

    fun register(
        name: String,
        email: String,
        password: String,
        passwordConfirmation: String,
        phone: String?,
        turnstileToken: String
    ) {
        viewModelScope.launch {
            _authState.value = AuthState.Loading
            _authState.value = when (val r = repository.register(name, email, password, passwordConfirmation, phone, turnstileToken)) {
                is Result.Success -> AuthState.RegistrationOtpSent(r.data)
                is Result.Error -> AuthState.Error(r.message)
            }
        }
    }

    fun requestPasswordReset(email: String, turnstileToken: String) {
        viewModelScope.launch {
            _passwordResetState.value = PasswordResetState.Loading
            _passwordResetState.value = when (val result = repository.requestPasswordReset(email, turnstileToken)) {
                is Result.Success -> PasswordResetState.CodeSent(result.data)
                is Result.Error -> PasswordResetState.Error(result.message)
            }
        }
    }

    fun resetPassword(email: String, code: String, password: String, passwordConfirmation: String) {
        viewModelScope.launch {
            _passwordResetState.value = PasswordResetState.Loading
            _passwordResetState.value = when (
                val result = repository.resetPassword(email, code, password, passwordConfirmation)
            ) {
                is Result.Success -> PasswordResetState.Success(result.data)
                is Result.Error -> PasswordResetState.Error(result.message)
            }
        }
    }

    fun clearPasswordResetState() {
        _passwordResetState.value = PasswordResetState.Idle
    }

    fun verifyRegistrationOtp(email: String, code: String) {
        viewModelScope.launch {
            _authState.value = AuthState.Loading
            _authState.value = when (val r = repository.verifyRegistrationOtp(email, code)) {
                is Result.Success -> AuthState.Success(r.data)
                is Result.Error -> AuthState.Error(r.message)
            }
        }
    }

    fun resendRegistrationOtp(email: String) {
        viewModelScope.launch {
            _authState.value = AuthState.Loading
            _authState.value = when (val r = repository.resendRegistrationOtp(email)) {
                is Result.Success -> AuthState.RegistrationOtpSent(r.data)
                is Result.Error -> AuthState.Error(r.message)
            }
        }
    }

    fun logout() {
        viewModelScope.launch { repository.logout() }
    }

    fun loadProfile() {
        viewModelScope.launch {
            if (tokenFlow.value != null) {
                when (val r = repository.getProfile()) {
                    is Result.Success -> _profile.value = r.data
                    else -> Unit
                }
            }
        }
    }

    fun updateProfile(name: String, phone: String, avatar: ProfileImageUpload? = null) {
        viewModelScope.launch {
            _profileActionState.value = ProfileActionState.Loading
            _profileActionState.value = when (val result = repository.updateProfile(name, phone, avatar)) {
                is Result.Success -> {
                    _profile.value = result.data
                    ProfileActionState.Success("Profil berhasil diperbarui.")
                }
                is Result.Error -> ProfileActionState.Error(result.message)
            }
        }
    }

    fun changePassword(currentPassword: String, newPassword: String) {
        viewModelScope.launch {
            _profileActionState.value = ProfileActionState.Loading
            _profileActionState.value = when (val result = repository.changePassword(currentPassword, newPassword)) {
                is Result.Success -> ProfileActionState.Success(result.data)
                is Result.Error -> ProfileActionState.Error(result.message)
            }
        }
    }

    fun resetProfileActionState() {
        _profileActionState.value = ProfileActionState.Idle
    }

    fun resetState() { _authState.value = AuthState.Idle }
}
