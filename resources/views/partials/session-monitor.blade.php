@auth
@php
    $idleTimeoutSeconds = max(30, (int) config('session_security.idle_timeout_seconds', 900));
    $idleWarningSeconds = min(
        max(10, (int) config('session_security.idle_warning_seconds', 60)),
        max(10, $idleTimeoutSeconds - 5)
    );
    $heartbeatSeconds = max(5, (int) config('session_security.heartbeat_interval_seconds', 15));
    $authMarker = (string) session('auth_marker', '');
@endphp

<!-- Modal Peringatan Idle Timeout -->
<div id="ksi-idle-modal" class="fixed inset-0 z-[9999] hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" role="dialog" aria-modal="true" aria-labelledby="ksi-idle-modal-title">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full p-6 space-y-4">
        <div class="flex items-start space-x-3">
            <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <h3 id="ksi-idle-modal-title" class="text-base font-bold text-slate-900">
                    Layar Terdeteksi Diam
                </h3>
                <p class="text-sm text-slate-600 mt-1">
                    Demi keamanan akun, sesi Anda akan berakhir otomatis dan kembali ke halaman awal dalam
                    <span id="ksi-idle-countdown" class="font-bold text-rose-600">{{ $idleWarningSeconds }}</span> detik.
                </p>
            </div>
        </div>
        <div class="flex items-center justify-end space-x-2 pt-2">
            <button type="button" id="ksi-idle-logout-now" class="px-4 py-2 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors">
                Keluar Sekarang
            </button>
            <button type="button" id="ksi-idle-stay-btn" class="px-4 py-2 text-sm font-semibold text-white bg-primary-600 hover:bg-primary-700 rounded-lg shadow-xs transition-colors">
                Tetap Masuk
            </button>
        </div>
    </div>
</div>

<!-- Overlay Pengalihan Sesi Berakhir -->
<div id="ksi-session-ended-overlay" class="fixed inset-0 z-[10000] hidden items-center justify-center bg-slate-900/75 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-sm w-full p-6 text-center space-y-3">
        <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mx-auto">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
            </svg>
        </div>
        <h3 class="text-base font-bold text-slate-900">Sesi Berakhir</h3>
        <p id="ksi-session-ended-msg" class="text-sm text-slate-600">Mengalihkan Anda kembali ke halaman awal...</p>
    </div>
</div>

<!-- Form Tersembunyi untuk Idle Auto-Logout -->
<form id="ksi-idle-logout-form" method="POST" action="{{ route('session.idleLogout') }}" class="hidden">
    @csrf
</form>

