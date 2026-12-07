<!-- Modal Konfirmasi & Pemberitahuan Universal -->
<div
    x-data="confirmDialog()"
    x-cloak
    @open-confirm.window="open($event.detail)"
    @keydown.escape.window="if (isOpen) cancel()"
    x-show="isOpen"
    class="fixed inset-0 z-[100] overflow-y-auto"
    aria-labelledby="modal-title"
    role="dialog"
    aria-modal="true"
>
    <!-- Backdrop Blur -->
    <div
        x-show="isOpen"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-slate-900/45 backdrop-blur-xs transition-opacity"
        @click="cancel()"
    ></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div
            x-show="isOpen"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
            class="relative transform overflow-hidden rounded-3xl bg-white p-6 sm:p-7 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md border border-slate-200/90"
        >
            <div class="flex items-start gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl ring-4"
                    :class="{
                        'bg-rose-50 text-rose-600 ring-rose-50/60': type === 'danger',
                        'bg-amber-50 text-amber-600 ring-amber-50/60': type === 'warning',
                        'bg-emerald-50 text-emerald-600 ring-emerald-50/60': type === 'success',
                        'bg-indigo-50 text-indigo-600 ring-indigo-50/60': type === 'info'
                    }"
                >
                    <i data-lucide="alert-triangle" class="w-6 h-6" x-show="type === 'danger' || type === 'warning'"></i>
                    <i data-lucide="check-circle-2" class="w-6 h-6" x-show="type === 'success'"></i>
                    <i data-lucide="info" class="w-6 h-6" x-show="type === 'info'"></i>
                </div>
                <div class="flex-1 min-w-0 mt-0.5">
                    <h3 class="text-base font-bold text-slate-800 tracking-tight" id="modal-title" x-text="title"></h3>
                    <p class="text-xs text-slate-600 mt-1.5 leading-relaxed whitespace-pre-line break-words" x-text="message"></p>
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-4 border-t border-slate-100">
                <button
                    type="button"
                    x-show="!alertOnly"
                    @click="cancel()"
                    class="w-full sm:w-auto px-4 py-2.5 rounded-xl border border-slate-200/90 bg-white text-xs font-semibold text-slate-600 hover:bg-slate-50 hover:text-slate-800 transition cursor-pointer"
                    x-text="cancelText"
                ></button>
                <button
                    type="button"
                    @click="confirm()"
                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl text-xs font-semibold text-white shadow-2xs transition cursor-pointer"
                    :class="{
                        'bg-rose-600 hover:bg-rose-700': type === 'danger',
                        'bg-amber-600 hover:bg-amber-700': type === 'warning',
                        'bg-emerald-600 hover:bg-emerald-700': type === 'success',
                        'bg-slate-800 hover:bg-slate-900': type === 'info'
                    }"
                    x-text="confirmText"
                ></button>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDialog() {
    return {
        isOpen: false,
        alertOnly: false,
        title: 'Konfirmasi Tindakan',
        message: 'Apakah Anda yakin ingin melanjutkan?',
        confirmText: 'Lanjutkan',
        cancelText: 'Batal',
        type: 'danger',
        callback: null,

        open(options) {
            this.alertOnly = Boolean(options.alertOnly);
            this.title = options.title || (this.alertOnly ? 'Pemberitahuan' : 'Konfirmasi');
            this.message = options.message || '';
            this.confirmText = options.confirmText || (this.alertOnly ? 'Mengerti' : 'Ya, Lanjutkan');
            this.cancelText = options.cancelText || 'Batal';
            this.type = options.type || (this.alertOnly ? 'warning' : 'danger');
            this.callback = options.onConfirm || null;
            this.isOpen = true;
            this.$nextTick(() => { if (window.lucide) lucide.createIcons(); });
        },

        confirm() {
            this.isOpen = false;
            if (typeof this.callback === 'function') {
                this.callback();
            }
        },

        cancel() {
            this.isOpen = false;
        }
    }
}

window.optimaConfirm = function(event, message, title = 'Konfirmasi Tindakan', type = 'danger', confirmText = 'Ya, Lanjutkan') {
    event.preventDefault();
    const form = event.target.closest('form');
    window.dispatchEvent(new CustomEvent('open-confirm', {
        detail: {
            alertOnly: false,
            title: title,
            message: message,
            type: type,
            confirmText: confirmText,
            cancelText: 'Batal',
            onConfirm: () => {
                if (form) form.submit();
            }
        }
    }));
    return false;
};

window.optimaAlert = function(message, title = 'Pemberitahuan', type = 'warning', confirmText = 'Mengerti') {
    window.dispatchEvent(new CustomEvent('open-confirm', {
        detail: {
            alertOnly: true,
            title: title,
            message: String(message ?? ''),
            type: type,
            confirmText: confirmText,
        }
    }));
};

window.alert = function(message) {
    window.optimaAlert(message);
};
</script>
