package id.go.bps.wonosobo.optima

import android.Manifest
import android.app.DatePickerDialog
import android.content.Context
import android.net.Uri
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.compose.setContent
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.itemsIndexed
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.asImageBitmap
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.compose.ui.window.Dialog
import androidx.core.content.FileProvider
import id.go.bps.wonosobo.optima.data.*
import id.go.bps.wonosobo.optima.network.OptimaApiClient
import id.go.bps.wonosobo.optima.ui.*
import id.go.bps.wonosobo.optima.util.LocationHelper
import id.go.bps.wonosobo.optima.util.PhotoHelper
import id.go.bps.wonosobo.optima.util.SlsGeoLookup
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import org.json.JSONArray
import org.json.JSONObject
import java.io.File
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Locale

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContent {
            OptimaTheme {
                OptimaRootApp()
            }
        }
    }
}

@Composable
fun OptimaRootApp() {
    val context = LocalContext.current
    val prefs = remember { context.getSharedPreferences("optima_prefs", Context.MODE_PRIVATE) }
    val db = remember { OfflineDbHelper(context) }
    val scope = rememberCoroutineScope()

    var serverUrl by remember { mutableStateOf(prefs.getString("server_url", "https://bps3307.me/optima") ?: "https://bps3307.me/optima") }
    var token by remember { mutableStateOf(prefs.getString("token", "") ?: "") }
    var userName by remember { mutableStateOf(prefs.getString("user_name", "") ?: "") }
    var userRole by remember { mutableStateOf(prefs.getString("user_role", "") ?: "") }

    var tasks by remember { mutableStateOf<List<TaskItem>>(emptyList()) }
    var kecamatans by remember { mutableStateOf<List<KecamatanItem>>(emptyList()) }
    var desas by remember { mutableStateOf<List<DesaItem>>(emptyList()) }
    var recordedPerjadin by remember { mutableStateOf<List<RecordedPerjadin>>(emptyList()) }
    var recordedPlanning by remember { mutableStateOf<List<RecordedPlanning>>(emptyList()) }
    var queueItems by remember { mutableStateOf(db.getQueueItems()) }
    var isOnline by remember { mutableStateOf(OptimaApiClient.isOnline(context)) }
    var statusBanner by remember { mutableStateOf<String?>(null) }

    // Request Camera & Location permissions
    val permLauncher = rememberLauncherForActivityResult(
        ActivityResultContracts.RequestMultiplePermissions()
    ) { }

    LaunchedEffect(Unit) {
        permLauncher.launch(
            arrayOf(
                Manifest.permission.CAMERA,
                Manifest.permission.ACCESS_FINE_LOCATION,
                Manifest.permission.ACCESS_COARSE_LOCATION
            )
        )
        db.getCache("bootstrap")?.let { cached ->
            val parsed = db.parseBootstrap(cached)
            tasks = parsed.first
            kecamatans = parsed.second
            desas = parsed.third
            recordedPerjadin = db.parseRecordedPerjadin(cached)
            recordedPlanning = db.parseRecordedPlanning(cached)
        }
    }

    fun refreshBootstrap() {
        isOnline = OptimaApiClient.isOnline(context)
        if (token.isEmpty() || !isOnline) return
        scope.launch {
            val res = withContext(Dispatchers.IO) { OptimaApiClient.fetchBootstrap(serverUrl, token) }
            res.onSuccess { json ->
                db.saveCache("bootstrap", json)
                val parsed = db.parseBootstrap(json)
                tasks = parsed.first
                kecamatans = parsed.second
                desas = parsed.third
                recordedPerjadin = db.parseRecordedPerjadin(json)
                recordedPlanning = db.parseRecordedPlanning(json)
            }.onFailure {
                statusBanner = "Mode Offline (menggunakan data tersimpan)"
            }
        }
    }

    fun syncAllQueue() {
        isOnline = OptimaApiClient.isOnline(context)
        if (!isOnline) {
            statusBanner = "Tidak ada sinyal internet. Data tetap aman tersimpan offline."
            return
        }
        scope.launch {
            val pending = db.getQueueItems().filter { it.status != "synced" }
            var okCount = 0
            for (item in pending) {
                val result = withContext(Dispatchers.IO) {
                    if (item.type == "planning") {
                        OptimaApiClient.syncPlanning(serverUrl, token, item.payloadJson, item.filesJson)
                    } else {
                        OptimaApiClient.syncPerjadin(serverUrl, token, item.payloadJson, item.filesJson)
                    }
                }
                result.onSuccess {
                    db.markSynced(item.id)
                    okCount++
                }.onFailure { err ->
                    db.markError(item.id, err.message ?: "Gagal sync")
                }
            }
            queueItems = db.getQueueItems()
            refreshBootstrap()
            statusBanner = if (okCount > 0) "$okCount data berhasil disinkronkan ke server!" else "Sinkronisasi selesai."
        }
    }

    LaunchedEffect(token) {
        if (token.isNotEmpty()) {
            refreshBootstrap()
        }
    }

    if (token.isEmpty()) {
        LoginScreen(
            initialUrl = serverUrl,
            onLoginSuccess = { url, tok, profile ->
                serverUrl = url
                token = tok
                userName = profile.name
                userRole = profile.roleLabel
                prefs.edit()
                    .putString("server_url", url)
                    .putString("token", tok)
                    .putString("user_name", profile.name)
                    .putString("user_role", profile.roleLabel)
                    .apply()
            }
        )
    } else {
        var selectedTab by remember { mutableIntStateOf(0) }
        var wizardTanggal by remember { mutableStateOf(LocationHelper.todayDate()) }
        var wizardTaskIds by remember { mutableStateOf<List<Int>>(emptyList()) }
        var wizardLaunchNonce by remember { mutableIntStateOf(0) }
        val pendingCount = queueItems.count { it.status != "synced" }

        Scaffold(
            containerColor = FreshBackground,
            bottomBar = {
                NavigationBar(containerColor = CardWhite, tonalElevation = 4.dp) {
                    NavigationBarItem(
                        selected = selectedTab == 0,
                        onClick = { selectedTab = 0 },
                        icon = { Icon(Icons.Default.Home, contentDescription = null) },
                        label = { Text("Beranda", fontSize = 11.sp) }
                    )
                    NavigationBarItem(
                        selected = selectedTab == 1,
                        onClick = { selectedTab = 1 },
                        icon = { Icon(Icons.Default.CheckCircle, contentDescription = null) },
                        label = { Text("Planning", fontSize = 11.sp) }
                    )
                    NavigationBarItem(
                        selected = selectedTab == 2,
                        onClick = { selectedTab = 2 },
                        icon = { Icon(Icons.Default.LocationOn, contentDescription = null) },
                        label = { Text("Perjadin", fontSize = 11.sp) }
                    )
                    NavigationBarItem(
                        selected = selectedTab == 3,
                        onClick = { selectedTab = 3 },
                        icon = {
                            BadgedBox(badge = {
                                if (pendingCount > 0) {
                                    Badge { Text("$pendingCount") }
                                }
                            }) {
                                Icon(Icons.Default.Sync, contentDescription = null)
                            }
                        },
                        label = { Text("Sync", fontSize = 11.sp) }
                    )
                }
            }
        ) { padding ->
            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(padding)
            ) {
                // Top Fresh Header
                Surface(
                    color = CardWhite,
                    shadowElevation = 1.dp,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp, vertical = 12.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text("OPTIMA 3307", fontWeight = FontWeight.Bold, fontSize = 15.sp, color = EmeraldPrimary)
                            Text("$userName • $userRole", fontSize = 11.sp, color = SlateMuted, maxLines = 1, overflow = TextOverflow.Ellipsis)
                        }
                        Surface(
                            color = if (isOnline) EmeraldSoft else AmberSoft,
                            shape = RoundedCornerShape(50),
                            border = BorderStroke(1.dp, if (isOnline) EmeraldPrimary.copy(alpha = 0.3f) else AmberWarn.copy(alpha = 0.3f))
                        ) {
                            Row(
                                modifier = Modifier
                                    .clickable { refreshBootstrap() }
                                    .padding(horizontal = 10.dp, vertical = 5.dp),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.spacedBy(5.dp)
                            ) {
                                Box(
                                    modifier = Modifier
                                        .size(7.dp)
                                        .clip(CircleShape)
                                        .background(if (isOnline) EmeraldPrimary else AmberWarn)
                                )
                                Text(
                                    if (isOnline) "Online" else "Offline",
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.SemiBold,
                                    color = if (isOnline) EmeraldPrimary else AmberWarn
                                )
                            }
                        }
                    }
                }

                if (statusBanner != null) {
                    Surface(
                        color = SkySoft,
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Row(
                            modifier = Modifier.padding(horizontal = 16.dp, vertical = 8.dp),
                            verticalAlignment = Alignment.CenterVertically,
                            horizontalArrangement = Arrangement.SpaceBetween
                        ) {
                            Text(statusBanner!!, fontSize = 12.sp, color = SkyAccent, modifier = Modifier.weight(1f))
                            TextButton(onClick = { statusBanner = null }) {
                                Text("Tutup", fontSize = 11.sp)
                            }
                        }
                    }
                }

                val allRecordedPerjadin = remember(recordedPerjadin, queueItems) {
                    val map = recordedPerjadin.associateBy { it.tanggal }.toMutableMap()
                    queueItems.filter { it.type == "perjadin" }.forEach { q ->
                        runCatching {
                            val obj = JSONObject(q.payloadJson)
                            val tgl = obj.optString("tanggal")
                            if (tgl.isNotBlank()) {
                                val arr = JSONArray(obj.optString("items_json", "[]"))
                                val items = (0 until arr.length()).mapNotNull { idx ->
                                    val it = arr.optJSONObject(idx) ?: return@mapNotNull null
                                    RecordedPerjadinItem(
                                        penugasanId = it.optInt("penugasan_id", 0),
                                        namaKegiatan = it.optString("nama_kegiatan", "Kegiatan Lapangan"),
                                        kecamatanTujuan = it.optString("kecamatan_tujuan", ""),
                                        desaTujuan = it.optString("desa_tujuan", ""),
                                        pejabatDitemui = it.optString("pejabat_ditemui", ""),
                                        rincianKegiatan = it.optString("rincian_kegiatan", ""),
                                        status = it.optString("status", "Selesai")
                                    )
                                }
                                map[tgl] = RecordedPerjadin(
                                    id = 0,
                                    tanggal = tgl,
                                    status = obj.optString("status", "Selesai"),
                                    noSuratTugas = obj.optString("no_surat_tugas", ""),
                                    items = items
                                )
                            }
                        }
                    }
                    map.values.toList()
                }

                val allRecordedPlanning = remember(recordedPlanning, queueItems) {
                    val list = recordedPlanning.toMutableList()
                    queueItems.filter { it.type == "planning" }.forEach { q ->
                        runCatching {
                            val obj = JSONObject(q.payloadJson)
                            val tgl = obj.optString("tanggal")
                            val pid = obj.optInt("penugasan_id", 0)
                            if (tgl.isNotBlank() && pid > 0) {
                                list.removeAll { it.tanggal == tgl && it.penugasanId == pid }
                                list.add(
                                    RecordedPlanning(
                                        tanggal = tgl,
                                        penugasanId = pid,
                                        status = obj.optString("status", "Direncanakan"),
                                        progresPersen = obj.optInt("progres_persen", 0),
                                        capaian = obj.optString("capaian", "")
                                    )
                                )
                            }
                        }
                    }
                    list
                }

                when (selectedTab) {
                    0 -> HomeTab(
                        tasks = tasks,
                        recordedPerjadin = allRecordedPerjadin,
                        recordedPlanning = allRecordedPlanning,
                        onRefresh = { refreshBootstrap() },
                        onStartWizard = { isLapangan, tgl, ids ->
                            wizardTanggal = tgl
                            wizardTaskIds = ids
                            wizardLaunchNonce++
                            selectedTab = if (isLapangan) 2 else 1
                        }
                    )
                    1 -> PlanningTab(
                        tasks = tasks,
                        recordedPlanning = allRecordedPlanning,
                        initialTanggal = wizardTanggal,
                        initialSelectedIds = wizardTaskIds,
                        launchNonce = wizardLaunchNonce,
                        onSavePlanning = { penugasanId, title, tanggal, status, progres, capaian, filePath ->
                            val payload = JSONObject().apply {
                                put("penugasan_id", penugasanId)
                                put("tanggal", tanggal)
                                put("status", status)
                                put("progres_persen", progres)
                                put("capaian", capaian)
                            }.toString()
                            val files = JSONArray().apply {
                                if (!filePath.isNullOrEmpty()) put(filePath)
                            }.toString()

                            val qId = db.enqueueSync("planning", "Planning: $title", payload, files, LocationHelper.nowTimestamp())
                            queueItems = db.getQueueItems()
                            if (OptimaApiClient.isOnline(context)) {
                                syncAllQueue()
                            } else {
                                statusBanner = "Planning disimpan offline (#$qId). Akan dikirim saat ada sinyal."
                            }
                        }
                    )
                    2 -> PerjadinTab(
                        tasks = tasks,
                        kecamatans = kecamatans,
                        desas = desas,
                        recordedPerjadin = allRecordedPerjadin,
                        initialTanggal = wizardTanggal,
                        initialSelectedIds = wizardTaskIds,
                        launchNonce = wizardLaunchNonce,
                        onSavePerjadin = { payloadJson, filesJson, label ->
                            val qId = db.enqueueSync("perjadin", label, payloadJson, filesJson, LocationHelper.nowTimestamp())
                            queueItems = db.getQueueItems()
                            if (OptimaApiClient.isOnline(context)) {
                                syncAllQueue()
                            } else {
                                statusBanner = "Laporan Perjadin disimpan offline (#$qId). Sinkronkan saat ada sinyal."
                            }
                        }
                    )
                    3 -> SyncTab(
                        queueItems = queueItems,
                        serverUrl = serverUrl,
                        isOnline = isOnline,
                        onSyncAll = { syncAllQueue() },
                        onDeleteItem = { id ->
                            db.deleteQueueItem(id)
                            queueItems = db.getQueueItems()
                        },
                        onUpdateServerUrl = { newUrl ->
                            serverUrl = newUrl
                            prefs.edit().putString("server_url", newUrl).apply()
                            statusBanner = "URL Server diperbarui."
                        },
                        onLogout = {
                            token = ""
                            prefs.edit().remove("token").apply()
                        }
                    )
                }
            }
        }
    }
}

