package id.go.bps.wonosobo.optima.data

data class UserProfile(
    val id: Int,
    val name: String,
    val email: String,
    val nip: String,
    val jabatan: String,
    val roleLabel: String
)

data class TaskItem(
    val id: Int,
    val namaKegiatan: String,
    val masterKegiatan: String,
    val tahun: String = "",
    val periode: String,
    val tglMulaiPeriode: String = "",
    val tglSelesaiPeriode: String = "",
    val timKerja: String,
    val jenisTahapan: String,
    val noSuratTugas: String,
    val kecamatan: String,
    val allocatedKecamatans: List<String>,
    val allocatedDesas: List<String>,
    val allocatedDesasByKecamatan: Map<String, List<String>>,
    val targetVolume: Int,
    val realisasiVolume: Int,
    val satuanVolume: String,
    val progresPersen: Int,
    val status: String,
    val kategori: String,
    val deadline: String,
    val hasTransport: Boolean
)

data class KecamatanItem(
    val id: Int,
    val nama: String
)

data class DesaItem(
    val id: Int,
    val idKec: Int,
    val desa: String
)

data class PendingSyncItem(
    val id: Long,
    val type: String,
    val title: String,
    val payloadJson: String,
    val filesJson: String,
    val status: String,
    val errorMsg: String?,
    val createdAt: String
)

data class PerjadinPhotoDraft(
    val filePath: String,
    val itemIndex: Int,
    val lat: Double?,
    val lng: Double?,
    val accuracy: Float? = null,
    val slsLokasi: String = "",
    val takenAt: String,
    val caption: String
)

data class PerjadinItemDraft(
    val penugasanId: Int,
    val namaKegiatan: String,
    var kecamatanTujuan: String,
    var desaTujuan: String,
    var pejabatDitemui: String,
    var rincianKegiatan: String,
    var status: String,
    var waktuMulai: String,
    var waktuSelesai: String,
    var lat: Double?,
    var lng: Double?,
    var accuracy: Float? = null,
    var slsLokasi: String = ""
)

data class RecordedPerjadinItem(
    val penugasanId: Int,
    val namaKegiatan: String,
    val kecamatanTujuan: String,
    val desaTujuan: String,
    val pejabatDitemui: String,
    val rincianKegiatan: String,
    val status: String
)

data class RecordedPerjadin(
    val id: Int,
    val tanggal: String,
    val status: String,
    val noSuratTugas: String,
    val items: List<RecordedPerjadinItem>
)

data class RecordedPlanning(
    val tanggal: String,
    val penugasanId: Int,
    val status: String,
    val progresPersen: Int,
    val capaian: String
)
