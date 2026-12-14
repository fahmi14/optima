<div
    x-data="chatWidget()"
    x-init="init()"
    @open-chat.window="openWindow()"
>
    <!-- Right-Edge Floating Toggle Pill (when drawer closed) -->
    <div x-show="!isOpen" class="fixed bottom-5 right-5 z-40 flex flex-col items-end gap-2">
        <button
            type="button"
            x-show="pendingSenders.length > 0"
            x-cloak
            @click="openFirstPending()"
            class="inline-flex items-center gap-2 px-3.5 py-2 bg-amber-50 hover:bg-amber-100 border border-amber-300 text-amber-900 text-[11px] font-bold rounded-2xl shadow-lg transition cursor-pointer max-w-[280px]"
            title="Klik untuk membuka pesan yang belum dibalas"
        >
            <span class="w-2 h-2 rounded-full bg-rose-500 animate-ping shrink-0"></span>
            <span class="truncate" x-text="'Pesan dari ' + pendingSenders.map(p => p.name).join(', ')"></span>
        </button>

        <button
            type="button"
            @click="openWindow()"
            class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-800 text-xs font-bold rounded-full shadow-lg transition cursor-pointer"
        >
            <span class="w-6 h-6 rounded-full bg-orange-500 text-white flex items-center justify-center">
                <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
            </span>
            <span>Chat</span>
            <span
                x-show="totalUnread > 0 || pendingSenders.length > 0"
                x-text="(totalUnread || pendingSenders.length) > 99 ? '99+' : (totalUnread || pendingSenders.length)"
                class="px-1.5 py-0.5 text-[10px] font-bold bg-rose-500 text-white rounded-full"
            ></span>
        </button>
    </div>

    <!-- Right-Side Docked Chat Drawer (Shopee-style) -->
    <aside
        x-show="isOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="fixed inset-y-0 right-0 z-50 w-full sm:w-[360px] bg-white border-l border-slate-200 shadow-2xl flex flex-col"
    >
        <!-- LIST VIEW -->
        <div x-show="activeRoom === null" class="flex-1 flex flex-col min-h-0">
            <!-- Top Header -->
            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="text-base font-bold text-orange-600 tracking-tight">Chat</span>
                    <select x-model="filterCategory" class="text-xs font-medium bg-white border border-slate-200 rounded-lg px-2 py-1 text-slate-700 focus:outline-none">
                        <option value="all">Semua Chat</option>
                        <option value="general">Chat General</option>
                        <option value="team">Grup Tim Kerja</option>
                        <option value="private">Chat Privat</option>
                    </select>
                </div>
                <button
                    type="button"
                    @click="isOpen = false"
                    class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg cursor-pointer"
                    title="Tutup panel chat"
                >
                    <i data-lucide="chevrons-right" class="w-4 h-4"></i>
                </button>
            </div>

            <!-- Search Bar -->
            <div class="px-4 py-2.5 shrink-0">
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
                        <i data-lucide="search" class="w-3.5 h-3.5"></i>
                    </span>
                    <input
                        type="text"
                        x-model="userSearch"
                        @input.debounce.300ms="fetchUsers()"
                        placeholder="Cari nama untuk chat baru..."
                        class="w-full pl-8 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-700 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-orange-400"
                    >
                </div>
            </div>

            <!-- Tabs: Chat Hari Ini | Semua Chat -->
            <div class="grid grid-cols-2 border-b border-slate-200 text-xs font-semibold shrink-0">
                <button
                    type="button"
                    @click="timeTab = 'today'"
                    :class="timeTab === 'today' ? 'text-orange-600 border-b-2 border-orange-500' : 'text-slate-600 hover:text-slate-900'"
                    class="py-2.5 text-center transition cursor-pointer"
                >
                    Chat Hari Ini
                </button>
                <button
                    type="button"
                    @click="timeTab = 'all'"
                    :class="timeTab === 'all' ? 'text-orange-600 border-b-2 border-orange-500' : 'text-slate-600 hover:text-slate-900'"
                    class="py-2.5 text-center transition cursor-pointer"
                >
                    Semua Chat
                </button>
            </div>

            <!-- Sub-filter: Semua / Belum Dibaca -->
            <div class="px-4 py-2 border-b border-slate-100 flex items-center justify-between text-xs shrink-0">
                <select x-model="readFilter" class="text-xs font-medium text-slate-600 bg-transparent focus:outline-none cursor-pointer">
                    <option value="all">Semua</option>
                    <option value="unread">Belum Dibaca</option>
                </select>
                <span x-show="totalUnread > 0" class="text-[11px] font-semibold text-rose-600" x-text="totalUnread + ' belum dibaca'"></span>
            </div>

            <!-- Banner Notifikasi Pesan Belum Dibalas -->
            <div x-show="pendingSenders.length > 0" x-cloak class="px-4 py-2 bg-amber-50 border-b border-amber-200/80 space-y-1 shrink-0">
                <p class="text-[10px] font-bold text-amber-800 uppercase tracking-wider">Pesan Belum Dibalas:</p>
                <div class="flex flex-wrap gap-1">
                    <template x-for="p in pendingSenders" :key="'pend-' + p.id">
                        <button
                            type="button"
                            @click="openPendingUser(p)"
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-white border border-amber-300 text-[10px] font-bold text-amber-900 hover:bg-amber-100 cursor-pointer"
                        >
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                            <span x-text="p.name"></span>
                        </button>
                    </template>
                </div>
            </div>

            <!-- Conversation List -->
            <div class="flex-1 overflow-y-auto divide-y divide-slate-100">
                <!-- Pinned # General Channel -->
                <button
                    type="button"
                    x-show="showGeneralRow()"
                    @click="openGeneral()"
                    class="w-full px-4 py-3 flex items-center gap-3 hover:bg-orange-50/40 text-left transition cursor-pointer"
                >
                    <div class="w-10 h-10 rounded-full bg-orange-100 text-orange-600 flex items-center justify-center font-bold text-sm shrink-0">
                        #
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-slate-800 truncate">General (Semua Tim)</p>
                            <span class="text-[10px] text-slate-400 shrink-0" x-text="generalInfo.last_time"></span>
                        </div>
                        <p class="text-[11px] text-slate-500 truncate mt-0.5" x-text="generalInfo.last_message"></p>
                    </div>
                </button>

                <!-- Group Chat per Tim Kerja -->
                <template x-for="t in filteredTeams()" :key="'team-' + t.id">
                    <button
                        type="button"
                        @click="openTeam(t)"
                        class="w-full px-4 py-3 flex items-center gap-3 hover:bg-emerald-50/40 text-left transition cursor-pointer"
                    >
                        <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-[10px] shrink-0" x-text="t.kode.substring(0, 4)"></div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold text-slate-800 truncate" x-text="t.nama"></p>
                                <span class="text-[10px] text-slate-400 shrink-0" x-text="t.last_time"></span>
                            </div>
                            <p class="text-[11px] text-slate-500 truncate mt-0.5" x-text="t.last_message"></p>
                        </div>
                    </button>
                </template>

                <!-- Private Users -->
                <template x-for="u in filteredUsers()" :key="'user-' + u.id">
                    <button
                        type="button"
                        @click="openPrivate(u)"
                        class="w-full px-4 py-3 flex items-center gap-3 hover:bg-slate-50 text-left transition cursor-pointer"
                    >
                        <div class="w-10 h-10 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center font-bold text-xs shrink-0" x-text="u.name.substring(0, 2).toUpperCase()"></div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold text-slate-800 truncate" x-text="u.name"></p>
                                <span class="text-[10px] text-slate-400 shrink-0" x-text="u.last_time"></span>
                            </div>
                            <div class="flex items-center justify-between gap-2 mt-0.5">
                                <p class="text-[11px] text-slate-500 truncate" x-text="u.last_message"></p>
                                <div class="flex items-center gap-1 shrink-0">
                                    <span x-show="u.needs_reply" class="px-1.5 py-0.5 text-[9px] font-bold bg-amber-100 text-amber-800 border border-amber-200 rounded-full">Belum dibalas</span>
                                    <span x-show="u.unread > 0" x-text="u.unread" class="px-1.5 py-0.5 text-[10px] font-bold bg-orange-500 text-white rounded-full"></span>
                                </div>
                            </div>
                        </div>
                    </button>
                </template>

                <p x-show="!showGeneralRow() && filteredTeams().length === 0 && filteredUsers().length === 0" class="p-8 text-center text-xs text-slate-400">
                    Tidak ada percakapan yang cocok.
                </p>
            </div>
        </div>

        <!-- CONVERSATION VIEW -->
        <div x-show="activeRoom !== null" class="flex-1 flex flex-col min-h-0">
            <!-- Conversation Header -->
            <div class="px-4 py-3 border-b border-slate-200 bg-white flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button type="button" @click="backToList()" class="p-1 text-slate-500 hover:text-slate-900 rounded-lg hover:bg-slate-100 cursor-pointer" title="Kembali">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    </button>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-800 truncate" x-text="roomTitle()"></p>
                        <p class="text-[10px] text-slate-400 truncate" x-text="roomSubtitle()"></p>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <button
                        type="button"
                        x-show="activeRoom === 'private'"
                        @click="markAsDone()"
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[10px] font-bold transition cursor-pointer"
                        title="Tandai sudah dikerjakan agar notifikasi & suara berhenti"
                    >
                        <i data-lucide="check-circle-2" class="w-3.5 h-3.5"></i>
                        <span>Sudah Dikerjakan</span>
                    </button>
                    <button type="button" @click="isOpen = false" class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg cursor-pointer">
                        <i data-lucide="chevrons-right" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <!-- Messages -->
            <div x-ref="msgContainer" class="flex-1 overflow-y-auto p-3.5 space-y-2.5 bg-[#F8F9FA]">
                <template x-for="msg in messages" :key="msg.id">
                    <div :class="msg.is_mine ? 'flex justify-end' : 'flex justify-start'">
                        <div :class="msg.is_mine ? 'bg-orange-500 text-white rounded-2xl rounded-br-xs' : 'bg-white border border-slate-200 text-slate-700 rounded-2xl rounded-bl-xs'" class="max-w-[82%] px-3 py-2 shadow-2xs">
                            <div x-show="!msg.is_mine" class="text-[10px] font-bold text-slate-500 mb-0.5" x-text="msg.sender_name"></div>
                            <p class="text-xs whitespace-pre-wrap break-words" x-text="msg.message"></p>
                            <div :class="msg.is_mine ? 'text-orange-100' : 'text-slate-400'" class="text-[9px] text-right mt-1" x-text="msg.time"></div>
                        </div>
                    </div>
                </template>
                <p x-show="messages.length === 0" class="text-center text-xs text-slate-400 py-10">
                    Belum ada pesan. Mulai percakapan sekarang!
                </p>
            </div>

            <!-- Message Input -->
            <form @submit.prevent="sendMessage()" class="p-3 bg-white border-t border-slate-200 flex items-center gap-2 shrink-0">
                <input
                    type="text"
                    x-model="draft"
                    placeholder="Tulis pesan..."
                    required
                    class="flex-1 text-xs bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 focus:outline-none focus:bg-white focus:border-orange-400"
                >
                <button
                    type="submit"
                    :disabled="sending || !draft.trim()"
                    class="p-2 bg-orange-500 hover:bg-orange-600 disabled:opacity-50 text-white rounded-xl transition cursor-pointer shrink-0"
                    title="Kirim"
                >
                    <i data-lucide="send" class="w-4 h-4"></i>
                </button>
            </form>
        </div>
    </aside>
