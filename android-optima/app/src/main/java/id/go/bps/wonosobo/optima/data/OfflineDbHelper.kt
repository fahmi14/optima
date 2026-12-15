package id.go.bps.wonosobo.optima.data

import android.content.ContentValues
import android.content.Context
import android.database.sqlite.SQLiteDatabase
import android.database.sqlite.SQLiteOpenHelper
import org.json.JSONArray
import org.json.JSONObject

class OfflineDbHelper(context: Context) : SQLiteOpenHelper(context, "optima_offline.db", null, 1) {

    override fun onCreate(db: SQLiteDatabase) {
        db.execSQL("""
            CREATE TABLE cache_kv (
                k TEXT PRIMARY KEY,
                v TEXT NOT NULL
            )
        """.trimIndent())

        db.execSQL("""
            CREATE TABLE sync_queue (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                type TEXT NOT NULL,
                title TEXT NOT NULL,
                payload_json TEXT NOT NULL,
                files_json TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'pending',
                error_msg TEXT,
                created_at TEXT NOT NULL
            )
        """.trimIndent())
    }

    override fun onUpgrade(db: SQLiteDatabase, oldVersion: Int, newVersion: Int) {
        db.execSQL("DROP TABLE IF EXISTS cache_kv")
        db.execSQL("DROP TABLE IF EXISTS sync_queue")
        onCreate(db)
    }

    fun saveCache(key: String, value: String) {
        val cv = ContentValues().apply {
            put("k", key)
            put("v", value)
        }
        writableDatabase.insertWithOnConflict("cache_kv", null, cv, SQLiteDatabase.CONFLICT_REPLACE)
    }

    fun getCache(key: String): String? {
        readableDatabase.rawQuery("SELECT v FROM cache_kv WHERE k = ?", arrayOf(key)).use { c ->
            return if (c.moveToFirst()) c.getString(0) else null
        }
    }

    fun enqueueSync(type: String, title: String, payloadJson: String, filesJson: String, createdAt: String): Long {
        val cv = ContentValues().apply {
            put("type", type)
            put("title", title)
            put("payload_json", payloadJson)
            put("files_json", filesJson)
            put("status", "pending")
            put("created_at", createdAt)
        }
        return writableDatabase.insert("sync_queue", null, cv)
    }

    fun getQueueItems(): List<PendingSyncItem> {
        val list = mutableListOf<PendingSyncItem>()
        readableDatabase.rawQuery(
            "SELECT id, type, title, payload_json, files_json, status, error_msg, created_at FROM sync_queue ORDER BY id DESC",
            null
        ).use { c ->
            while (c.moveToNext()) {
                list.add(
                    PendingSyncItem(
                        id = c.getLong(0),
                        type = c.getString(1),
                        title = c.getString(2),
                        payloadJson = c.getString(3),
                        filesJson = c.getString(4),
                        status = c.getString(5),
                        errorMsg = c.getString(6),
                        createdAt = c.getString(7)
                    )
                )
            }
        }
        return list
    }

    fun markSynced(id: Long) {
        val cv = ContentValues().apply {
            put("status", "synced")
            put("error_msg", null as String?)
        }
        writableDatabase.update("sync_queue", cv, "id = ?", arrayOf(id.toString()))
    }

    fun markError(id: Long, err: String) {
        val cv = ContentValues().apply {
            put("status", "error")
            put("error_msg", err)
        }
        writableDatabase.update("sync_queue", cv, "id = ?", arrayOf(id.toString()))
    }

    fun deleteQueueItem(id: Long) {
        writableDatabase.delete("sync_queue", "id = ?", arrayOf(id.toString()))
    }

