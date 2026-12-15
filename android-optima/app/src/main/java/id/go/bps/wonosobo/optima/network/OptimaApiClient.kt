package id.go.bps.wonosobo.optima.network

import android.content.Context
import android.net.ConnectivityManager
import android.net.NetworkCapabilities
import id.go.bps.wonosobo.optima.data.UserProfile
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.MultipartBody
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.RequestBody.Companion.asRequestBody
import okhttp3.RequestBody.Companion.toRequestBody
import org.json.JSONArray
import org.json.JSONObject
import java.io.File
import java.util.concurrent.TimeUnit

object OptimaApiClient {

    private val client = OkHttpClient.Builder()
        .connectTimeout(20, TimeUnit.SECONDS)
        .readTimeout(45, TimeUnit.SECONDS)
        .writeTimeout(45, TimeUnit.SECONDS)
        .build()

    fun isOnline(context: Context): Boolean {
        val cm = context.getSystemService(Context.CONNECTIVITY_SERVICE) as ConnectivityManager
        val net = cm.activeNetwork ?: return false
        val caps = cm.getNetworkCapabilities(net) ?: return false
        return caps.hasCapability(NetworkCapabilities.NET_CAPABILITY_INTERNET)
    }

    private fun normalizeBase(baseUrl: String): String = baseUrl.trim().trimEnd('/')

    fun login(baseUrl: String, login: String, password: String): Result<Pair<String, UserProfile>> {
        return runCatching {
            val json = JSONObject().apply {
                put("login", login)
                put("password", password)
                put("device_name", "Android OPTIMA 3307")
            }
            val req = Request.Builder()
                .url("${normalizeBase(baseUrl)}/api/v1/login")
                .post(json.toString().toRequestBody("application/json".toMediaType()))
                .header("Accept", "application/json")
                .build()

            client.newCall(req).execute().use { res ->
                val bodyStr = res.body?.string().orEmpty()
                val obj = JSONObject(bodyStr.ifEmpty { "{}" })
                if (!res.isSuccessful) {
                    throw IllegalStateException(obj.optString("message", "Login gagal (${res.code})"))
                }
                val token = obj.getString("token")
                val u = obj.getJSONObject("user")
                val profile = UserProfile(
                    id = u.optInt("id"),
                    name = u.optString("name"),
                    email = u.optString("email"),
                    nip = u.optString("nip", "-"),
                    jabatan = u.optString("jabatan", "-"),
                    roleLabel = u.optString("role_label", "-")
                )
                token to profile
            }
        }
    }

    fun fetchBootstrap(baseUrl: String, token: String): Result<String> {
        return runCatching {
            val req = Request.Builder()
                .url("${normalizeBase(baseUrl)}/api/v1/bootstrap")
                .get()
                .header("Authorization", "Bearer $token")
                .header("Accept", "application/json")
                .build()

            client.newCall(req).execute().use { res ->
                val bodyStr = res.body?.string().orEmpty()
                if (!res.isSuccessful) {
                    throw IllegalStateException("Gagal sinkron data (${res.code})")
                }
                bodyStr
            }
        }
    }

    fun syncPlanning(baseUrl: String, token: String, payloadJson: String, filesJson: String): Result<String> {
        return runCatching {
            val payload = JSONObject(payloadJson)
            val filesArr = JSONArray(filesJson)

            val builder = MultipartBody.Builder().setType(MultipartBody.FORM)
                .addFormDataPart("penugasan_id", payload.optInt("penugasan_id").toString())
                .addFormDataPart("tanggal", payload.optString("tanggal"))
                .addFormDataPart("status", payload.optString("status"))
                .addFormDataPart("progres_persen", payload.optInt("progres_persen").toString())
                .addFormDataPart("capaian", payload.optString("capaian"))

            if (filesArr.length() > 0) {
                val path = filesArr.getString(0)
                val f = File(path)
                if (f.exists()) {
                    builder.addFormDataPart(
                        "file_bukti",
                        f.name,
                        f.asRequestBody("application/octet-stream".toMediaTypeOrNull())
                    )
                }
            }

            val req = Request.Builder()
                .url("${normalizeBase(baseUrl)}/api/v1/planning/sync")
                .post(builder.build())
                .header("Authorization", "Bearer $token")
                .header("Accept", "application/json")
                .build()

            client.newCall(req).execute().use { res ->
                val bodyStr = res.body?.string().orEmpty()
                val obj = JSONObject(bodyStr.ifEmpty { "{}" })
                if (!res.isSuccessful) {
                    throw IllegalStateException(obj.optString("message", "Gagal sync planning (${res.code})"))
                }
                obj.optString("share_url", "")
            }
        }
    }

    fun syncPerjadin(baseUrl: String, token: String, payloadJson: String, filesJson: String): Result<String> {
        return runCatching {
            val payload = JSONObject(payloadJson)
            val filesArr = JSONArray(filesJson)

            val builder = MultipartBody.Builder().setType(MultipartBody.FORM)
                .addFormDataPart("tanggal", payload.optString("tanggal"))
                .addFormDataPart("no_surat_tugas", payload.optString("no_surat_tugas"))
                .addFormDataPart("status", payload.optString("status", "Selesai"))
                .addFormDataPart("pejabat_dikunjungi", payload.optString("pejabat_dikunjungi"))
                .addFormDataPart("ringkasan_hasil", payload.optString("ringkasan_hasil"))
                .addFormDataPart("items_json", payload.optString("items_json", "[]"))
                .addFormDataPart("fotos_meta_json", payload.optString("fotos_meta_json", "[]"))

            if (payload.has("waktu_berangkat") && payload.optString("waktu_berangkat").isNotEmpty()) {
                builder.addFormDataPart("waktu_berangkat", payload.optString("waktu_berangkat"))
            }
            if (payload.has("lat_berangkat") && !payload.isNull("lat_berangkat")) {
                builder.addFormDataPart("lat_berangkat", payload.optDouble("lat_berangkat").toString())
                builder.addFormDataPart("lng_berangkat", payload.optDouble("lng_berangkat").toString())
            }
            if (payload.has("waktu_pulang") && payload.optString("waktu_pulang").isNotEmpty()) {
                builder.addFormDataPart("waktu_pulang", payload.optString("waktu_pulang"))
            }
            if (payload.has("lat_pulang") && !payload.isNull("lat_pulang")) {
                builder.addFormDataPart("lat_pulang", payload.optDouble("lat_pulang").toString())
                builder.addFormDataPart("lng_pulang", payload.optDouble("lng_pulang").toString())
            }

            for (i in 0 until filesArr.length()) {
                val path = filesArr.getString(i)
                val f = File(path)
                if (f.exists()) {
                    builder.addFormDataPart(
                        "fotos[]",
                        f.name,
                        f.asRequestBody("image/jpeg".toMediaTypeOrNull())
                    )
                }
            }

            val req = Request.Builder()
                .url("${normalizeBase(baseUrl)}/api/v1/perjadin/sync")
                .post(builder.build())
                .header("Authorization", "Bearer $token")
                .header("Accept", "application/json")
                .build()

            client.newCall(req).execute().use { res ->
                val bodyStr = res.body?.string().orEmpty()
                val obj = JSONObject(bodyStr.ifEmpty { "{}" })
                if (!res.isSuccessful) {
                    throw IllegalStateException(obj.optString("message", "Gagal sync perjadin (${res.code})"))
                }
                obj.optString("pdf_url", "")
            }
        }
    }
}
