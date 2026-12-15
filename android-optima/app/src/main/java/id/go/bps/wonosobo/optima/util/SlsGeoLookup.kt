package id.go.bps.wonosobo.optima.util

import android.content.Context
import java.io.BufferedInputStream
import java.io.DataInputStream
import java.util.Locale

data class SlsMatch(
    val idsls: String,
    val nmsls: String,
    val nmdesa: String,
    val nmkec: String
) {
    fun formatFullLocation(): String {
        val sls = formatSlsName(nmsls)
        val desa = toTitleCase(nmdesa)
        val kec = toTitleCase(nmkec)
        return buildList {
            if (sls.isNotBlank()) add(sls)
            if (desa.isNotBlank()) add("Desa/Kel. $desa")
            if (kec.isNotBlank()) add("Kec. $kec")
            add("Kab. Wonosobo")
        }.joinToString(", ")
    }

    companion object {
        private fun formatSlsName(raw: String): String {
            return raw.trim()
                .split(Regex("\\s+"))
                .joinToString(" ") { w ->
                    when (w.uppercase(Locale.US)) {
                        "RT", "RW", "DUSUN", "DK", "LK" -> w.uppercase(Locale.US)
                        else -> if (w.all { it.isDigit() }) w else toTitleCase(w)
                    }
                }
        }

        private fun toTitleCase(raw: String): String {
            return raw.trim().lowercase(Locale("id", "ID"))
                .split(Regex("\\s+"))
                .joinToString(" ") { word ->
                    word.replaceFirstChar { ch ->
                        if (ch.isLowerCase()) ch.titlecase(Locale("id", "ID")) else ch.toString()
                    }
                }
        }
    }
}

private class SlsFeature(
    val idsls: String,
    val nmsls: String,
    val nmdesa: String,
    val nmkec: String,
    val minLng: Float,
    val minLat: Float,
    val maxLng: Float,
    val maxLat: Float,
    // Each polygon is Array<FloatArray> of rings; each FloatArray has [lng0, lat0, lng1, lat1, ...]
    val polygons: Array<Array<FloatArray>>
)

object SlsGeoLookup {

    @Volatile
    private var cachedFeatures: List<SlsFeature>? = null

    private fun ensureLoaded(context: Context): List<SlsFeature> {
        cachedFeatures?.let { return it }
        synchronized(this) {
            cachedFeatures?.let { return it }
            val list = runCatching {
                DataInputStream(BufferedInputStream(context.assets.open("sls_wonosobo.bin"), 65536)).use { dis ->
                    val count = dis.readInt()
                    val features = ArrayList<SlsFeature>(count)
                    for (i in 0 until count) {
                        val idsls = dis.readUTF()
                        val nmsls = dis.readUTF()
                        val nmdesa = dis.readUTF()
                        val nmkec = dis.readUTF()
                        val minLng = dis.readFloat()
                        val minLat = dis.readFloat()
                        val maxLng = dis.readFloat()
                        val maxLat = dis.readFloat()
                        val polyCount = dis.readUnsignedShort()
                        val polys = Array(polyCount) {
                            val ringCount = dis.readUnsignedShort()
                            Array(ringCount) {
                                val ptCount = dis.readUnsignedShort()
                                val coords = FloatArray(ptCount * 2)
                                for (k in 0 until ptCount * 2) {
                                    coords[k] = dis.readFloat()
                                }
                                coords
                            }
                        }
                        features.add(
                            SlsFeature(idsls, nmsls, nmdesa, nmkec, minLng, minLat, maxLng, maxLat, polys)
                        )
                    }
                    features
                }
            }.getOrDefault(emptyList())
            cachedFeatures = list
            return list
        }
    }

    fun lookup(context: Context, lat: Double?, lng: Double?): SlsMatch? {
        if (lat == null || lng == null) return null
        val x = lng.toFloat()
        val y = lat.toFloat()
        val features = ensureLoaded(context)
        for (f in features) {
            if (x < f.minLng || x > f.maxLng || y < f.minLat || y > f.maxLat) continue
            for (poly in f.polygons) {
                if (poly.isEmpty()) continue
                if (pointInRing(x, y, poly[0])) {
                    var inHole = false
                    for (h in 1 until poly.size) {
                        if (pointInRing(x, y, poly[h])) {
                            inHole = true
                            break
                        }
                    }
                    if (!inHole) {
                        return SlsMatch(f.idsls, f.nmsls, f.nmdesa, f.nmkec)
                    }
                }
            }
        }
        return null
    }

    fun resolveLocationText(context: Context, lat: Double?, lng: Double?, fallback: String): String {
        val match = lookup(context, lat, lng)
        return match?.formatFullLocation() ?: fallback
    }

    private fun pointInRing(x: Float, y: Float, ring: FloatArray): Boolean {
        val n = ring.size / 2
        if (n < 3) return false
        var inside = false
        var j = n - 1
        for (i in 0 until n) {
            val xi = ring[i * 2]
            val yi = ring[i * 2 + 1]
            val xj = ring[j * 2]
            val yj = ring[j * 2 + 1]
            val intersect = ((yi > y) != (yj > y)) &&
                (x < (xj - xi) * (y - yi) / ((yj - yi) + 1e-12f) + xi)
            if (intersect) inside = !inside
            j = i
        }
        return inside
    }
}
