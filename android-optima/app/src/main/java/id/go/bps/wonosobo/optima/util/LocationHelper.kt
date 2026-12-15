package id.go.bps.wonosobo.optima.util

import android.annotation.SuppressLint
import android.content.Context
import android.location.Location
import android.location.LocationManager
import android.net.Uri
import java.io.File
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale

data class LocationPoint(
    val lat: Double,
    val lng: Double,
    val accuracyMeters: Float?
)

object LocationHelper {

    @SuppressLint("MissingPermission")
    fun getBestLocationPoint(context: Context): LocationPoint? {
        return try {
            val lm = context.getSystemService(Context.LOCATION_SERVICE) as LocationManager
            val providers = listOf(
                LocationManager.GPS_PROVIDER,
                LocationManager.NETWORK_PROVIDER,
                LocationManager.PASSIVE_PROVIDER
            )
            var best: Location? = null
            for (p in providers) {
                if (runCatching { lm.isProviderEnabled(p) }.getOrDefault(false)) {
                    val loc = runCatching { lm.getLastKnownLocation(p) }.getOrNull()
                    if (loc != null && (best == null || loc.accuracy < best.accuracy)) {
                        best = loc
                    }
                }
            }
            best?.let {
                LocationPoint(
                    lat = it.latitude,
                    lng = it.longitude,
                    accuracyMeters = if (it.hasAccuracy()) it.accuracy else null
                )
            }
        } catch (_: Throwable) {
            null
        }
    }

    fun getBestLastLocation(context: Context): Pair<Double, Double>? {
        return getBestLocationPoint(context)?.let { it.lat to it.lng }
    }

    fun formatGeotag(lat: Double?, lng: Double?, accuracyMeters: Float?): String {
        if (lat == null || lng == null) return "Koordinat belum terkunci"
        val coord = String.format(Locale.US, "%.6f, %.6f", lat, lng)
        val acc = accuracyMeters?.let { String.format(Locale.US, " (Akurasi ±%.1f m)", it) } ?: ""
        return coord + acc
    }

    fun nowTimestamp(): String = SimpleDateFormat("yyyy-MM-dd HH:mm:ss", Locale.getDefault()).format(Date())
    fun nowTimeOnly(): String = SimpleDateFormat("HH:mm", Locale.getDefault()).format(Date())
    fun todayDate(): String = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(Date())

    fun createPhotoFile(context: Context, prefix: String): File {
        val dir = File(context.filesDir, "optima_photos").apply { if (!exists()) mkdirs() }
        return File(dir, "${prefix}_${System.currentTimeMillis()}.jpg")
    }

    fun copyUriToInternalFile(context: Context, uri: Uri, prefix: String): File? {
        return runCatching {
            val dir = File(context.filesDir, "optima_uploads").apply { if (!exists()) mkdirs() }
            val dest = File(dir, "${prefix}_${System.currentTimeMillis()}.jpg")
            context.contentResolver.openInputStream(uri)?.use { input ->
                dest.outputStream().use { output -> input.copyTo(output) }
            }
            dest
        }.getOrNull()
    }
}
