package id.go.bps.wonosobo.optima.util

import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.graphics.Canvas
import android.graphics.Color
import android.graphics.Matrix
import android.graphics.Paint
import android.graphics.RectF
import android.graphics.Typeface
import android.media.ExifInterface
import java.io.File
import java.io.FileOutputStream
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import kotlin.math.max
import kotlin.math.min

object PhotoHelper {

    /**
     * Membaca file foto, memperbaiki orientasi EXIF, mengecilkan ukuran jika terlalu besar,
     * lalu membakar watermark ala Open Camera (Nama Kegiatan, Lokasi, Geotag, Waktu) ke dalam gambar.
     */
    fun stampWatermark(
        file: File,
        namaKegiatan: String,
        lokasiText: String,
        lat: Double?,
        lng: Double?,
        accuracyMeters: Float? = null,
        waktuText: String = SimpleDateFormat("dd MMM yyyy HH:mm:ss", Locale("id", "ID")).format(Date())
    ): Boolean {
        return runCatching {
            if (!file.exists()) return@runCatching false

            val orientation = runCatching {
                ExifInterface(file.absolutePath).getAttributeInt(
                    ExifInterface.TAG_ORIENTATION,
                    ExifInterface.ORIENTATION_NORMAL
                )
            }.getOrDefault(ExifInterface.ORIENTATION_NORMAL)

            // Decode with downsampling if huge
            val optsBounds = BitmapFactory.Options().apply { inJustDecodeBounds = true }
            BitmapFactory.decodeFile(file.absolutePath, optsBounds)
            val maxDim = 1600
            var sampleSize = 1
            while (optsBounds.outWidth / sampleSize > maxDim * 2 || optsBounds.outHeight / sampleSize > maxDim * 2) {
                sampleSize *= 2
            }

            val decodeOpts = BitmapFactory.Options().apply {
                inSampleSize = sampleSize
                inPreferredConfig = Bitmap.Config.ARGB_8888
            }
            val rawBitmap = BitmapFactory.decodeFile(file.absolutePath, decodeOpts) ?: return@runCatching false

            // Rotate according to EXIF
            val matrix = Matrix()
            when (orientation) {
                ExifInterface.ORIENTATION_ROTATE_90 -> matrix.postRotate(90f)
                ExifInterface.ORIENTATION_ROTATE_180 -> matrix.postRotate(180f)
                ExifInterface.ORIENTATION_ROTATE_270 -> matrix.postRotate(270f)
            }
            val rotated = if (!matrix.isIdentity) {
                Bitmap.createBitmap(rawBitmap, 0, 0, rawBitmap.width, rawBitmap.height, matrix, true).also {
                    if (it !== rawBitmap) rawBitmap.recycle()
                }
            } else {
                rawBitmap
            }

            // Scale down proportionally to max 1600px
            val scale = min(1f, maxDim.toFloat() / max(rotated.width, rotated.height).toFloat())
            val finalBitmap = if (scale < 0.99f) {
                val w = (rotated.width * scale).toInt().coerceAtLeast(1)
                val h = (rotated.height * scale).toInt().coerceAtLeast(1)
                Bitmap.createScaledBitmap(rotated, w, h, true).also {
                    if (it !== rotated) rotated.recycle()
                }
            } else {
                rotated.copy(Bitmap.Config.ARGB_8888, true).also {
                    if (it !== rotated) rotated.recycle()
                }
            }

            val mutableBitmap = if (finalBitmap.isMutable) {
                finalBitmap
            } else {
                finalBitmap.copy(Bitmap.Config.ARGB_8888, true).also { finalBitmap.recycle() }
            }

            drawOpenCamOverlay(
                bitmap = mutableBitmap,
                namaKegiatan = namaKegiatan,
                lokasiText = lokasiText,
                lat = lat,
                lng = lng,
                accuracyMeters = accuracyMeters,
                waktuText = waktuText
            )

            FileOutputStream(file).use { out ->
                mutableBitmap.compress(Bitmap.CompressFormat.JPEG, 88, out)
            }
            mutableBitmap.recycle()
            true
        }.getOrDefault(false)
    }