<script>
(function () {
    const IDLE_TIMEOUT_MS = {{ $idleTimeoutSeconds * 1000 }};
    const WARNING_WINDOW_MS = {{ $idleWarningSeconds * 1000 }};
    const HEARTBEAT_MS = {{ $heartbeatSeconds * 1000 }};
    const STORAGE_ACTIVITY_KEY = 'ksi_last_activity_ts';
    const STORAGE_LOGOUT_KEY = 'ksi_forced_logout_ts';
    const STORAGE_AUTH_EVENT = 'ksi_auth_event';
    const STORAGE_MARKER_KEY = 'ksi_auth_marker';
    const STORAGE_KICKED_KEY = 'ksi_kicked';
    const STORAGE_PENDING_LOGIN_KEY = 'ksi_pending_login';
    const AUTH_CHANNEL_NAME = 'ksi-auth';
    const STATUS_URL = @json(route('session.status'));
    const PING_URL = @json(route('session.ping'));
    const HOME_URL = @json(route('home'));
    const AUTH_MARKER = @json($authMarker);
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const modal = document.getElementById('ksi-idle-modal');
    const countdownEl = document.getElementById('ksi-idle-countdown');
    const stayBtn = document.getElementById('ksi-idle-stay-btn');
    const logoutNowBtn = document.getElementById('ksi-idle-logout-now');
    const idleForm = document.getElementById('ksi-idle-logout-form');
    const endedOverlay = document.getElementById('ksi-session-ended-overlay');
    const endedMsg = document.getElementById('ksi-session-ended-msg');

    let lastActivityAt = Date.now();
    let lastThrottleAt = 0;
    let isTerminated = false;
    let modalVisible = false;
    let authChannel = null;

    const TAB_ID = (function () {
        try {
            let id = sessionStorage.getItem('ksi_tab_id');
            if (!id) {
                id = 'tab-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2);
                sessionStorage.setItem('ksi_tab_id', id);
            }
            return id;
        } catch (e) {
            return 'tab-' + Date.now().toString(36);
        }
    })();

    try {
        localStorage.setItem(STORAGE_ACTIVITY_KEY, String(lastActivityAt));
    } catch (e) {}

    function buildEndedUrl(reason) {
        try {
            const url = new URL(HOME_URL, window.location.origin);
            url.searchParams.set('session', 'ended');
            url.searchParams.set('reason', reason || 'other_tab');
            return url.toString();
        } catch (e) {
            return HOME_URL;
        }
    }

    function broadcastAuthEvent(type, extra) {
        const envelope = Object.assign({
            type: type,
            marker: AUTH_MARKER,
            tabId: TAB_ID,
            at: Date.now(),
            nonce: Math.random().toString(36).slice(2),
        }, extra || {});

        try {
            if (authChannel) {
                authChannel.postMessage(envelope);
            }
        } catch (e) {}

        try {
            localStorage.setItem(STORAGE_AUTH_EVENT, JSON.stringify(envelope));
        } catch (e) {}
    }

    function showEndedAndRedirect(url, message, reason) {
        if (isTerminated) return;
        isTerminated = true;
        if (modal) modal.classList.add('hidden');
        if (endedMsg && message) endedMsg.textContent = message;
        if (endedOverlay) {
            endedOverlay.classList.remove('hidden');
            endedOverlay.classList.add('flex');
        }

        const target = reason ? buildEndedUrl(reason) : (url || HOME_URL);
        window.setTimeout(function () {
            window.location.href = target;
        }, 900);
    }

    function kickSession(message, reason) {
        try {
            sessionStorage.setItem(STORAGE_KICKED_KEY, '1');
        } catch (e) {}

        showEndedAndRedirect(buildEndedUrl(reason || 'other_tab'), message, reason || 'other_tab');
    }

    function handleAuthEvent(data) {
        if (!data || typeof data !== 'object' || data.tabId === TAB_ID) {
            return;
        }

        if (data.type === 'login') {
            if (data.marker && data.marker !== AUTH_MARKER) {
                kickSession('Akun ini baru saja login di tab lain. Sesi tab ini diakhiri.', 'other_tab');
            }
            return;
        }

        if (data.type === 'logout') {
            kickSession('Anda telah logout di tab lain. Sesi tab ini diakhiri.', 'other_tab');
            return;
        }

        if (data.type === 'idle_timeout') {
            kickSession('Sesi berakhir karena tidak ada aktivitas di tab lain.', 'idle_timeout');
            return;
        }

        if (data.type === 'session_replaced') {
            kickSession('Sesi Anda telah berakhir karena akun ini digunakan di perangkat lain.', 'concurrent_login');
        }
    }

    try {
        if ('BroadcastChannel' in window) {
            authChannel = new BroadcastChannel(AUTH_CHANNEL_NAME);
            authChannel.onmessage = function (event) {
                handleAuthEvent(event.data);
            };
        }
    } catch (e) {
        authChannel = null;
    }

    // Synchronize this tab with the server-side session marker on page load.
    (function syncAuthMarker() {
        let storedMarker = null;
        let pendingLogin = false;

        try {
            storedMarker = sessionStorage.getItem(STORAGE_MARKER_KEY);
            pendingLogin = sessionStorage.getItem(STORAGE_PENDING_LOGIN_KEY) === '1';
            if (AUTH_MARKER) {
                sessionStorage.setItem(STORAGE_MARKER_KEY, AUTH_MARKER);
            }
        } catch (e) {}

        if (pendingLogin && AUTH_MARKER) {
            try {
                sessionStorage.removeItem(STORAGE_PENDING_LOGIN_KEY);
            } catch (e) {}
            broadcastAuthEvent('login');
            return;
        }

        if (storedMarker && AUTH_MARKER && storedMarker !== AUTH_MARKER) {
            kickSession('Sesi di tab ini telah digantikan oleh login baru.', 'other_tab');
        }
    })();

    function triggerIdleLogout() {
        if (isTerminated) return;
        isTerminated = true;
        broadcastAuthEvent('idle_timeout');
        try {
            localStorage.setItem(STORAGE_LOGOUT_KEY, String(Date.now()));
        } catch (e) {}
        if (idleForm) {
            idleForm.submit();
        } else {
            window.location.href = buildEndedUrl('idle_timeout');
        }
    }

    function recordActivity(syncServerPing) {
        if (isTerminated) return;
        const now = Date.now();
        if (!syncServerPing && now - lastThrottleAt < 1000) {
            return;
        }
        lastThrottleAt = now;
        lastActivityAt = now;

        try {
            localStorage.setItem(STORAGE_ACTIVITY_KEY, String(now));
        } catch (e) {}

        if (modalVisible) {
            modalVisible = false;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        if (syncServerPing) {
            fetch(PING_URL, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                credentials: 'same-origin',
            }).catch(function () {});
        }
    }

    // Track real user interactions (ignore passive mousemove when warning modal is already open so user explicitly clicks "Tetap Masuk")
    ['mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach(function (evt) {
        window.addEventListener(evt, function () {
            if (!modalVisible) {
                recordActivity(false);
            }
        }, { passive: true });
    });

    window.addEventListener('mousemove', function () {
        if (!modalVisible) {
            recordActivity(false);
        }
    }, { passive: true });

    // Cross-tab synchronization in the same browser
    window.addEventListener('storage', function (e) {
        if (e.key === STORAGE_ACTIVITY_KEY && e.newValue) {
            const ts = parseInt(e.newValue, 10);
            if (!isNaN(ts) && ts > lastActivityAt) {
                lastActivityAt = ts;
                if (modalVisible) {
                    modalVisible = false;
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            }
        } else if (e.key === STORAGE_LOGOUT_KEY && e.newValue) {
            kickSession('Sesi Anda telah berakhir di tab lain.', 'idle_timeout');
        } else if (e.key === STORAGE_AUTH_EVENT && e.newValue) {
            try {
                handleAuthEvent(JSON.parse(e.newValue));
            } catch (err) {}
        }
    });

    if (stayBtn) {
        stayBtn.addEventListener('click', function () {
            recordActivity(true);
        });
    }

    if (logoutNowBtn) {
        logoutNowBtn.addEventListener('click', function () {
            triggerIdleLogout();
        });
    }

    // Idle check loop (every 1 second)
    setInterval(function () {
        if (isTerminated) return;
        const elapsed = Date.now() - lastActivityAt;
        const remainingMs = IDLE_TIMEOUT_MS - elapsed;

        if (remainingMs <= 0) {
            triggerIdleLogout();
            return;
        }

        if (remainingMs <= WARNING_WINDOW_MS) {
            const sec = Math.max(1, Math.ceil(remainingMs / 1000));
            if (countdownEl) countdownEl.textContent = String(sec);
            if (!modalVisible && modal) {
                modalVisible = true;
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }
    }, 1000);

    // Passive single-session status check (does not reset idle timer)
    function checkSessionStatus() {
        if (isTerminated) return;
        fetch(STATUS_URL, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            cache: 'no-store',
        }).then(function (res) {
            if (res.status === 401) {
                return res.json().then(function (data) {
                    if (data.reason === 'idle_timeout') {
                        broadcastAuthEvent('idle_timeout');
                    } else {
                        broadcastAuthEvent('session_replaced');
                    }
                    showEndedAndRedirect(data.redirect || HOME_URL, data.message, data.reason || 'concurrent_login');
                }).catch(function () {
                    showEndedAndRedirect(HOME_URL, null, 'concurrent_login');
                });
            }
        }).catch(function () {});
    }

    setInterval(checkSessionStatus, HEARTBEAT_MS);

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') {
            checkSessionStatus();
        }
    });
})();
</script>
@endauth