@Composable
fun LoginScreen(
    initialUrl: String,
    onLoginSuccess: (String, String, UserProfile) -> Unit
) {
    val scope = rememberCoroutineScope()
    var serverUrl by remember { mutableStateOf(initialUrl) }
    var loginInput by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var loading by remember { mutableStateOf(false) }
    var errorMsg by remember { mutableStateOf<String?>(null) }

    fun performLogin(userInput: String, passInput: String) {
        if (loading || userInput.isBlank() || passInput.isBlank()) return
        loading = true
        errorMsg = null
        scope.launch {
            val res = withContext(Dispatchers.IO) {
                OptimaApiClient.login(serverUrl, userInput.trim(), passInput)
            }
            loading = false
            res.onSuccess { (tok, prof) ->
                onLoginSuccess(serverUrl.trim(), tok, prof)
            }.onFailure {
                errorMsg = it.message ?: "Gagal masuk."
            }
        }
    }

    val demoAccounts = remember {
        listOf(
            Triple("Admin (IPDS)", "admin", "admin"),
            Triple("Pimpinan", "abri", "123456"),
            Triple("Ketua Tim", "anggit.rani", "123456"),
            Triple("Kasubbag Umum", "aguspri", "123456"),
            Triple("Pegawai Organik", "budi.setyo", "123456"),
            Triple("Mitra Statistik", "330723110018", "bps3307")
        )
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(FreshBackground)
            .verticalScroll(rememberScrollState())
            .padding(24.dp),
        verticalArrangement = Arrangement.Center,
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        Surface(
            color = EmeraldPrimary,
            shape = RoundedCornerShape(20.dp),
            modifier = Modifier.size(64.dp)
        ) {
            Box(contentAlignment = Alignment.Center) {
                Icon(Icons.Default.Layers, contentDescription = null, tint = Color.White, modifier = Modifier.size(34.dp))
            }
        }
        Spacer(Modifier.height(14.dp))
        Text("OPTIMA 3307", fontSize = 22.sp, fontWeight = FontWeight.Bold, color = SlateDark)
        Text("BPS Kabupaten Wonosobo • Mobile Petugas", fontSize = 12.sp, color = SlateMuted)
        Spacer(Modifier.height(24.dp))

        Card(
            colors = CardDefaults.cardColors(containerColor = CardWhite),
            shape = RoundedCornerShape(20.dp),
            border = BorderStroke(1.dp, BorderLight),
            modifier = Modifier.fillMaxWidth()
        ) {
            Column(modifier = Modifier.padding(20.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
                OutlinedTextField(
                    value = serverUrl,
                    onValueChange = { serverUrl = it },
                    label = { Text("URL Server OPTIMA") },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth()
                )
                OutlinedTextField(
                    value = loginInput,
                    onValueChange = { loginInput = it },
                    label = { Text("Email / Username / NIP") },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth()
                )
                OutlinedTextField(
                    value = password,
                    onValueChange = { password = it },
                    label = { Text("Kata Sandi") },
                    visualTransformation = PasswordVisualTransformation(),
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth()
                )

                if (errorMsg != null) {
                    Text(errorMsg!!, color = RoseAlert, fontSize = 12.sp)
                }

                Button(
                    onClick = { performLogin(loginInput, password) },
                    enabled = !loading && loginInput.isNotBlank() && password.isNotBlank(),
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(48.dp),
                    shape = RoundedCornerShape(14.dp)
                ) {
                    Text(if (loading) "Memproses..." else "Masuk ke OPTIMA", fontWeight = FontWeight.Bold)
                }

                HorizontalDivider(color = BorderLight, modifier = Modifier.padding(top = 4.dp))

                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text(
                        "Login Cepat (Mode Demo)",
                        fontSize = 11.sp,
                        fontWeight = FontWeight.Bold,
                        color = SlateDark
                    )
                    Text("1-Klik Masuk", fontSize = 10.sp, color = SlateMuted)
                }

                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    demoAccounts.chunked(2).forEach { pair ->
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            pair.forEach { (label, username, pass) ->
                                OutlinedButton(
                                    onClick = {
                                        loginInput = username
                                        password = pass
                                        performLogin(username, pass)
                                    },
                                    enabled = !loading,
                                    shape = RoundedCornerShape(12.dp),
                                    border = BorderStroke(1.dp, BorderLight),
                                    colors = ButtonDefaults.outlinedButtonColors(
                                        containerColor = FreshBackground,
                                        contentColor = SlateDark
                                    ),
                                    contentPadding = PaddingValues(horizontal = 10.dp, vertical = 8.dp),
                                    modifier = Modifier.weight(1f)
                                ) {
                                    Column(modifier = Modifier.fillMaxWidth()) {
                                        Text(
                                            label,
                                            fontSize = 11.sp,
                                            fontWeight = FontWeight.Bold,
                                            maxLines = 1,
                                            overflow = TextOverflow.Ellipsis
                                        )
                                        Text(
                                            username,
                                            fontSize = 10.sp,
                                            color = SlateMuted,
                                            maxLines = 1,
                                            overflow = TextOverflow.Ellipsis
                                        )
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun HomeTab(
    tasks: List<TaskItem>,
    recordedPerjadin: List<RecordedPerjadin>,
    recordedPlanning: List<RecordedPlanning>,
    onRefresh: () -> Unit,
    onStartWizard: (Boolean, String, List<Int>) -> Unit
) {
    var filter by remember { mutableStateOf("aktif") }
    var searchHome by remember { mutableStateOf("") }
    var filterTahun by remember { mutableStateOf("") }
    var filterTglMulai by remember { mutableStateOf("") }
    var filterTglSelesai by remember { mutableStateOf("") }
    var showPeriodeFilter by remember { mutableStateOf(false) }

    var showWizardDialog by remember { mutableStateOf(false) }
    var wizardPresetId by remember { mutableStateOf<Int?>(null) }

    val tahunOptions = remember(tasks) {
        tasks.map { it.tahun }.filter { it.isNotBlank() }.distinct().sortedDescending()
    }

    val periodFiltered = remember(tasks, searchHome, filterTahun, filterTglMulai, filterTglSelesai) {
        tasks.filter { t ->
            val matchSearch = searchHome.isBlank() ||
                t.namaKegiatan.contains(searchHome, true) ||
                t.masterKegiatan.contains(searchHome, true) ||
                t.periode.contains(searchHome, true) ||
                t.kecamatan.contains(searchHome, true)
            val matchTahun = filterTahun.isBlank() || t.tahun == filterTahun
            val s = t.tglMulaiPeriode.ifBlank { t.deadline }
            val e = t.tglSelesaiPeriode.ifBlank { t.deadline }.ifBlank { s }
            val matchRange = if (filterTglMulai.isBlank() && filterTglSelesai.isBlank()) {
                true
            } else if (s.isBlank() && e.isBlank()) {
                false
            } else {
                val okStart = filterTglMulai.isBlank() || e >= filterTglMulai
                val okEnd = filterTglSelesai.isBlank() || s <= filterTglSelesai
                okStart && okEnd
            }
            matchSearch && matchTahun && matchRange
        }
    }

    val aktifCount = periodFiltered.count { it.kategori == "aktif" }
    val mendatangCount = periodFiltered.count { it.kategori == "mendatang" }
    val selesaiCount = periodFiltered.count { it.kategori == "selesai" }

    val filtered = remember(periodFiltered, filter) {
        when (filter) {
            "aktif" -> periodFiltered.filter { it.kategori == "aktif" }
            "mendatang" -> periodFiltered.filter { it.kategori == "mendatang" }
            "selesai" -> periodFiltered.filter { it.kategori == "selesai" }
            else -> periodFiltered
        }
    }

    if (showWizardDialog) {
        KerjakanWizardDialog(
            tasks = tasks,
            recordedPerjadin = recordedPerjadin,
            recordedPlanning = recordedPlanning,
            presetTaskId = wizardPresetId,
            onDismiss = { showWizardDialog = false },
            onComplete = { isLapangan, tgl, ids ->
                showWizardDialog = false
                onStartWizard(isLapangan, tgl, ids)
            }
        )
    }

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        item {
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                KpiCard("Aktif", aktifCount.toString(), EmeraldPrimary, EmeraldSoft, Modifier.weight(1f))
                KpiCard("Mendatang", mendatangCount.toString(), AmberWarn, AmberSoft, Modifier.weight(1f))
                KpiCard("Selesai", selesaiCount.toString(), SkyAccent, SkySoft, Modifier.weight(1f))
            }
        }

        item {
            Button(
                onClick = {
                    wizardPresetId = null
                    showWizardDialog = true
                },
                modifier = Modifier.fillMaxWidth().height(48.dp),
                shape = RoundedCornerShape(14.dp),
                colors = ButtonDefaults.buttonColors(containerColor = EmeraldPrimary)
            ) {
                Icon(Icons.Default.PlayCircle, contentDescription = null, modifier = Modifier.size(18.dp))
                Spacer(Modifier.width(8.dp))
                Text("Kerjakan Kegiatan", fontSize = 13.sp, fontWeight = FontWeight.Bold)
            }
        }

        item {
            Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    OutlinedTextField(
                        value = searchHome,
                        onValueChange = { searchHome = it },
                        placeholder = { Text("Cari kegiatan...", fontSize = 12.sp) },
                        singleLine = true,
                        modifier = Modifier.weight(1f)
                    )
                    OutlinedButton(
                        onClick = { showPeriodeFilter = !showPeriodeFilter },
                        shape = RoundedCornerShape(12.dp),
                        contentPadding = PaddingValues(horizontal = 12.dp, vertical = 10.dp)
                    ) {
                        Icon(Icons.Default.DateRange, contentDescription = "Filter Periode", modifier = Modifier.size(16.dp))
                        Spacer(Modifier.width(4.dp))
                        Text("Periode", fontSize = 11.sp)
                    }
                    IconButton(onClick = onRefresh) {
                        Icon(Icons.Default.Refresh, contentDescription = "Refresh", tint = SlateMuted)
                    }
                }

                if (showPeriodeFilter) {
                    Card(
                        colors = CardDefaults.cardColors(containerColor = CardWhite),
                        shape = RoundedCornerShape(14.dp),
                        border = BorderStroke(1.dp, BorderLight),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            if (tahunOptions.isNotEmpty()) {
                                LazyRow(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                                    item {
                                        FilterChip(
                                            selected = filterTahun.isBlank(),
                                            onClick = { filterTahun = "" },
                                            label = { Text("Semua Tahun", fontSize = 11.sp) }
                                        )
                                    }
                                    items(tahunOptions) { th ->
                                        FilterChip(
                                            selected = filterTahun == th,
                                            onClick = { filterTahun = th },
                                            label = { Text(th, fontSize = 11.sp) }
                                        )
                                    }
                                }
                            }
                            DatePickerField(
                                label = "Dari Tanggal Periode",
                                value = filterTglMulai,
                                onDateSelected = { filterTglMulai = it }
                            )
                            DatePickerField(
                                label = "Sampai Tanggal Periode",
                                value = filterTglSelesai,
                                onDateSelected = { filterTglSelesai = it }
                            )
                            if (filterTahun.isNotBlank() || filterTglMulai.isNotBlank() || filterTglSelesai.isNotBlank()) {
                                TextButton(
                                    onClick = {
                                        filterTahun = ""
                                        filterTglMulai = ""
                                        filterTglSelesai = ""
                                    }
                                ) {
                                    Text("Reset Filter Periode", fontSize = 11.sp, color = RoseAlert)
                                }
                            }
                        }
                    }
                }

                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(6.dp)
                ) {
                    listOf("aktif" to "Aktif", "mendatang" to "Mendatang", "selesai" to "Selesai", "semua" to "Semua").forEach { (key, label) ->
                        FilterChip(
                            selected = filter == key,
                            onClick = { filter = key },
                            label = { Text(label, fontSize = 11.sp) }
                        )
                    }
                }
            }
        }

        if (filtered.isEmpty()) {
            item {
                Card(
                    colors = CardDefaults.cardColors(containerColor = CardWhite),
                    shape = RoundedCornerShape(16.dp),
                    border = BorderStroke(1.dp, BorderLight),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Text(
                        "Tidak ada kegiatan pada kategori ini.",
                        modifier = Modifier.padding(24.dp),
                        color = SlateMuted,
                        fontSize = 13.sp
                    )
                }
            }
        } else {
            items(filtered, key = { it.id }) { t ->
                Card(
                    colors = CardDefaults.cardColors(containerColor = CardWhite),
                    shape = RoundedCornerShape(16.dp),
                    border = BorderStroke(1.dp, BorderLight),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.Top
                        ) {
                            Column(modifier = Modifier.weight(1f)) {
                                Text(t.namaKegiatan, fontWeight = FontWeight.Bold, fontSize = 14.sp, color = SlateDark)
                                Text("${t.masterKegiatan} • ${t.periode}", fontSize = 11.sp, color = SlateMuted)
                            }
                            Surface(
                                color = if (t.status == "Selesai") EmeraldSoft else AmberSoft,
                                shape = RoundedCornerShape(8.dp)
                            ) {
                                Text(
                                    t.status,
                                    fontSize = 10.sp,
                                    fontWeight = FontWeight.Bold,
                                    color = if (t.status == "Selesai") EmeraldPrimary else AmberWarn,
                                    modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp)
                                )
                            }
                        }
                        Text("Wilayah: Kec. ${t.kecamatan} • Deadline: ${t.deadline.ifEmpty { "-" }}", fontSize = 11.sp, color = SlateMuted)
                        LinearProgressIndicator(
                            progress = { (t.progresPersen.coerceIn(0, 100) / 100f) },
                            modifier = Modifier.fillMaxWidth().height(6.dp).clip(RoundedCornerShape(4.dp)),
                            color = EmeraldPrimary,
                            trackColor = Color(0xFFE2E8F0)
                        )
                        Text("Target: ${t.realisasiVolume}/${t.targetVolume} ${t.satuanVolume} (${t.progresPersen}%)", fontSize = 11.sp, color = SlateDark)
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.End
                        ) {
                            OutlinedButton(
                                onClick = {
                                    wizardPresetId = t.id
                                    showWizardDialog = true
                                },
                                shape = RoundedCornerShape(10.dp),
                                contentPadding = PaddingValues(horizontal = 12.dp, vertical = 4.dp)
                            ) {
                                Text("Kerjakan", fontSize = 11.sp, fontWeight = FontWeight.Bold, color = EmeraldPrimary)
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun KerjakanWizardDialog(
    tasks: List<TaskItem>,
    recordedPerjadin: List<RecordedPerjadin>,
    recordedPlanning: List<RecordedPlanning>,
    presetTaskId: Int?,
    onDismiss: () -> Unit,
    onComplete: (Boolean, String, List<Int>) -> Unit
) {
    var step by remember { mutableIntStateOf(1) } // 1=Jenis, 2=Tanggal, 3=Pilih Kegiatan (>1)
    var isLapangan by remember { mutableStateOf(true) }
    var tanggal by remember { mutableStateOf(LocationHelper.todayDate()) }
    val selectedIds = remember {
        mutableStateListOf<Int>().apply {
            if (presetTaskId != null) add(presetTaskId)
        }
    }
    var search by remember { mutableStateOf("") }
    var filterKat by remember { mutableStateOf("semua") }

    Dialog(onDismissRequest = onDismiss) {
        Card(
            shape = RoundedCornerShape(20.dp),
            colors = CardDefaults.cardColors(containerColor = CardWhite),
            modifier = Modifier.fillMaxWidth()
        ) {
            Column(
                modifier = Modifier.padding(18.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text("Langkah $step dari 3", fontSize = 11.sp, fontWeight = FontWeight.Bold, color = EmeraldPrimary)
                        Text(
                            when (step) {
                                1 -> "Pilih Jenis Kegiatan"
                                2 -> "Pilih Tanggal Pelaksanaan"
                                else -> "Pilih Kegiatan (Bisa > 1)"
                            },
                            fontSize = 15.sp,
                            fontWeight = FontWeight.Bold,
                            color = SlateDark
                        )
                    }
                    IconButton(onClick = onDismiss) {
                        Icon(Icons.Default.Close, contentDescription = "Tutup", tint = SlateMuted)
                    }
                }

                when (step) {
                    1 -> {
                        Card(
                            colors = CardDefaults.cardColors(containerColor = if (isLapangan) SkySoft else FreshBackground),
                            border = BorderStroke(if (isLapangan) 2.dp else 1.dp, if (isLapangan) SkyAccent else BorderLight),
                            shape = RoundedCornerShape(14.dp),
                            modifier = Modifier.fillMaxWidth().clickable { isLapangan = true }
                        ) {
                            Row(modifier = Modifier.padding(14.dp), horizontalArrangement = Arrangement.spacedBy(10.dp), verticalAlignment = Alignment.CenterVertically) {
                                RadioButton(selected = isLapangan, onClick = { isLapangan = true })
                                Column {
                                    Text("Kegiatan Lapangan (Perjadin)", fontWeight = FontWeight.Bold, fontSize = 13.sp, color = SlateDark)
                                    Text("Supervisi, pengawasan, atau kunjungan lapangan dengan geotag & Laporan Perjadin.", fontSize = 11.sp, color = SlateMuted)
                                }
                            }
                        }

                        Card(
                            colors = CardDefaults.cardColors(containerColor = if (!isLapangan) EmeraldSoft else FreshBackground),
                            border = BorderStroke(if (!isLapangan) 2.dp else 1.dp, if (!isLapangan) EmeraldPrimary else BorderLight),
                            shape = RoundedCornerShape(14.dp),
                            modifier = Modifier.fillMaxWidth().clickable { isLapangan = false }
                        ) {
                            Row(modifier = Modifier.padding(14.dp), horizontalArrangement = Arrangement.spacedBy(10.dp), verticalAlignment = Alignment.CenterVertically) {
                                RadioButton(selected = !isLapangan, onClick = { isLapangan = false })
                                Column {
                                    Text("Kegiatan Kantor / Non-Lapangan", fontWeight = FontWeight.Bold, fontSize = 13.sp, color = SlateDark)
                                    Text("Pengolahan, pemeriksaan dokumen, entri data, atau administrasi kantor.", fontSize = 11.sp, color = SlateMuted)
                                }
                            }
                        }

                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.End) {
                            Button(
                                onClick = { step = 2 },
                                colors = ButtonDefaults.buttonColors(containerColor = EmeraldPrimary),
                                shape = RoundedCornerShape(12.dp)
                            ) {
                                Text("Lanjutkan", fontWeight = FontWeight.Bold)
                            }
                        }
                    }

                    2 -> {
                        DatePickerField(
                            label = "Tanggal Pelaksanaan",
                            value = tanggal,
                            onDateSelected = { tanggal = it }
                        )
                        val existingPj = recordedPerjadin.firstOrNull { it.tanggal == tanggal }
                        val existingPl = recordedPlanning.filter { it.tanggal == tanggal }
                        val hasExistingOnDate = if (isLapangan) existingPj != null else existingPl.isNotEmpty()

                        if (hasExistingOnDate) {
                            Card(
                                colors = CardDefaults.cardColors(containerColor = AmberSoft),
                                border = BorderStroke(1.dp, AmberWarn),
                                shape = RoundedCornerShape(12.dp),
                                modifier = Modifier.fillMaxWidth()
                            ) {
                                Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                                    Text("Sudah Ada Entri pada $tanggal", fontWeight = FontWeight.Bold, fontSize = 12.sp, color = SlateDark)
                                    Text(
                                        "Untuk 1 hari tidak dapat entri kegiatan baru lagi. Anda hanya dapat mengedit entri yang sudah ada.",
                                        fontSize = 11.sp,
                                        color = SlateMuted
                                    )
                                }
                            }
                        } else {
                            Text("Pilih tanggal pada kalender untuk kegiatan yang akan dikerjakan.", fontSize = 11.sp, color = SlateMuted)
                        }

                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            OutlinedButton(onClick = { step = 1 }, shape = RoundedCornerShape(12.dp)) {
                                Text("Kembali")
                            }
                            if (hasExistingOnDate) {
                                Button(
                                    onClick = {
                                        val ids = if (isLapangan) {
                                            existingPj?.items?.map { it.penugasanId }?.filter { it > 0 } ?: emptyList()
                                        } else {
                                            existingPl.map { it.penugasanId }.filter { it > 0 }
                                        }
                                        onComplete(isLapangan, tanggal, ids)
                                    },
                                    colors = ButtonDefaults.buttonColors(containerColor = AmberWarn),
                                    shape = RoundedCornerShape(12.dp)
                                ) {
                                    Text("Edit Entri Tanggal Ini", fontWeight = FontWeight.Bold)
                                }
                            } else {
                                Button(
                                    onClick = { step = 3 },
                                    colors = ButtonDefaults.buttonColors(containerColor = EmeraldPrimary),
                                    shape = RoundedCornerShape(12.dp)
                                ) {
                                    Text("Lanjutkan", fontWeight = FontWeight.Bold)
                                }
                            }
                        }
                    }

                    else -> {
                        OutlinedTextField(
                            value = search,
                            onValueChange = { search = it },
                            label = { Text("Cari kegiatan atau wilayah...") },
                            singleLine = true,
                            modifier = Modifier.fillMaxWidth()
                        )
                        LazyRow(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                            items(listOf("semua" to "Semua", "aktif" to "Aktif", "mendatang" to "Mendatang", "selesai" to "Selesai")) { (k, lbl) ->
                                FilterChip(
                                    selected = filterKat == k,
                                    onClick = { filterKat = k },
                                    label = { Text(lbl, fontSize = 11.sp) }
                                )
                            }
                        }

                        val wizardTasks = tasks.filter { t ->
                            selectedIds.contains(t.id) || (
                                (filterKat == "semua" || t.kategori == filterKat) &&
                                    (search.isBlank() || t.namaKegiatan.contains(search, true) || t.masterKegiatan.contains(search, true) || t.kecamatan.contains(search, true))
                            )
                        }

                        LazyColumn(
                            modifier = Modifier.fillMaxWidth().heightIn(max = 260.dp),
                            verticalArrangement = Arrangement.spacedBy(6.dp)
                        ) {
                            items(wizardTasks, key = { it.id }) { t ->
                                val isChk = selectedIds.contains(t.id)
                                Card(
                                    colors = CardDefaults.cardColors(containerColor = if (isChk) EmeraldSoft else FreshBackground),
                                    border = BorderStroke(1.dp, if (isChk) EmeraldPrimary else BorderLight),
                                    shape = RoundedCornerShape(12.dp),
                                    modifier = Modifier.fillMaxWidth().clickable {
                                        if (isChk) selectedIds.remove(t.id) else selectedIds.add(t.id)
                                    }
                                ) {
                                    Row(
                                        modifier = Modifier.padding(10.dp),
                                        verticalAlignment = Alignment.CenterVertically,
                                        horizontalArrangement = Arrangement.spacedBy(8.dp)
                                    ) {
                                        Checkbox(checked = isChk, onCheckedChange = {
                                            if (it) selectedIds.add(t.id) else selectedIds.remove(t.id)
                                        })
                                        Column(modifier = Modifier.weight(1f)) {
                                            Text(t.namaKegiatan, fontWeight = FontWeight.Bold, fontSize = 12.sp, color = SlateDark)
                                            Text("${t.masterKegiatan} • Kec. ${t.kecamatan}", fontSize = 10.sp, color = SlateMuted)
                                        }
                                    }
                                }
                            }
                        }

                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            OutlinedButton(onClick = { step = 2 }, shape = RoundedCornerShape(12.dp)) {
                                Text("Kembali")
                            }
                            Button(
                                onClick = { onComplete(isLapangan, tanggal, selectedIds.toList()) },
                                enabled = selectedIds.isNotEmpty(),
                                colors = ButtonDefaults.buttonColors(containerColor = EmeraldPrimary),
                                shape = RoundedCornerShape(12.dp)
                            ) {
                                Text("Lanjutkan (${selectedIds.size})", fontWeight = FontWeight.Bold)
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun KpiCard(title: String, value: String, fg: Color, bg: Color, modifier: Modifier = Modifier) {
    Card(
        colors = CardDefaults.cardColors(containerColor = CardWhite),
        shape = RoundedCornerShape(16.dp),
        border = BorderStroke(1.dp, BorderLight),
        modifier = modifier
    ) {
        Column(modifier = Modifier.padding(12.dp)) {
            Text(title, fontSize = 11.sp, color = SlateMuted, fontWeight = FontWeight.Medium)
            Spacer(Modifier.height(4.dp))
            Surface(color = bg, shape = RoundedCornerShape(8.dp)) {
                Text(
                    value,
                    fontSize = 18.sp,
                    fontWeight = FontWeight.Bold,
                    color = fg,
                    modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.dp)
                )
            }
        }
    }
}

class PlanDraftState(
    status: String = "Direncanakan",
    progres: String = "100",
    capaian: String = "",
    attachedPath: String? = null,
    geotagInfo: String = "",
    lokasiInfo: String = ""
) {
    var status by mutableStateOf(status)
    var progres by mutableStateOf(progres)
    var capaian by mutableStateOf(capaian)
    var attachedPath by mutableStateOf(attachedPath)
    var geotagInfo by mutableStateOf(geotagInfo)
    var lokasiInfo by mutableStateOf(lokasiInfo)
}

@Composable
fun PlanningTab(
    tasks: List<TaskItem>,
    recordedPlanning: List<RecordedPlanning> = emptyList(),
    initialTanggal: String = LocationHelper.todayDate(),
    initialSelectedIds: List<Int> = emptyList(),
    launchNonce: Int = 0,
    onSavePlanning: (Int, String, String, String, Int, String, String?) -> Unit
) {
    val context = LocalContext.current
    var tanggal by remember { mutableStateOf(initialTanggal) }
    var searchQuery by remember { mutableStateOf("") }
    var filterKategori by remember { mutableStateOf("semua") }
    val selectedIds = remember { mutableStateListOf<Int>() }
    val draftMap = remember { mutableStateMapOf<Int, PlanDraftState>() }
    var activePhotoTaskId by remember { mutableStateOf<Int?>(null) }
    var tempCameraFile by remember { mutableStateOf<File?>(null) }
    var reviewPhotoTaskId by remember { mutableStateOf<Int?>(null) }
    var errMsg by remember { mutableStateOf<String?>(null) }

    val existingOnDate = remember(recordedPlanning, tanggal) {
        recordedPlanning.filter { it.tanggal == tanggal }
    }
    val isEditModeDate = existingOnDate.isNotEmpty()

    LaunchedEffect(tanggal, existingOnDate.size) {
        if (existingOnDate.isNotEmpty()) {
            selectedIds.clear()
            existingOnDate.forEach { rp ->
                if (!selectedIds.contains(rp.penugasanId)) selectedIds.add(rp.penugasanId)
                draftMap[rp.penugasanId] = PlanDraftState(
                    status = rp.status,
                    progres = rp.progresPersen.toString(),
                    capaian = rp.capaian
                )
            }
        }
    }

    LaunchedEffect(launchNonce) {
        if (launchNonce > 0) {
            tanggal = initialTanggal
            val existingForInit = recordedPlanning.filter { it.tanggal == initialTanggal }
            if (existingForInit.isNotEmpty()) {
                selectedIds.clear()
                existingForInit.forEach { rp ->
                    if (!selectedIds.contains(rp.penugasanId)) selectedIds.add(rp.penugasanId)
                    draftMap[rp.penugasanId] = PlanDraftState(
                        status = rp.status,
                        progres = rp.progresPersen.toString(),
                        capaian = rp.capaian
                    )
                }
            } else if (initialSelectedIds.isNotEmpty()) {
                selectedIds.clear()
                selectedIds.addAll(initialSelectedIds)
                initialSelectedIds.forEach { tid ->
                    if (!draftMap.containsKey(tid)) draftMap[tid] = PlanDraftState()
                }
            }
        }
    }

    val cameraLauncher = rememberLauncherForActivityResult(ActivityResultContracts.TakePicture()) { ok ->
        val tid = activePhotoTaskId
        if (ok && tempCameraFile != null && tid != null) {
            val f = tempCameraFile!!
            val task = tasks.firstOrNull { it.id == tid }
            val loc = LocationHelper.getBestLocationPoint(context)
            val kegName = task?.let { "${it.masterKegiatan} - ${it.namaKegiatan}" } ?: "Planning Kegiatan"
            val fallbackLok = task?.kecamatan?.takeIf { it.isNotBlank() }?.let { "Kec. $it, Kab. Wonosobo" } ?: "BPS Kab. Wonosobo"
            val lokName = SlsGeoLookup.resolveLocationText(context, loc?.lat, loc?.lng, fallbackLok)
            PhotoHelper.stampWatermark(
                file = f,
                namaKegiatan = kegName,
                lokasiText = lokName,
                lat = loc?.lat,
                lng = loc?.lng,
                accuracyMeters = loc?.accuracyMeters
            )
            val d = draftMap.getOrPut(tid) { PlanDraftState() }
            d.attachedPath = f.absolutePath
            d.lokasiInfo = lokName
            d.geotagInfo = LocationHelper.formatGeotag(loc?.lat, loc?.lng, loc?.accuracyMeters)
            reviewPhotoTaskId = tid
        }
    }

    if (reviewPhotoTaskId != null) {
        val tid = reviewPhotoTaskId!!
        val d = draftMap[tid]
        if (d?.attachedPath != null) {
            val task = tasks.firstOrNull { it.id == tid }
            val kegSub = task?.let { "${it.masterKegiatan} • ${it.namaKegiatan}" } ?: "Bukti Foto Planning"
            val fullSub = buildString {
                append(kegSub)
                if (d.lokasiInfo.isNotBlank()) append("\nLokasi: ${d.lokasiInfo}")
                if (d.geotagInfo.isNotBlank()) append("\nGeotag: ${d.geotagInfo}")
            }
            PhotoReviewDialog(
                filePath = d.attachedPath!!,
                subtitle = fullSub,
                onDismiss = { reviewPhotoTaskId = null },
                onRetake = {
                    reviewPhotoTaskId = null
                    activePhotoTaskId = tid
                    val f = LocationHelper.createPhotoFile(context, "plan_$tid")
                    tempCameraFile = f
                    val uri = FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", f)
                    cameraLauncher.launch(uri)
                },
                onDelete = {
                    d.attachedPath = null
                    d.geotagInfo = ""
                    d.lokasiInfo = ""
                    reviewPhotoTaskId = null
                }
            )
        } else {
            reviewPhotoTaskId = null
        }
    }

    val fileLauncher = rememberLauncherForActivityResult(ActivityResultContracts.GetContent()) { uri: Uri? ->
        val tid = activePhotoTaskId
        if (uri != null && tid != null) {
            val copied = LocationHelper.copyUriToInternalFile(context, uri, "plan_$tid")
            if (copied != null) {
                val d = draftMap.getOrPut(tid) { PlanDraftState() }
                d.attachedPath = copied.absolutePath
                d.lokasiInfo = ""
                d.geotagInfo = ""
            }
        }
    }

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        item {
            Text("Wizard Planning Kegiatan (Kantor)", fontSize = 17.sp, fontWeight = FontWeight.Bold, color = SlateDark)
            Text("Pilih tanggal, centang 1 atau lebih kegiatan, lalu isi status, capaian, & bukti.", fontSize = 12.sp, color = SlateMuted)
        }

        item {
            DatePickerField(
                label = "Tanggal Planning",
                value = tanggal,
                onDateSelected = { tanggal = it }
            )
            if (isEditModeDate) {
                Spacer(Modifier.height(8.dp))
                Card(
                    colors = CardDefaults.cardColors(containerColor = AmberSoft),
                    border = BorderStroke(1.dp, AmberWarn),
                    shape = RoundedCornerShape(12.dp),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Text(
                        "Mode Edit Aktif ($tanggal): Tanggal ini sudah memiliki entri. Tidak bisa menambah entri baru, silakan edit kegiatan yang sudah dientri.",
                        fontSize = 11.sp,
                        color = SlateDark,
                        modifier = Modifier.padding(12.dp)
                    )
                }
            }
        }

        item {
            Text("Pilih Kegiatan (bisa > 1):", fontWeight = FontWeight.Bold, fontSize = 13.sp, color = SlateDark)
            Spacer(Modifier.height(6.dp))
            OutlinedTextField(
                value = searchQuery,
                onValueChange = { searchQuery = it },
                label = { Text("Cari kegiatan...") },
                singleLine = true,
                modifier = Modifier.fillMaxWidth()
            )
            Spacer(Modifier.height(6.dp))
            Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                listOf("semua" to "Semua", "aktif" to "Aktif", "mendatang" to "Mendatang", "selesai" to "Selesai").forEach { (k, lbl) ->
                    FilterChip(
                        selected = filterKategori == k,
                        onClick = { filterKategori = k },
                        label = { Text(lbl, fontSize = 11.sp) }
                    )
                }
            }
        }

        val filteredPlanTasks = tasks.filter { t ->
            selectedIds.contains(t.id) || (
                (filterKategori == "semua" || t.kategori == filterKategori) &&
                    (searchQuery.isBlank() || t.namaKegiatan.contains(searchQuery, true) || t.masterKegiatan.contains(searchQuery, true))
            )
        }

        items(filteredPlanTasks, key = { it.id }) { t ->
            val isSel = selectedIds.contains(t.id)
            val lockedNew = isEditModeDate && !isSel
            val d = draftMap.getOrPut(t.id) { PlanDraftState() }
            Card(
                colors = CardDefaults.cardColors(containerColor = if (isSel) EmeraldSoft.copy(alpha = 0.45f) else CardWhite),
                shape = RoundedCornerShape(14.dp),
                border = BorderStroke(1.dp, if (isSel) EmeraldPrimary else BorderLight),
                modifier = Modifier.fillMaxWidth()
            ) {
                Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .clickable(enabled = !lockedNew) {
                                if (isSel) selectedIds.remove(t.id) else selectedIds.add(t.id)
                                errMsg = null
                            },
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(10.dp)
                    ) {
                        Checkbox(
                            checked = isSel,
                            enabled = !lockedNew,
                            onCheckedChange = { chk ->
                                if (lockedNew) return@Checkbox
                                if (chk) {
                                    if (!selectedIds.contains(t.id)) selectedIds.add(t.id)
                                } else {
                                    selectedIds.remove(t.id)
                                }
                                errMsg = null
                            }
                        )
                        Column(modifier = Modifier.weight(1f)) {
                            Text(t.namaKegiatan, fontWeight = FontWeight.Bold, fontSize = 13.sp, color = SlateDark)
                            Text("${t.masterKegiatan} • Deadline: ${t.deadline}", fontSize = 11.sp, color = SlateMuted)
                        }
                    }

                    if (isSel) {
                        Column(
                            modifier = Modifier
                                .fillMaxWidth()
                                .clip(RoundedCornerShape(12.dp))
                                .background(CardWhite)
                                .padding(12.dp),
                            verticalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                                listOf("Direncanakan", "Berjalan", "Selesai").forEach { st ->
                                    FilterChip(
                                        selected = d.status == st,
                                        onClick = {
                                            d.status = st
                                            if (st == "Selesai") d.progres = "100"
                                        },
                                        label = { Text(st, fontSize = 11.sp) }
                                    )
                                }
                            }

                            OutlinedTextField(
                                value = d.progres,
                                onValueChange = { d.progres = it.filter { ch -> ch.isDigit() } },
                                label = { Text("Progres (%)") },
                                singleLine = true,
                                modifier = Modifier.fillMaxWidth()
                            )
                            OutlinedTextField(
                                value = d.capaian,
                                onValueChange = { d.capaian = it },
                                label = { Text("Capaian (Bahan KIPAPP)") },
                                modifier = Modifier.fillMaxWidth()
                            )

                            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                OutlinedButton(
                                    onClick = {
                                        activePhotoTaskId = t.id
                                        val f = LocationHelper.createPhotoFile(context, "plan_${t.id}")
                                        tempCameraFile = f
                                        val uri = FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", f)
                                        cameraLauncher.launch(uri)
                                    },
                                    modifier = Modifier.weight(1f)
                                ) {
                                    Icon(Icons.Default.CameraAlt, contentDescription = null, modifier = Modifier.size(16.dp))
                                    Spacer(Modifier.width(4.dp))
                                    Text("Kamera", fontSize = 12.sp)
                                }
                                OutlinedButton(
                                    onClick = {
                                        activePhotoTaskId = t.id
                                        fileLauncher.launch("*/*")
                                    },
                                    modifier = Modifier.weight(1f)
                                ) {
                                    Icon(Icons.Default.AttachFile, contentDescription = null, modifier = Modifier.size(16.dp))
                                    Spacer(Modifier.width(4.dp))
                                    Text("Pilih File", fontSize = 12.sp)
                                }
                            }

                            if (d.attachedPath != null) {
                                val fileObj = File(d.attachedPath!!)
                                val isImg = fileObj.extension.lowercase() in listOf("jpg", "jpeg", "png", "webp")
                                val thumb = remember(d.attachedPath) {
                                    if (isImg) PhotoHelper.loadThumbnail(d.attachedPath!!, 700) else null
                                }
                                if (thumb != null) {
                                    Card(
                                        shape = RoundedCornerShape(12.dp),
                                        border = BorderStroke(1.dp, EmeraldPrimary),
                                        colors = CardDefaults.cardColors(containerColor = EmeraldSoft),
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .clickable { reviewPhotoTaskId = t.id }
                                    ) {
                                        Column(modifier = Modifier.padding(8.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                                            Image(
                                                bitmap = thumb.asImageBitmap(),
                                                contentDescription = "Review Foto Bukti",
                                                contentScale = ContentScale.Crop,
                                                modifier = Modifier
                                                    .fillMaxWidth()
                                                    .height(150.dp)
                                                    .clip(RoundedCornerShape(8.dp))
                                            )
                                            if (d.lokasiInfo.isNotBlank()) {
                                                Text("Lokasi: ${d.lokasiInfo}", fontSize = 11.sp, color = SlateDark, fontWeight = FontWeight.Medium)
                                            }
                                            if (d.geotagInfo.isNotBlank()) {
                                                Text("Geotag: ${d.geotagInfo}", fontSize = 10.sp, color = SlateMuted)
                                            }
                                            Row(
                                                modifier = Modifier.fillMaxWidth(),
                                                horizontalArrangement = Arrangement.SpaceBetween,
                                                verticalAlignment = Alignment.CenterVertically
                                            ) {
                                                Text("Tap foto untuk review penuh", fontSize = 11.sp, color = EmeraldPrimary, fontWeight = FontWeight.SemiBold)
                                                TextButton(
                                                    onClick = { d.attachedPath = null; d.lokasiInfo = ""; d.geotagInfo = "" },
                                                    contentPadding = PaddingValues(horizontal = 8.dp, vertical = 0.dp)
                                                ) {
                                                    Text("Hapus", fontSize = 11.sp, color = RoseAlert)
                                                }
                                            }
                                        }
                                    }
                                } else {
                                    Text("Bukti terlampir: ${fileObj.name}", fontSize = 11.sp, color = EmeraldPrimary, fontWeight = FontWeight.SemiBold)
                                }
                            }
                        }
                    }
                }
            }
        }

        if (selectedIds.isNotEmpty()) {
            item {
                if (errMsg != null) {
                    Text(errMsg!!, color = RoseAlert, fontSize = 12.sp)
                    Spacer(Modifier.height(6.dp))
                }
                Button(
                    onClick = {
                        for (tid in selectedIds) {
                            val d = draftMap[tid] ?: PlanDraftState()
                            if (d.status == "Selesai" && d.attachedPath == null) {
                                val nm = tasks.firstOrNull { it.id == tid }?.namaKegiatan ?: "Tugas #$tid"
                                errMsg = "Kegiatan '$nm' berstatus Selesai wajib mengunggah bukti foto atau file!"
                                return@Button
                            }
                        }
                        errMsg = null
                        selectedIds.toList().forEach { tid ->
                            val task = tasks.firstOrNull { it.id == tid } ?: return@forEach
                            val d = draftMap[tid] ?: PlanDraftState()
                            onSavePlanning(
                                task.id,
                                task.namaKegiatan,
                                tanggal,
                                d.status,
                                d.progres.toIntOrNull()?.coerceIn(0, 100) ?: 0,
                                d.capaian,
                                d.attachedPath
                            )
                        }
                        selectedIds.clear()
                        draftMap.clear()
                    },
                    modifier = Modifier.fillMaxWidth().height(48.dp),
                    shape = RoundedCornerShape(14.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = EmeraldPrimary)
                ) {
                    Text("Simpan Planning (${selectedIds.size} Kegiatan)", fontWeight = FontWeight.Bold)
                }
            }
        }
    }
}

@Composable
fun PerjadinTab(
    tasks: List<TaskItem>,
    kecamatans: List<KecamatanItem>,
    desas: List<DesaItem>,
    recordedPerjadin: List<RecordedPerjadin> = emptyList(),
    initialTanggal: String = LocationHelper.todayDate(),
    initialSelectedIds: List<Int> = emptyList(),
    launchNonce: Int = 0,
    onSavePerjadin: (String, String, String) -> Unit
) {
    val context = LocalContext.current
    var step by remember { mutableIntStateOf(1) } // 1=Setup & Berangkat, 2=Kunjungan per Kegiatan, 3=Pulang & Ringkasan
    var tanggal by remember { mutableStateOf(initialTanggal) }

    val existingPerjadinOnDate = remember(recordedPerjadin, tanggal) {
        recordedPerjadin.firstOrNull { it.tanggal == tanggal }
    }

    var waktuBerangkat by remember { mutableStateOf("") }
    var latBerangkat by remember { mutableStateOf<Double?>(null) }
    var lngBerangkat by remember { mutableStateOf<Double?>(null) }
    var accBerangkat by remember { mutableStateOf<Float?>(null) }
    var lokBerangkat by remember { mutableStateOf("") }

    var waktuPulang by remember { mutableStateOf("") }
    var latPulang by remember { mutableStateOf<Double?>(null) }
    var lngPulang by remember { mutableStateOf<Double?>(null) }
    var accPulang by remember { mutableStateOf<Float?>(null) }
    var lokPulang by remember { mutableStateOf("") }

    val selectedIds = remember { mutableStateListOf<Int>() }

    LaunchedEffect(launchNonce) {
        if (launchNonce > 0) {
            tanggal = initialTanggal
            if (initialSelectedIds.isNotEmpty()) {
                selectedIds.clear()
                selectedIds.addAll(initialSelectedIds)
                step = 1
            }
        }
    }
    var searchPerjadin by remember { mutableStateOf("") }
    var filterPerjadin by remember { mutableStateOf("semua") }
    val draftItems = remember { mutableStateListOf<PerjadinItemDraft>() }
    val draftPhotos = remember { mutableStateListOf<PerjadinPhotoDraft>() }
    var activeIdx by remember { mutableIntStateOf(0) }

    var noSuratTugas by remember { mutableStateOf("") }
    var errorMsg by remember { mutableStateOf<String?>(null) }
    var tempPhotoFile by remember { mutableStateOf<File?>(null) }
    var reviewPhotoIdx by remember { mutableStateOf<Int?>(null) }

    val cameraLauncher = rememberLauncherForActivityResult(ActivityResultContracts.TakePicture()) { ok ->
        if (ok && tempPhotoFile != null) {
            val f = tempPhotoFile!!
            val loc = LocationHelper.getBestLocationPoint(context)
            val curItem = draftItems.getOrNull(activeIdx)
            val fallbackLok = curItem?.let {
                listOfNotNull(
                    it.desaTujuan.takeIf { d -> d.isNotBlank() }?.let { d -> "Desa/Kel $d" },
                    it.kecamatanTujuan.takeIf { k -> k.isNotBlank() }?.let { k -> "Kec. $k" }
                ).joinToString(", ")
            } ?: "Kab. Wonosobo"
            val lokStr = SlsGeoLookup.resolveLocationText(context, loc?.lat, loc?.lng, fallbackLok)

            if (curItem != null && loc != null) {
                curItem.lat = loc.lat
                curItem.lng = loc.lng
                curItem.accuracy = loc.accuracyMeters
                curItem.slsLokasi = lokStr
            }

            PhotoHelper.stampWatermark(
                file = f,
                namaKegiatan = curItem?.namaKegiatan ?: "Kegiatan Lapangan",
                lokasiText = lokStr,
                lat = loc?.lat,
                lng = loc?.lng,
                accuracyMeters = loc?.accuracyMeters
            )

            draftPhotos.add(
                PerjadinPhotoDraft(
                    filePath = f.absolutePath,
                    itemIndex = activeIdx,
                    lat = loc?.lat,
                    lng = loc?.lng,
                    accuracy = loc?.accuracyMeters,
                    slsLokasi = lokStr,
                    takenAt = LocationHelper.nowTimestamp(),
                    caption = curItem?.namaKegiatan ?: "Foto Lapangan"
                )
            )
            reviewPhotoIdx = draftPhotos.lastIndex
        }
    }

    if (reviewPhotoIdx != null) {
        val ph = draftPhotos.getOrNull(reviewPhotoIdx!!)
        if (ph != null) {
            val geotagStr = LocationHelper.formatGeotag(ph.lat, ph.lng, ph.accuracy)
            val lokLine = ph.slsLokasi.ifBlank { "-" }
            PhotoReviewDialog(
                filePath = ph.filePath,
                subtitle = "${ph.caption}\nLokasi: $lokLine\nGeotag: $geotagStr\nWaktu: ${ph.takenAt}",
                onDismiss = { reviewPhotoIdx = null },
                onRetake = {
                    val targetItemIdx = ph.itemIndex
                    draftPhotos.removeAt(reviewPhotoIdx!!)
                    reviewPhotoIdx = null
                    activeIdx = targetItemIdx
                    val f = LocationHelper.createPhotoFile(context, "pj_${targetItemIdx}")
                    tempPhotoFile = f
                    val uri = FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", f)
                    cameraLauncher.launch(uri)
                },
                onDelete = {
                    draftPhotos.removeAt(reviewPhotoIdx!!)
                    reviewPhotoIdx = null
                }
            )
        } else {
            reviewPhotoIdx = null
        }
    }

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        item {
            Text("Wizard Perjalanan Dinas Lapangan", fontSize = 17.sp, fontWeight = FontWeight.Bold, color = SlateDark)
            Text("Langkah $step dari 3 • Geotagging & Offline Mode Aktif", fontSize = 12.sp, color = SkyAccent, fontWeight = FontWeight.SemiBold)
        }

        if (step == 1) {
            item {
                DatePickerField(
                    label = "Tanggal Perjadin",
                    value = tanggal,
                    onDateSelected = { tanggal = it }
                )
                if (existingPerjadinOnDate != null) {
                    Spacer(Modifier.height(8.dp))
                    Card(
                        colors = CardDefaults.cardColors(containerColor = AmberSoft),
                        border = BorderStroke(1.dp, AmberWarn),
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            Text(
                                "Mode Edit Aktif ($tanggal)",
                                fontWeight = FontWeight.Bold,
                                fontSize = 12.sp,
                                color = SlateDark
                            )
                            Text(
                                "Tanggal ini sudah memiliki Laporan Perjadin (${existingPerjadinOnDate.items.size} kegiatan). Tidak bisa membuat entri baru; silakan edit laporan yang sudah ada.",
                                fontSize = 11.sp,
                                color = SlateMuted
                            )
                            Button(
                                onClick = {
                                    val loc = LocationHelper.getBestLocationPoint(context)
                                    waktuBerangkat = LocationHelper.nowTimestamp()
                                    latBerangkat = loc?.lat
                                    lngBerangkat = loc?.lng
                                    accBerangkat = loc?.accuracyMeters
                                    lokBerangkat = SlsGeoLookup.resolveLocationText(context, loc?.lat, loc?.lng, "Kab. Wonosobo")
                                    draftItems.clear()
                                    draftPhotos.clear()
                                    noSuratTugas = existingPerjadinOnDate.noSuratTugas
                                    existingPerjadinOnDate.items.forEach { it ->
                                        draftItems.add(
                                            PerjadinItemDraft(
                                                penugasanId = it.penugasanId,
                                                namaKegiatan = it.namaKegiatan,
                                                kecamatanTujuan = it.kecamatanTujuan,
                                                desaTujuan = it.desaTujuan,
                                                pejabatDitemui = it.pejabatDitemui,
                                                rincianKegiatan = it.rincianKegiatan,
                                                status = it.status,
                                                waktuMulai = LocationHelper.nowTimestamp(),
                                                waktuSelesai = "",
                                                lat = null,
                                                lng = null
                                            )
                                        )
                                    }
                                    if (draftItems.isNotEmpty()) {
                                        activeIdx = 0
                                        step = 2
                                    }
                                },
                                colors = ButtonDefaults.buttonColors(containerColor = AmberWarn),
                                shape = RoundedCornerShape(10.dp),
                                modifier = Modifier.fillMaxWidth()
                            ) {
                                Text("Edit Laporan Tanggal Ini", fontWeight = FontWeight.Bold, fontSize = 12.sp)
                            }
                        }
                    }
                }
            }

            item {
                Text("Pilih Kegiatan Lapangan (bisa > 1):", fontWeight = FontWeight.Bold, fontSize = 13.sp)
                Spacer(Modifier.height(6.dp))
                OutlinedTextField(
                    value = searchPerjadin,
                    onValueChange = { searchPerjadin = it },
                    label = { Text("Cari kegiatan atau wilayah...") },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth()
                )
                Spacer(Modifier.height(6.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                    listOf("semua" to "Semua", "aktif" to "Aktif", "mendatang" to "Mendatang", "selesai" to "Selesai").forEach { (k, lbl) ->
                        FilterChip(
                            selected = filterPerjadin == k,
                            onClick = { filterPerjadin = k },
                            label = { Text(lbl, fontSize = 11.sp) }
                        )
                    }
                }
            }

            val filteredPjTasks = tasks.filter { t ->
                selectedIds.contains(t.id) || (
                    (filterPerjadin == "semua" || t.kategori == filterPerjadin) &&
                        (searchPerjadin.isBlank() || t.namaKegiatan.contains(searchPerjadin, true) || t.masterKegiatan.contains(searchPerjadin, true) || t.kecamatan.contains(searchPerjadin, true))
                )
            }

            items(filteredPjTasks, key = { it.id }) { t ->
                val isChecked = selectedIds.contains(t.id)
                Card(
                    colors = CardDefaults.cardColors(containerColor = if (isChecked) SkySoft else CardWhite),
                    shape = RoundedCornerShape(14.dp),
                    border = BorderStroke(1.dp, if (isChecked) SkyAccent else BorderLight),
                    modifier = Modifier
                        .fillMaxWidth()
                        .clickable {
                            if (isChecked) selectedIds.remove(t.id) else selectedIds.add(t.id)
                        }
                ) {
                    Row(
                        modifier = Modifier.padding(12.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(10.dp)
                    ) {
                        Checkbox(checked = isChecked, onCheckedChange = {
                            if (it) selectedIds.add(t.id) else selectedIds.remove(t.id)
                        })
                        Column {
                            Text(t.namaKegiatan, fontWeight = FontWeight.Bold, fontSize = 13.sp)
                            Text("${t.masterKegiatan} • Kec. ${t.kecamatan}", fontSize = 11.sp, color = SlateMuted)
                        }
                    }
                }
            }

            if (existingPerjadinOnDate == null) {
                item {
                    if (errorMsg != null) Text(errorMsg!!, color = RoseAlert, fontSize = 12.sp)
                    Button(
                        onClick = {
                            if (selectedIds.isEmpty()) {
                                errorMsg = "Pilih minimal 1 kegiatan lapangan."
                                return@Button
                            }
                            errorMsg = null
                            val loc = LocationHelper.getBestLocationPoint(context)
                            waktuBerangkat = LocationHelper.nowTimestamp()
                            latBerangkat = loc?.lat
                            lngBerangkat = loc?.lng
                            accBerangkat = loc?.accuracyMeters
                            lokBerangkat = SlsGeoLookup.resolveLocationText(context, loc?.lat, loc?.lng, "Kab. Wonosobo")

                            draftItems.clear()
                            draftPhotos.clear()
                            noSuratTugas = ""
                            selectedIds.forEach { sid ->
                                val task = tasks.firstOrNull { it.id == sid }
                                if (task != null) {
                                    if (noSuratTugas.isBlank() && task.noSuratTugas.isNotBlank()) {
                                        noSuratTugas = task.noSuratTugas
                                    }
                                    val defKec = task.allocatedKecamatans.firstOrNull() ?: task.kecamatan
                                    val defDesa = task.allocatedDesasByKecamatan[defKec]?.firstOrNull()
                                        ?: task.allocatedDesas.firstOrNull()
                                        ?: ""
                                    draftItems.add(
                                        PerjadinItemDraft(
                                            penugasanId = task.id,
                                            namaKegiatan = "${task.masterKegiatan} - ${task.namaKegiatan}",
                                            kecamatanTujuan = defKec,
                                            desaTujuan = defDesa,
                                            pejabatDitemui = "",
                                            rincianKegiatan = "",
                                            status = "Berjalan",
                                            waktuMulai = LocationHelper.nowTimestamp(),
                                            waktuSelesai = "",
                                            lat = null,
                                            lng = null
                                        )
                                    )
                                }
                            }
                            activeIdx = 0
                            step = 2
                        },
                        modifier = Modifier.fillMaxWidth().height(48.dp),
                        shape = RoundedCornerShape(14.dp),
                        colors = ButtonDefaults.buttonColors(containerColor = EmeraldPrimary)
                    ) {
                        Icon(Icons.Default.DirectionsRun, contentDescription = null)
                        Spacer(Modifier.width(8.dp))
                        Text("Mulai Berangkat & Geotag", fontWeight = FontWeight.Bold)
                    }
                }
            }
        } else if (step == 2) {
            val cur = draftItems.getOrNull(activeIdx)
            if (cur != null) {
                item {
                    Card(
                        colors = CardDefaults.cardColors(containerColor = EmeraldSoft),
                        shape = RoundedCornerShape(14.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(2.dp)) {
                            Text("Berangkat: $waktuBerangkat", fontSize = 11.sp, fontWeight = FontWeight.Bold, color = EmeraldPrimary)
                            Text("Geotag Berangkat: ${LocationHelper.formatGeotag(latBerangkat, lngBerangkat, accBerangkat)}", fontSize = 11.sp, color = SlateMuted)
                            if (lokBerangkat.isNotBlank()) {
                                Text("Lokasi: $lokBerangkat", fontSize = 11.sp, color = SlateDark, fontWeight = FontWeight.Medium)
                            }
                        }
                    }
                }

                item {
                    Card(
                        colors = CardDefaults.cardColors(containerColor = CardWhite),
                        shape = RoundedCornerShape(16.dp),
                        border = BorderStroke(1.dp, BorderLight),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        val taskObj = tasks.firstOrNull { it.id == cur.penugasanId }
                        val allocKecs = taskObj?.allocatedKecamatans?.ifEmpty { listOf(cur.kecamatanTujuan).filter { it.isNotBlank() } } ?: emptyList()

                        var kecText by remember(activeIdx) { mutableStateOf(cur.kecamatanTujuan) }
                        var desaText by remember(activeIdx) { mutableStateOf(cur.desaTujuan) }
                        val allocDesas = taskObj?.allocatedDesasByKecamatan?.get(kecText)
                            ?: taskObj?.allocatedDesas
                            ?: emptyList()
                        var kecExpanded by remember(activeIdx) { mutableStateOf(false) }
                        var desaExpanded by remember(activeIdx) { mutableStateOf(false) }
                        var pejabatText by remember(activeIdx) { mutableStateOf(cur.pejabatDitemui) }
                        var rincianText by remember(activeIdx) { mutableStateOf(cur.rincianKegiatan) }
                        var statusItem by remember(activeIdx) { mutableStateOf(cur.status) }

                        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                            Text("Kegiatan ${activeIdx + 1} dari ${draftItems.size}", fontSize = 11.sp, fontWeight = FontWeight.Bold, color = SkyAccent)
                            Text(cur.namaKegiatan, fontSize = 15.sp, fontWeight = FontWeight.Bold, color = SlateDark)
                            if (noSuratTugas.isNotBlank()) {
                                Text("No. Surat Tugas: $noSuratTugas", fontSize = 11.sp, color = EmeraldPrimary, fontWeight = FontWeight.SemiBold)
                            }

                            @OptIn(ExperimentalMaterial3Api::class)
                            ExposedDropdownMenuBox(
                                expanded = kecExpanded,
                                onExpandedChange = { kecExpanded = !kecExpanded }
                            ) {
                                OutlinedTextField(
                                    value = kecText.ifBlank { "Belum ada alokasi kecamatan" },
                                    onValueChange = {},
                                    readOnly = true,
                                    label = { Text("Kecamatan Tujuan (Sesuai Alokasi)") },
                                    trailingIcon = { ExposedDropdownMenuDefaults.TrailingIcon(expanded = kecExpanded) },
                                    modifier = Modifier.menuAnchor().fillMaxWidth()
                                )
                                ExposedDropdownMenu(
                                    expanded = kecExpanded,
                                    onDismissRequest = { kecExpanded = false }
                                ) {
                                    allocKecs.forEach { kOpt ->
                                        DropdownMenuItem(
                                            text = { Text(kOpt) },
                                            onClick = {
                                                kecText = kOpt
                                                cur.kecamatanTujuan = kOpt
                                                val nextDesas = taskObj?.allocatedDesasByKecamatan?.get(kOpt) ?: emptyList()
                                                val firstDesa = nextDesas.firstOrNull() ?: ""
                                                desaText = firstDesa
                                                cur.desaTujuan = firstDesa
                                                kecExpanded = false
                                            }
                                        )
                                    }
                                }
                            }

                            @OptIn(ExperimentalMaterial3Api::class)
                            ExposedDropdownMenuBox(
                                expanded = desaExpanded,
                                onExpandedChange = { desaExpanded = !desaExpanded }
                            ) {
                                OutlinedTextField(
                                    value = desaText.ifBlank { if (allocDesas.isEmpty()) "Tidak ada desa dialokasikan" else "Pilih Desa" },
                                    onValueChange = {},
                                    readOnly = true,
                                    label = { Text("Desa / Kel Tujuan (Sesuai Alokasi)") },
                                    trailingIcon = { ExposedDropdownMenuDefaults.TrailingIcon(expanded = desaExpanded) },
                                    modifier = Modifier.menuAnchor().fillMaxWidth()
                                )
                                ExposedDropdownMenu(
                                    expanded = desaExpanded,
                                    onDismissRequest = { desaExpanded = false }
                                ) {
                                    allocDesas.forEach { dOpt ->
                                        DropdownMenuItem(
                                            text = { Text(dOpt) },
                                            onClick = {
                                                desaText = dOpt
                                                cur.desaTujuan = dOpt
                                                desaExpanded = false
                                            }
                                        )
                                    }
                                }
                            }
                            OutlinedTextField(
                                value = pejabatText,
                                onValueChange = { pejabatText = it; cur.pejabatDitemui = it },
                                label = { Text("Pejabat / Responden Ditemui") },
                                modifier = Modifier.fillMaxWidth()
                            )
                            OutlinedTextField(
                                value = rincianText,
                                onValueChange = { rincianText = it; cur.rincianKegiatan = it },
                                label = { Text("Rincian Kegiatan di Lokasi") },
                                modifier = Modifier.fillMaxWidth(),
                                minLines = 2
                            )

                            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                listOf("Berjalan", "Selesai").forEach { st ->
                                    FilterChip(
                                        selected = statusItem == st,
                                        onClick = { statusItem = st; cur.status = st },
                                        label = { Text(st) }
                                    )
                                }
                            }

                            Button(
                                onClick = {
                                    val f = LocationHelper.createPhotoFile(context, "pj_${activeIdx}")
                                    tempPhotoFile = f
                                    val uri = FileProvider.getUriForFile(context, "${context.packageName}.fileprovider", f)
                                    cameraLauncher.launch(uri)
                                },
                                colors = ButtonDefaults.buttonColors(containerColor = SkyAccent),
                                modifier = Modifier.fillMaxWidth(),
                                shape = RoundedCornerShape(12.dp)
                            ) {
                                Icon(Icons.Default.CameraAlt, contentDescription = null)
                                Spacer(Modifier.width(8.dp))
                                Text("Foto Kunjungan + Geotag Lokasi", fontWeight = FontWeight.Bold)
                            }

                            val itemPhotos = draftPhotos.count { it.itemIndex == activeIdx }
                            val geotagDisp = LocationHelper.formatGeotag(cur.lat, cur.lng, cur.accuracy)
                            Text(
                                "Foto kegiatan ini: $itemPhotos (Total foto hari ini: ${draftPhotos.size})",
                                fontSize = 11.sp,
                                color = EmeraldPrimary,
                                fontWeight = FontWeight.SemiBold
                            )
                            Text(
                                "Geotag: $geotagDisp",
                                fontSize = 11.sp,
                                color = SlateMuted
                            )
                            if (cur.slsLokasi.isNotBlank()) {
                                Text(
                                    "Lokasi Geotag: ${cur.slsLokasi}",
                                    fontSize = 11.sp,
                                    color = SlateDark,
                                    fontWeight = FontWeight.Medium
                                )
                            }

                            val currentItemPhotosWithIdx = draftPhotos.mapIndexedNotNull { idx, p ->
                                if (p.itemIndex == activeIdx) idx to p else null
                            }
                            if (currentItemPhotosWithIdx.isNotEmpty()) {
                                LazyRow(
                                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                                    modifier = Modifier.fillMaxWidth()
                                ) {
                                    itemsIndexed(currentItemPhotosWithIdx) { _, (origIdx, ph) ->
                                        val bmp = remember(ph.filePath) { PhotoHelper.loadThumbnail(ph.filePath, 400) }
                                        Box(
                                            modifier = Modifier
                                                .size(92.dp)
                                                .clip(RoundedCornerShape(10.dp))
                                                .background(BorderLight)
                                                .clickable { reviewPhotoIdx = origIdx }
                                        ) {
                                            if (bmp != null) {
                                                Image(
                                                    bitmap = bmp.asImageBitmap(),
                                                    contentDescription = "Review Foto",
                                                    contentScale = ContentScale.Crop,
                                                    modifier = Modifier.fillMaxSize()
                                                )
                                            }
                                        }
                                    }
                                }
                            }

                            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                if (activeIdx < draftItems.lastIndex) {
                                    Button(
                                        onClick = {
                                            cur.waktuSelesai = LocationHelper.nowTimestamp()
                                            cur.status = "Selesai"
                                            activeIdx++
                                            draftItems[activeIdx].waktuMulai = LocationHelper.nowTimestamp()
                                        },
                                        modifier = Modifier.weight(1f),
                                        shape = RoundedCornerShape(12.dp)
                                    ) {
                                        Text("Lanjut Kegiatan Berikutnya", fontSize = 12.sp, fontWeight = FontWeight.Bold)
                                    }
                                } else {
                                    Button(
                                        onClick = {
                                            cur.waktuSelesai = LocationHelper.nowTimestamp()
                                            cur.status = "Selesai"
                                            val loc = LocationHelper.getBestLocationPoint(context)
                                            waktuPulang = LocationHelper.nowTimestamp()
                                            latPulang = loc?.lat
                                            lngPulang = loc?.lng
                                            accPulang = loc?.accuracyMeters
                                            lokPulang = SlsGeoLookup.resolveLocationText(context, loc?.lat, loc?.lng, "Kab. Wonosobo")
                                            step = 3
                                        },
                                        colors = ButtonDefaults.buttonColors(containerColor = EmeraldPrimary),
                                        modifier = Modifier.weight(1f),
                                        shape = RoundedCornerShape(12.dp)
                                    ) {
                                        Icon(Icons.Default.Home, contentDescription = null, modifier = Modifier.size(16.dp))
                                        Spacer(Modifier.width(6.dp))
                                        Text("Kembali ke Kantor", fontWeight = FontWeight.Bold)
                                    }
                                }
                            }
                        }
                    }
                }
            }
        } else {
            item {
                Card(
                    colors = CardDefaults.cardColors(containerColor = CardWhite),
                    shape = RoundedCornerShape(16.dp),
                    border = BorderStroke(1.dp, BorderLight),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text("Rekap Perjalanan Dinas", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                        Text("Berangkat: $waktuBerangkat • ${LocationHelper.formatGeotag(latBerangkat, lngBerangkat, accBerangkat)}", fontSize = 12.sp, color = SlateMuted)
                        if (lokBerangkat.isNotBlank()) {
                            Text("Lokasi Berangkat: $lokBerangkat", fontSize = 11.sp, color = SlateDark)
                        }
                        Text("Pulang: $waktuPulang • ${LocationHelper.formatGeotag(latPulang, lngPulang, accPulang)}", fontSize = 12.sp, color = EmeraldPrimary, fontWeight = FontWeight.SemiBold)
                        if (lokPulang.isNotBlank()) {
                            Text("Lokasi Pulang: $lokPulang", fontSize = 11.sp, color = SlateDark)
                        }
                        Text("Total Kegiatan: ${draftItems.size} • Total Foto: ${draftPhotos.size} (min 2)", fontSize = 12.sp)

                        if (draftPhotos.isNotEmpty()) {
                            Text("Review Foto Bukti (Tap untuk perbesar/hapus):", fontSize = 11.sp, color = SlateMuted)
                            LazyRow(
                                horizontalArrangement = Arrangement.spacedBy(8.dp),
                                modifier = Modifier.fillMaxWidth()
                            ) {
                                itemsIndexed(draftPhotos) { idx, ph ->
                                    val bmp = remember(ph.filePath) { PhotoHelper.loadThumbnail(ph.filePath, 400) }
                                    Box(
                                        modifier = Modifier
                                            .size(86.dp)
                                            .clip(RoundedCornerShape(10.dp))
                                            .background(BorderLight)
                                            .clickable { reviewPhotoIdx = idx }
                                    ) {
                                        if (bmp != null) {
                                            Image(
                                                bitmap = bmp.asImageBitmap(),
                                                contentDescription = "Foto ${idx + 1}",
                                                contentScale = ContentScale.Crop,
                                                modifier = Modifier.fillMaxSize()
                                            )
                                        }
                                    }
                                }
                            }
                        }

                        if (errorMsg != null) Text(errorMsg!!, color = RoseAlert, fontSize = 12.sp)

                        Button(
                            onClick = {
                                if (draftPhotos.size < 2) {
                                    errorMsg = "Minimal 2 foto bukti kegiatan wajib diambil sebelum menyelesaikan laporan."
                                    return@Button
                                }
                                errorMsg = null

                                val itemsArr = JSONArray()
                                draftItems.forEach { d ->
                                    itemsArr.put(JSONObject().apply {
                                        put("penugasan_id", d.penugasanId)
                                        put("nama_kegiatan", d.namaKegiatan)
                                        put("kecamatan_tujuan", d.kecamatanTujuan)
                                        put("desa_tujuan", d.desaTujuan)
                                        put("pejabat_ditemui", d.pejabatDitemui)
                                        put("rincian_kegiatan", d.rincianKegiatan)
                                        put("status", d.status)
                                        put("waktu_mulai", d.waktuMulai)
                                        put("waktu_selesai", d.waktuSelesai)
                                        if (d.lat != null) put("lat", d.lat)
                                        if (d.lng != null) put("lng", d.lng)
                                    })
                                }

                                val fotosMetaArr = JSONArray()
                                val filesArr = JSONArray()
                                draftPhotos.forEach { ph ->
                                    filesArr.put(ph.filePath)
                                    fotosMetaArr.put(JSONObject().apply {
                                        put("item_index", ph.itemIndex)
                                        if (ph.lat != null) put("lat", ph.lat)
                                        if (ph.lng != null) put("lng", ph.lng)
                                        put("taken_at", ph.takenAt)
                                        put("caption", ph.caption)
                                    })
                                }

                                val payload = JSONObject().apply {
                                    put("tanggal", tanggal)
                                    put("no_surat_tugas", noSuratTugas)
                                    put("waktu_berangkat", waktuBerangkat)
                                    if (latBerangkat != null) put("lat_berangkat", latBerangkat)
                                    if (lngBerangkat != null) put("lng_berangkat", lngBerangkat)
                                    put("waktu_pulang", waktuPulang)
                                    if (latPulang != null) put("lat_pulang", latPulang)
                                    if (lngPulang != null) put("lng_pulang", lngPulang)
                                    put("status", "Selesai")
                                    put("items_json", itemsArr.toString())
                                    put("fotos_meta_json", fotosMetaArr.toString())
                                }.toString()

                                onSavePerjadin(payload, filesArr.toString(), "Perjadin $tanggal (${draftItems.size} keg)")
                                step = 1
                                selectedIds.clear()
                                draftItems.clear()
                                draftPhotos.clear()
                            },
                            modifier = Modifier.fillMaxWidth().height(48.dp),
                            shape = RoundedCornerShape(14.dp),
                            colors = ButtonDefaults.buttonColors(containerColor = EmeraldPrimary)
                        ) {
                            Text("Simpan & Kirim Laporan Perjadin", fontWeight = FontWeight.Bold)
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun SyncTab(
    queueItems: List<PendingSyncItem>,
    serverUrl: String,
    isOnline: Boolean,
    onSyncAll: () -> Unit,
    onDeleteItem: (Long) -> Unit,
    onUpdateServerUrl: (String) -> Unit,
    onLogout: () -> Unit
) {
    var editUrl by remember { mutableStateOf(serverUrl) }

    LazyColumn(
        modifier = Modifier.fillMaxSize(),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp)
    ) {
        item {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Column {
                    Text("Antrean Offline & Sinkronisasi", fontSize = 17.sp, fontWeight = FontWeight.Bold, color = SlateDark)
                    Text("Data tetap aman saat tanpa sinyal di lapangan", fontSize = 12.sp, color = SlateMuted)
                }
                Button(onClick = onSyncAll, enabled = isOnline, shape = RoundedCornerShape(12.dp)) {
                    Icon(Icons.Default.Sync, contentDescription = null, modifier = Modifier.size(16.dp))
                    Spacer(Modifier.width(4.dp))
                    Text("Sync", fontSize = 12.sp)
                }
            }
        }

        items(queueItems, key = { it.id }) { q ->
            Card(
                colors = CardDefaults.cardColors(containerColor = CardWhite),
                shape = RoundedCornerShape(14.dp),
                border = BorderStroke(1.dp, BorderLight),
                modifier = Modifier.fillMaxWidth()
            ) {
                Row(
                    modifier = Modifier.padding(12.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.SpaceBetween
                ) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text(q.title, fontWeight = FontWeight.Bold, fontSize = 13.sp)
                        Text("${q.createdAt} • Status: ${q.status.uppercase()}", fontSize = 11.sp, color = SlateMuted)
                        if (!q.errorMsg.isNullOrEmpty()) {
                            Text(q.errorMsg, fontSize = 11.sp, color = RoseAlert)
                        }
                    }
                    IconButton(onClick = { onDeleteItem(q.id) }) {
                        Icon(Icons.Default.Delete, contentDescription = "Hapus", tint = RoseAlert)
                    }
                }
            }
        }

        item {
            Card(
                colors = CardDefaults.cardColors(containerColor = CardWhite),
                shape = RoundedCornerShape(16.dp),
                border = BorderStroke(1.dp, BorderLight),
                modifier = Modifier.fillMaxWidth()
            ) {
                Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Text("Pengaturan Server", fontWeight = FontWeight.Bold, fontSize = 14.sp)
                    OutlinedTextField(
                        value = editUrl,
                        onValueChange = { editUrl = it },
                        label = { Text("URL Server OPTIMA") },
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        Button(onClick = { onUpdateServerUrl(editUrl.trim()) }, modifier = Modifier.weight(1f)) {
                            Text("Simpan URL")
                        }
                        OutlinedButton(onClick = onLogout, modifier = Modifier.weight(1f)) {
                            Text("Keluar Akun", color = RoseAlert)
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun DatePickerField(
    label: String,
    value: String,
    onDateSelected: (String) -> Unit
) {
    val context = LocalContext.current
    val openPicker = {
        val cal = Calendar.getInstance()
        runCatching {
            val parsed = SimpleDateFormat("yyyy-MM-dd", Locale.US).parse(value)
            if (parsed != null) cal.time = parsed
        }
        DatePickerDialog(
            context,
            { _, year, month, dayOfMonth ->
                val formatted = String.format(Locale.US, "%04d-%02d-%02d", year, month + 1, dayOfMonth)
                onDateSelected(formatted)
            },
            cal.get(Calendar.YEAR),
            cal.get(Calendar.MONTH),
            cal.get(Calendar.DAY_OF_MONTH)
        ).show()
    }

    val displayDate = remember(value) {
        runCatching {
            val parsed = SimpleDateFormat("yyyy-MM-dd", Locale.US).parse(value)
            if (parsed != null) {
                SimpleDateFormat("dd MMM yyyy", Locale("id", "ID")).format(parsed) + " ($value)"
            } else value
        }.getOrDefault(value)
    }

    Box(modifier = Modifier.fillMaxWidth()) {
        OutlinedTextField(
            value = displayDate,
            onValueChange = {},
            readOnly = true,
            label = { Text(label) },
            trailingIcon = {
                IconButton(onClick = openPicker) {
                    Icon(Icons.Default.CalendarMonth, contentDescription = "Pilih Tanggal", tint = EmeraldPrimary)
                }
            },
            singleLine = true,
            modifier = Modifier.fillMaxWidth()
        )
        Box(
            modifier = Modifier
                .matchParentSize()
                .clickable(onClick = openPicker)
        )
    }
}

@Composable
fun PhotoReviewDialog(
    filePath: String,
    subtitle: String,
    onDismiss: () -> Unit,
    onRetake: () -> Unit,
    onDelete: () -> Unit
) {
    val bitmap = remember(filePath) { PhotoHelper.loadThumbnail(filePath, 1400) }
    Dialog(onDismissRequest = onDismiss) {
        Card(
            shape = RoundedCornerShape(18.dp),
            colors = CardDefaults.cardColors(containerColor = CardWhite),
            modifier = Modifier.fillMaxWidth()
        ) {
            Column(
                modifier = Modifier.padding(14.dp),
                verticalArrangement = Arrangement.spacedBy(10.dp)
            ) {
                Text("Review Hasil Foto", fontWeight = FontWeight.Bold, fontSize = 15.sp, color = SlateDark)
                if (bitmap != null) {
                    Image(
                        bitmap = bitmap.asImageBitmap(),
                        contentDescription = "Preview Foto",
                        contentScale = ContentScale.Fit,
                        modifier = Modifier
                            .fillMaxWidth()
                            .heightIn(max = 380.dp)
                            .clip(RoundedCornerShape(12.dp))
                            .background(Color.Black)
                    )
                } else {
                    Box(
                        modifier = Modifier
                            .fillMaxWidth()
                            .height(180.dp)
                            .clip(RoundedCornerShape(12.dp))
                            .background(BorderLight),
                        contentAlignment = Alignment.Center
                    ) {
                        Text("Gagal memuat gambar", color = RoseAlert, fontSize = 12.sp)
                    }
                }
                Text(subtitle, fontSize = 11.sp, color = SlateMuted)
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    OutlinedButton(
                        onClick = onDelete,
                        modifier = Modifier.weight(1f),
                        contentPadding = PaddingValues(horizontal = 6.dp, vertical = 8.dp)
                    ) {
                        Text("Hapus", fontSize = 11.sp, color = RoseAlert)
                    }
                    OutlinedButton(
                        onClick = onRetake,
                        modifier = Modifier.weight(1f),
                        contentPadding = PaddingValues(horizontal = 6.dp, vertical = 8.dp)
                    ) {
                        Text("Foto Ulang", fontSize = 11.sp)
                    }
                    Button(
                        onClick = onDismiss,
                        colors = ButtonDefaults.buttonColors(containerColor = EmeraldPrimary),
                        modifier = Modifier.weight(1f),
                        contentPadding = PaddingValues(horizontal = 6.dp, vertical = 8.dp)
                    ) {
                        Text("Gunakan", fontSize = 11.sp, fontWeight = FontWeight.Bold)
                    }
                }
            }
        }
    }
}