    private fun drawOpenCamOverlay(
        bitmap: Bitmap,
        namaKegiatan: String,
        lokasiText: String,
        lat: Double?,
        lng: Double?,
        accuracyMeters: Float?,
        waktuText: String
    ) {
        val canvas = Canvas(bitmap)
        val w = bitmap.width.toFloat()
        val h = bitmap.height.toFloat()

        val baseSize = (min(w, h) * 0.026f).coerceIn(18f, 34f)
        val pad = baseSize * 0.85f
        val lineHeight = baseSize * 1.38f

        val geotagStr = if (lat != null && lng != null) {
            val accStr = accuracyMeters?.let { String.format(Locale.US, " (±%.1f m)", it) } ?: ""
            String.format(Locale.US, "%.6f, %.6f%s", lat, lng, accStr)
        } else {
            "Koordinat belum terkunci"
        }

        val lines = buildList {
            add("KEGIATAN : ${namaKegiatan.ifBlank { "-" }}")
            if (lokasiText.isNotBlank()) {
                add("LOKASI   : $lokasiText")
            }
            add("GEOTAG   : $geotagStr")
            add("WAKTU    : $waktuText WIB")
        }

        val titlePaint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
            color = Color.parseColor("#34D399") // Emerald accent
            textSize = baseSize * 0.92f
            typeface = Typeface.create(Typeface.MONOSPACE, Typeface.BOLD)
        }

        val textPaint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
            color = Color.WHITE
            textSize = baseSize
            typeface = Typeface.create(Typeface.MONOSPACE, Typeface.BOLD)
            setShadowLayer(3f, 1f, 1f, Color.BLACK)
        }

        val maxTextWidth = w - (pad * 2)
        val wrappedLines = mutableListOf<String>()
        for (line in lines) {
            wrappedLines.addAll(wrapLine(line, textPaint, maxTextWidth))
        }

        val boxHeight = pad * 2 + lineHeight * (wrappedLines.size + 1)
        val top = (h - boxHeight).coerceAtLeast(0f)

        val bgPaint = Paint(Paint.ANTI_ALIAS_FLAG).apply {
            color = Color.argb(175, 15, 23, 42) // Semi-transparent slate-900
        }
        canvas.drawRect(RectF(0f, top, w, h), bgPaint)

        // Top accent bar
        val accentPaint = Paint().apply {
            color = Color.parseColor("#10B981")
        }
        canvas.drawRect(RectF(0f, top, w, top + (baseSize * 0.16f).coerceAtLeast(3f)), accentPaint)

        var y = top + pad + baseSize
        canvas.drawText("OPTIMA 3307 • BPS KAB. WONOSOBO", pad, y, titlePaint)
        y += lineHeight

        for (wl in wrappedLines) {
            canvas.drawText(wl, pad, y, textPaint)
            y += lineHeight
        }
    }

    private fun wrapLine(text: String, paint: Paint, maxWidth: Float): List<String> {
        if (paint.measureText(text) <= maxWidth) return listOf(text)
        val words = text.split(" ")
        val result = mutableListOf<String>()
        var current = StringBuilder()
        for (word in words) {
            val candidate = if (current.isEmpty()) word else "$current $word"
            if (paint.measureText(candidate) <= maxWidth) {
                current = StringBuilder(candidate)
            } else {
                if (current.isNotEmpty()) result.add(current.toString())
                current = StringBuilder(word)
            }
        }
        if (current.isNotEmpty()) result.add(current.toString())
        return result
    }

    fun loadThumbnail(path: String, maxSize: Int = 800): Bitmap? {
        return runCatching {
            val file = File(path)
            if (!file.exists()) return@runCatching null
            val bounds = BitmapFactory.Options().apply { inJustDecodeBounds = true }
            BitmapFactory.decodeFile(path, bounds)
            var sample = 1
            while (bounds.outWidth / sample > maxSize || bounds.outHeight / sample > maxSize) {
                sample *= 2
            }
            val opts = BitmapFactory.Options().apply { inSampleSize = sample }
            BitmapFactory.decodeFile(path, opts)
        }.getOrNull()
    }
}