</div>

<script>
    function chatWidget() {
        return {
            isOpen: false,
            activeRoom: null, // null | 'general' | 'team' | 'private'
            timeTab: 'today', // 'today' | 'all'
            filterCategory: 'all', // 'all' | 'general' | 'team' | 'private'
            readFilter: 'all',     // 'all' | 'unread'
            userSearch: '',
            generalInfo: { last_message: 'Grup diskusi seluruh tim & mitra', last_time: '', is_today: false },
            teams: [],
            users: [],
            pendingSenders: [],
            lastKnownMsgId: 0,
            lastSoundAt: 0,
            audioCtx: null,
            selectedTeam: null,
            selectedUser: null,
            messages: [],
            draft: '',
            sending: false,
            totalUnread: 0,

            init() {
                const unlockAudio = () => {
                    if (!this.audioCtx) {
                        const Ctx = window.AudioContext || window.webkitAudioContext;
                        if (Ctx) this.audioCtx = new Ctx();
                    }
                    if (this.audioCtx && this.audioCtx.state === 'suspended') {
                        this.audioCtx.resume();
                    }
                };
                window.addEventListener('click', unlockAudio, { once: true });
                window.addEventListener('keydown', unlockAudio, { once: true });

                this.isFetchingUsers = false;

                setTimeout(() => {
                    if (!document.hidden) this.fetchUsers();
                }, 1800);

                let tick = 0;
                setInterval(() => {
                    if (document.hidden) return;
                    tick++;
                    if (this.isOpen) {
                        this.fetchUsers();
                        if (this.activeRoom !== null) {
                            this.fetchMessages(false);
                        }
                    } else if (tick % 4 === 0) {
                        // Saat chat tertutup, cek unread tiap ~20 detik agar tidak membebani halaman lain
                        this.fetchUsers();
                    }
                }, 5000);
            },

            playNotificationSound() {
                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    if (!this.audioCtx) this.audioCtx = new Ctx();
                    if (this.audioCtx.state === 'suspended') {
                        this.audioCtx.resume();
                    }
                    const now = this.audioCtx.currentTime;
                    const playTone = (freq, startOffset, duration) => {
                        const osc = this.audioCtx.createOscillator();
                        const gain = this.audioCtx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(freq, now + startOffset);
                        gain.gain.setValueAtTime(0.001, now + startOffset);
                        gain.gain.exponentialRampToValueAtTime(0.18, now + startOffset + 0.02);
                        gain.gain.exponentialRampToValueAtTime(0.001, now + startOffset + duration);
                        osc.connect(gain);
                        gain.connect(this.audioCtx.destination);
                        osc.start(now + startOffset);
                        osc.stop(now + startOffset + duration);
                    };
                    playTone(880, 0, 0.14);
                    playTone(1174.66, 0.15, 0.22);
                    this.lastSoundAt = Date.now();
                } catch (e) {}
            },

            openFirstPending() {
                if (this.pendingSenders.length === 0) {
                    this.openWindow();
                    return;
                }
                this.openPendingUser(this.pendingSenders[0]);
            },

            openPendingUser(p) {
                this.isOpen = true;
                const existing = this.users.find(u => u.id === p.id) || {
                    id: p.id,
                    name: p.name,
                    role_label: '',
                    unread: 0,
                    needs_reply: true
                };
                this.openPrivate(existing);
            },

            roomTitle() {
                if (this.activeRoom === 'general') return '# General (Semua Tim)';
                if (this.activeRoom === 'team') return this.selectedTeam?.nama || 'Grup Tim';
                return this.selectedUser?.name || '';
            },

            roomSubtitle() {
                if (this.activeRoom === 'general') return 'Grup diskusi seluruh pegawai & mitra';
                if (this.activeRoom === 'team') return 'Grup diskusi internal ' + (this.selectedTeam?.nama || '');
                return this.selectedUser?.role_label || '';
            },

            openWindow() {
                this.isOpen = true;
                this.fetchUsers();
                if (this.activeRoom !== null) {
                    this.fetchMessages(true);
                }
                this.$nextTick(() => lucide.createIcons());
            },

            openGeneral() {
                this.activeRoom = 'general';
                this.selectedTeam = null;
                this.selectedUser = null;
                this.fetchMessages(true);
                this.$nextTick(() => lucide.createIcons());
            },

            openTeam(team) {
                this.activeRoom = 'team';
                this.selectedTeam = team;
                this.selectedUser = null;
                this.fetchMessages(true);
                this.$nextTick(() => lucide.createIcons());
            },

            openPrivate(user) {
                this.activeRoom = 'private';
                this.selectedUser = user;
                this.selectedTeam = null;
                user.unread = 0;
                this.fetchMessages(true);
                this.$nextTick(() => lucide.createIcons());
            },

            backToList() {
                this.activeRoom = null;
                this.fetchUsers();
                this.$nextTick(() => lucide.createIcons());
            },

            showGeneralRow() {
                if (!['all', 'general'].includes(this.filterCategory)) return false;
                if (this.readFilter === 'unread') return false;
                if (this.timeTab === 'today' && !this.generalInfo.is_today) return false;
                const q = this.userSearch.toLowerCase().trim();
                if (q && !'general semua tim'.includes(q)) return false;
                return true;
            },

            filteredTeams() {
                if (!['all', 'team'].includes(this.filterCategory)) return [];
                if (this.readFilter === 'unread') return [];
                const q = this.userSearch.toLowerCase().trim();
                return this.teams.filter(t => {
                    if (this.timeTab === 'today' && !t.is_today) return false;
                    if (q && !t.nama.toLowerCase().includes(q) && !t.kode.toLowerCase().includes(q)) return false;
                    return true;
                });
            },

            filteredUsers() {
                if (!['all', 'private'].includes(this.filterCategory)) return [];
                const q = this.userSearch.toLowerCase().trim();
                return this.users.filter(u => {
                    if (!q && this.timeTab === 'today' && !u.is_today) return false;
                    if (this.readFilter === 'unread' && u.unread <= 0) return false;
                    if (q && !u.name.toLowerCase().includes(q) && !u.role_label.toLowerCase().includes(q)) return false;
                    return true;
                });
            },

            async fetchUsers() {
                if (this.isFetchingUsers) return;
                this.isFetchingUsers = true;
                try {
                    const q = this.userSearch.trim();
                    const url = '{{ route('chat.users') }}' + (q ? ('?search=' + encodeURIComponent(q)) : '');
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (data.general) this.generalInfo = data.general;
                    this.teams = data.teams || [];
                    this.users = data.users || [];
                    this.totalUnread = data.total_unread || 0;
                    this.pendingSenders = data.pending_senders || [];

                    const maxPendingMsgId = this.pendingSenders.reduce((m, p) => Math.max(m, Number(p.last_msg_id || 0)), 0);
                    if (maxPendingMsgId > this.lastKnownMsgId) {
                        if (this.lastKnownMsgId !== 0 || this.pendingSenders.length > 0) {
                            this.playNotificationSound();
                        }
                        this.lastKnownMsgId = maxPendingMsgId;
                    } else if (this.pendingSenders.length > 0 && (Date.now() - this.lastSoundAt) >= 16000) {
                        // Pengingat suara berkala selama masih ada pesan belum dibalas / belum selesai
                        this.playNotificationSound();
                    }
                } catch (e) {} finally {
                    this.isFetchingUsers = false;
                }
            },

            async markAsDone() {
                if (this.activeRoom !== 'private' || !this.selectedUser) return;
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                try {
                    const res = await fetch('{{ route('chat.resolve') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify({ partner_id: this.selectedUser.id }),
                    });
                    if (res.ok) {
                        this.selectedUser.needs_reply = false;
                        this.pendingSenders = this.pendingSenders.filter(p => p.id !== this.selectedUser.id);
                        this.fetchUsers();
                    }
                } catch (e) {}
            },

            async fetchMessages(scrollBottom = false) {
                let query = '';
                if (this.activeRoom === 'private' && this.selectedUser) {
                    query = '?receiver_id=' + this.selectedUser.id;
                } else if (this.activeRoom === 'team' && this.selectedTeam) {
                    query = '?tim_kerja_id=' + this.selectedTeam.id;
                }
                const url = '{{ route('chat.messages') }}' + query;
                try {
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    const prevCount = this.messages.length;
                    this.messages = data.messages || [];
                    if (scrollBottom || this.messages.length > prevCount) {
                        this.$nextTick(() => {
                            const el = this.$refs.msgContainer;
                            if (el) el.scrollTop = el.scrollHeight;
                        });
                    }
                } catch (e) {}
            },

            async sendMessage() {
                if (!this.draft.trim() || this.sending) return;
                this.sending = true;
                const receiverId = this.activeRoom === 'private' && this.selectedUser ? this.selectedUser.id : null;
                const timKerjaId = this.activeRoom === 'team' && this.selectedTeam ? this.selectedTeam.id : null;
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

                try {
                    const res = await fetch('{{ route('chat.store') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify({
                            message: this.draft,
                            receiver_id: receiverId,
                            tim_kerja_id: timKerjaId,
                        }),
                    });

                    if (res.ok) {
                        const data = await res.json();
                        this.messages.push(data.message);
                        this.draft = '';
                        this.fetchUsers();
                        this.$nextTick(() => {
                            const el = this.$refs.msgContainer;
                            if (el) el.scrollTop = el.scrollHeight;
                        });
                    }
                } finally {
                    this.sending = false;
                }
            },
        };
    }
</script>