    fun parseBootstrap(jsonStr: String): Triple<List<TaskItem>, List<KecamatanItem>, List<DesaItem>> {
        val obj = JSONObject(jsonStr)
        val tasksArr = obj.optJSONArray("tasks") ?: JSONArray()
        val tasks = mutableListOf<TaskItem>()
        for (i in 0 until tasksArr.length()) {
            val t = tasksArr.getJSONObject(i)
            val kecArrJson = t.optJSONArray("allocated_kecamatans") ?: JSONArray()
            val allocKecs = mutableListOf<String>()
            for (k in 0 until kecArrJson.length()) {
                val s = kecArrJson.optString(k)
                if (s.isNotBlank()) allocKecs.add(s)
            }
            val desaArrJson = t.optJSONArray("allocated_desas") ?: JSONArray()
            val allocDesas = mutableListOf<String>()
            for (d in 0 until desaArrJson.length()) {
                val s = desaArrJson.optString(d)
                if (s.isNotBlank()) allocDesas.add(s)
            }
            val desaMapObj = t.optJSONObject("allocated_desas_by_kecamatan")
            val desasByKec = mutableMapOf<String, List<String>>()
            if (desaMapObj != null) {
                val keys = desaMapObj.keys()
                while (keys.hasNext()) {
                    val kKey = keys.next()
                    val arr = desaMapObj.optJSONArray(kKey) ?: JSONArray()
                    val list = mutableListOf<String>()
                    for (idx in 0 until arr.length()) {
                        val v = arr.optString(idx)
                        if (v.isNotBlank()) list.add(v)
                    }
                    desasByKec[kKey] = list
                }
            }

            tasks.add(
                TaskItem(
                    id = t.optInt("id"),
                    namaKegiatan = t.optString("nama_kegiatan", "Tugas"),
                    masterKegiatan = t.optString("master_kegiatan", "-"),
                    tahun = t.optString("tahun", ""),
                    periode = t.optString("periode", "-"),
                    tglMulaiPeriode = t.optString("tgl_mulai_periode", ""),
                    tglSelesaiPeriode = t.optString("tgl_selesai_periode", ""),
                    timKerja = t.optString("tim_kerja", "-"),
                    jenisTahapan = t.optString("jenis_tahapan", "Teknis"),
                    noSuratTugas = t.optString("no_surat_tugas", ""),
                    kecamatan = t.optString("kecamatan", "-"),
                    allocatedKecamatans = allocKecs,
                    allocatedDesas = allocDesas,
                    allocatedDesasByKecamatan = desasByKec,
                    targetVolume = t.optInt("target_volume", 1),
                    realisasiVolume = t.optInt("realisasi_volume", 0),
                    satuanVolume = t.optString("satuan_volume", "Dokumen"),
                    progresPersen = t.optInt("progres_persen", 0),
                    status = t.optString("status", "Belum Mulai"),
                    kategori = t.optString("kategori", "aktif"),
                    deadline = t.optString("deadline", "-"),
                    hasTransport = t.optBoolean("has_transport", false)
                )
            )
        }

        val kecArr = obj.optJSONArray("kecamatans") ?: JSONArray()
        val kecs = mutableListOf<KecamatanItem>()
        for (i in 0 until kecArr.length()) {
            val k = kecArr.getJSONObject(i)
            kecs.add(KecamatanItem(k.optInt("id"), k.optString("nama")))
        }

        val desaArr = obj.optJSONArray("desas") ?: JSONArray()
        val desas = mutableListOf<DesaItem>()
        for (i in 0 until desaArr.length()) {
            val d = desaArr.getJSONObject(i)
            desas.add(DesaItem(d.optInt("id"), d.optInt("id_kec"), d.optString("desa")))
        }

        return Triple(tasks, kecs, desas)
    }

    fun parseRecordedPerjadin(jsonStr: String): List<RecordedPerjadin> {
        val arr = JSONObject(jsonStr).optJSONArray("recorded_perjadin") ?: return emptyList()
        val list = mutableListOf<RecordedPerjadin>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            val itemsArr = o.optJSONArray("items") ?: JSONArray()
            val items = mutableListOf<RecordedPerjadinItem>()
            for (j in 0 until itemsArr.length()) {
                val it = itemsArr.optJSONObject(j) ?: continue
                items.add(
                    RecordedPerjadinItem(
                        penugasanId = it.optInt("penugasan_id", 0),
                        namaKegiatan = it.optString("nama_kegiatan", "Kegiatan Lapangan"),
                        kecamatanTujuan = it.optString("kecamatan_tujuan", ""),
                        desaTujuan = it.optString("desa_tujuan", ""),
                        pejabatDitemui = it.optString("pejabat_ditemui", ""),
                        rincianKegiatan = it.optString("rincian_kegiatan", ""),
                        status = it.optString("status", "Selesai")
                    )
                )
            }
            list.add(
                RecordedPerjadin(
                    id = o.optInt("id", 0),
                    tanggal = o.optString("tanggal", ""),
                    status = o.optString("status", "Selesai"),
                    noSuratTugas = o.optString("no_surat_tugas", ""),
                    items = items
                )
            )
        }
        return list
    }

    fun parseRecordedPlanning(jsonStr: String): List<RecordedPlanning> {
        val arr = JSONObject(jsonStr).optJSONArray("recorded_planning") ?: return emptyList()
        val list = mutableListOf<RecordedPlanning>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            list.add(
                RecordedPlanning(
                    tanggal = o.optString("tanggal", ""),
                    penugasanId = o.optInt("penugasan_id", 0),
                    status = o.optString("status", "Direncanakan"),
                    progresPersen = o.optInt("progres_persen", 0),
                    capaian = o.optString("capaian", "")
                )
            )
        }
        return list
    }
}
