package id.go.bps.wonosobo.optima.ui

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

val EmeraldPrimary = Color(0xFF059669)
val EmeraldSoft = Color(0xFFECFDF5)
val SkyAccent = Color(0xFF0284C7)
val SkySoft = Color(0xFFF0F9FF)
val AmberWarn = Color(0xFFD97706)
val AmberSoft = Color(0xFFFFFBEB)
val RoseAlert = Color(0xFFE11D48)
val RoseSoft = Color(0xFFFFF1F2)
val FreshBackground = Color(0xFFF4F8F6)
val CardWhite = Color(0xFFFFFFFF)
val SlateDark = Color(0xFF0F172A)
val SlateMuted = Color(0xFF64748B)
val BorderLight = Color(0xFFE2E8F0)

private val OptimaColors = lightColorScheme(
    primary = EmeraldPrimary,
    onPrimary = Color.White,
    secondary = SkyAccent,
    onSecondary = Color.White,
    background = FreshBackground,
    onBackground = SlateDark,
    surface = CardWhite,
    onSurface = SlateDark,
    surfaceVariant = Color(0xFFF1F5F9),
    outline = BorderLight
)

@Composable
fun OptimaTheme(content: @Composable () -> Unit) {
    MaterialTheme(
        colorScheme = OptimaColors,
        content = content
    )
}
