package com.example.sportshop.ui.theme

import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Shapes
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.unit.dp

// ============================================================================
// SPORTSHOP DESIGN SYSTEM — SPACING SYSTEM
// ============================================================================

object SportSpacing {
    val xxSmall = 2.dp
    val xSmall = 4.dp
    val small = 8.dp
    val medium = 12.dp
    val large = 16.dp
    val xLarge = 24.dp
    val xxLarge = 32.dp
    val xxxLarge = 40.dp
}

// ============================================================================
// MATERIAL 3 COLOR SCHEME
// ============================================================================

private val SportColorScheme = lightColorScheme(
    primary = SportGreen,
    onPrimary = Color.White,
    primaryContainer = SportGreenLight,
    onPrimaryContainer = SportGreenDark,
    secondary = SportOrange,
    onSecondary = Color.White,
    secondaryContainer = SportOrangeLight,
    onSecondaryContainer = SportOrangeDark,
    background = SportSurface,
    onBackground = SportInk,
    surface = SportCard,
    onSurface = SportInk,
    surfaceVariant = SportSurfaceSubtle,
    onSurfaceVariant = SportMuted,
    outline = SportLine,
    outlineVariant = SportLineLight,
    error = SportError,
    onError = Color.White,
    errorContainer = SportErrorLight,
    onErrorContainer = SportError
)

// ============================================================================
// COMPONENT SHAPES
// ============================================================================

private val SportShapes = Shapes(
    extraSmall = RoundedCornerShape(6.dp),
    small = RoundedCornerShape(10.dp),
    medium = RoundedCornerShape(14.dp),
    large = RoundedCornerShape(18.dp),
    extraLarge = RoundedCornerShape(26.dp)
)

@Composable
fun SportShopTheme(content: @Composable () -> Unit) {
    MaterialTheme(
        colorScheme = SportColorScheme,
        typography = Typography,
        shapes = SportShapes,
        content = content
    )
}
