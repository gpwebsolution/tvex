package com.tvex.tv.ui

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Typography
import androidx.compose.material3.darkColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.TextStyle
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.sp

val TvexBg = Color(0xFF080B14)
val TvexSurface = Color(0xFF111827)
val TvexCard = Color(0xFF151D2E)
val TvexBorder = Color(0xFF243047)
val TvexBlue = Color(0xFF2563EB)
val TvexAccent = Color(0xFF38BDF8)
val TvexPurple = Color(0xFF7C3AED)
val TvexText = Color(0xFFFFFFFF)
val TvexMuted = Color(0xFF9CA3AF)
val TvexError = Color(0xFFF87171)
val TvexSuccess = Color(0xFF34D399)

private val TvexColors = darkColorScheme(
    primary = TvexBlue,
    onPrimary = Color.White,
    primaryContainer = Color(0xFF1E3A8A),
    onPrimaryContainer = Color.White,
    secondary = TvexAccent,
    onSecondary = Color(0xFF04121E),
    secondaryContainer = Color(0xFF0C4A6E),
    onSecondaryContainer = Color.White,
    tertiary = TvexPurple,
    onTertiary = Color.White,
    background = TvexBg,
    onBackground = TvexText,
    surface = TvexSurface,
    onSurface = TvexText,
    surfaceVariant = TvexCard,
    onSurfaceVariant = TvexMuted,
    outline = TvexBorder,
    error = TvexError,
    onError = Color.Black,
)

private val TvexTypography = Typography(
    headlineLarge = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Bold,
        fontSize = 30.sp,
        lineHeight = 36.sp,
    ),
    headlineMedium = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.Bold,
        fontSize = 24.sp,
        lineHeight = 30.sp,
    ),
    titleLarge = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.SemiBold,
        fontSize = 20.sp,
        lineHeight = 26.sp,
    ),
    titleMedium = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.SemiBold,
        fontSize = 16.sp,
        lineHeight = 22.sp,
    ),
    bodyLarge = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontSize = 16.sp,
        lineHeight = 23.sp,
    ),
    bodyMedium = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontSize = 14.sp,
        lineHeight = 20.sp,
    ),
    labelLarge = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontWeight = FontWeight.SemiBold,
        fontSize = 14.sp,
        lineHeight = 20.sp,
    ),
    labelMedium = TextStyle(
        fontFamily = FontFamily.SansSerif,
        fontSize = 12.sp,
        lineHeight = 16.sp,
    ),
)

@Composable
fun TvexTheme(isTv: Boolean, content: @Composable () -> Unit) {
    MaterialTheme(
        colorScheme = TvexColors,
        typography = TvexTypography,
        content = content,
    )
}
