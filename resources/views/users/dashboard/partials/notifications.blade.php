<div x-data="adminNotifications()" x-init="init()" class="notif-root">
    <button type="button" class="notif-bell" @click="toggle()" :aria-expanded="open" aria-label="Notifikasi">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M13.7 21a2 2 0 0 1-3.4 0" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span class="notif-badge" x-show="unreadCount > 0" x-cloak x-text="unreadCount > 99 ? '99+' : unreadCount"></span>
    </button>

    <div class="notif-drawer" x-show="open" x-cloak @keydown.escape.window="open = false">
        <aside class="notif-panel" @click.outside="open = false" role="dialog" aria-label="Notifikasi">
            <div class="notif-head">
                <div>
                    <h2>Notifikasi</h2>
                    <p x-text="unreadCount + ' belum dibaca'"></p>
                </div>
                <button type="button" class="notif-close" @click="open = false" aria-label="Tutup">&times;</button>
            </div>

            <div class="tab-bar notif-tabs">
                <button type="button" class="tab" :class="tab === 'unread' ? 'active' : ''" @click="tab = 'unread'">
                    Belum dibaca <span class="tab-count" x-text="unread.length"></span>
                </button>
                <button type="button" class="tab" :class="tab === 'read' ? 'active' : ''" @click="tab = 'read'">
                    Telah dibaca <span class="tab-count" x-text="read.length"></span>
                </button>
            </div>

            <div class="notif-list">
                <template x-for="n in current" :key="n.id">
                    <a class="notif-item" :class="{ 'is-unread': ! n.read_at }" :href="n.data.url || '#'" @click="markRead(n)">
                        <span class="notif-dot" x-show="! n.read_at"></span>
                        <span class="notif-copy">
                            <strong x-text="n.data.nama || 'Notifikasi'"></strong>
                            <span x-text="n.data.message"></span>
                            <small x-text="when(n.created_at)"></small>
                        </span>
                    </a>
                </template>
                <p class="notif-empty" x-show="current.length === 0"
                   x-text="tab === 'unread' ? 'Tidak ada notifikasi baru.' : 'Belum ada notifikasi yang ditandai dibaca.'"></p>
            </div>
        </aside>
    </div>
</div>

<script>
    function adminNotifications() {
        return {
            open: false,
            tab: 'unread',
            notifications: [],
            unreadCount: 0,
            etag: null,
            get unread() { return this.notifications.filter((n) => ! n.read_at); },
            get read() { return this.notifications.filter((n) => n.read_at); },
            get current() { return this.tab === 'unread' ? this.unread : this.read; },
            toggle() { this.open = ! this.open; },
            init() {
                this.load();
                this.poll = setInterval(() => this.load(), 60000);
            },
            when(iso) {
                if (! iso) { return ''; }
                const diff = Math.round((new Date() - new Date(iso)) / 60000);
                if (diff < 1) { return 'Baru saja'; }
                if (diff < 60) { return diff + ' menit lalu'; }
                if (diff < 1440) { return Math.round(diff / 60) + ' jam lalu'; }
                return Math.round(diff / 1440) + ' hari lalu';
            },
            async load() {
                try {
                    const res = await fetch('{{ url('dashboard/notifications') }}', {
                        headers: { 'Accept': 'application/json', 'If-None-Match': this.etag || '' },
                    });
                    if (res.status === 304) { return; }
                    const data = await res.json();
                    this.notifications = data.notifications || [];
                    this.unreadCount = data.unreadCount || 0;
                    this.etag = res.headers.get('ETag');
                } catch (e) {
                    console.error('Gagal memuat notifikasi', e);
                }
            },
            async markRead(n) {
                if (n.read_at) { return; }
                try {
                    const res = await fetch('{{ url('dashboard/notifications') }}/' + n.id + '/read', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    });
                    if (res.ok) {
                        n.read_at = new Date().toISOString();
                        this.unreadCount = Math.max(0, this.unreadCount - 1);
                    }
                } catch (e) {
                    console.error('Gagal menandai notifikasi', e);
                }
            },
        };
    }
</script>
