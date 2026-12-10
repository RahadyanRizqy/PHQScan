import { Html5Qrcode } from 'html5-qrcode';

const DEVICE_TOKEN_KEY = 'phqscan_device_token';
const IDB_NAME = 'phqscan_storage';
const IDB_STORE = 'tokens';
const IDB_KEY = 'device_token';
const UUID_REGEX = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;

const isValidUuid = (value) => typeof value === 'string' && UUID_REGEX.test(value.trim());

const generateUuidV4 = () => {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID().toLowerCase();
    }

    const bytes = new Uint8Array(16);
    if (typeof crypto !== 'undefined' && typeof crypto.getRandomValues === 'function') {
        crypto.getRandomValues(bytes);
    } else {
        for (let i = 0; i < 16; i += 1) {
            bytes[i] = Math.floor(Math.random() * 256);
        }
    }

    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;

    const hex = Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
};

const readLocalStorageToken = () => {
    try {
        const val = window.localStorage.getItem(DEVICE_TOKEN_KEY);
        return isValidUuid(val) ? val.trim().toLowerCase() : null;
    } catch {
        return null;
    }
};

const writeLocalStorageToken = (token) => {
    try {
        window.localStorage.setItem(DEVICE_TOKEN_KEY, token);
    } catch {
        // ignore storage quota/private mode errors
    }
};

const readCookieToken = () => {
    try {
        const cookies = document.cookie ? document.cookie.split('; ') : [];
        for (const pair of cookies) {
            const [rawName, ...rest] = pair.split('=');
            if (rawName === DEVICE_TOKEN_KEY) {
                const decoded = decodeURIComponent(rest.join('='));
                return isValidUuid(decoded) ? decoded.trim().toLowerCase() : null;
            }
        }
    } catch {
        // ignore
    }
    return null;
};

const writeCookieToken = (token) => {
    try {
        const maxAge = 60 * 60 * 24 * 365;
        document.cookie = `${DEVICE_TOKEN_KEY}=${encodeURIComponent(token)}; path=/; max-age=${maxAge}; SameSite=Lax`;
    } catch {
        // ignore
    }
};

const openTokenDb = () =>
    new Promise((resolve, reject) => {
        if (typeof indexedDB === 'undefined') {
            reject(new Error('IndexedDB unavailable'));
            return;
        }
        const request = indexedDB.open(IDB_NAME, 1);
        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains(IDB_STORE)) {
                db.createObjectStore(IDB_STORE);
            }
        };
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });

const readIndexedDbToken = async () => {
    try {
        const db = await openTokenDb();
        return await new Promise((resolve) => {
            const tx = db.transaction(IDB_STORE, 'readonly');
            const req = tx.objectStore(IDB_STORE).get(IDB_KEY);
            req.onsuccess = () => {
                const val = req.result;
                resolve(isValidUuid(val) ? val.trim().toLowerCase() : null);
            };
            req.onerror = () => resolve(null);
            tx.oncomplete = () => db.close();
        });
    } catch {
        return null;
    }
};

const writeIndexedDbToken = async (token) => {
    try {
        const db = await openTokenDb();
        await new Promise((resolve) => {
            const tx = db.transaction(IDB_STORE, 'readwrite');
            tx.objectStore(IDB_STORE).put(token, IDB_KEY);
            tx.oncomplete = () => {
                db.close();
                resolve();
            };
            tx.onerror = () => {
                db.close();
                resolve();
            };
        });
    } catch {
        // ignore IndexedDB errors
    }
};

const resolveDeviceToken = async () => {
    let token = readLocalStorageToken();

    if (!token) {
        token = await readIndexedDbToken();
    }

    if (!token) {
        token = readCookieToken();
    }

    if (!token) {
        token = generateUuidV4();
    }

    // Sinkronkan ke ketiga storage agar tahan refresh & tab tertutup
    writeLocalStorageToken(token);
    writeCookieToken(token);
    await writeIndexedDbToken(token);

    return token;
};

const shortenToken = (token) => {
    if (!token || token.length <= 13) return token || '-';
    return `${token.slice(0, 8)}…${token.slice(-4)}`;
};

// 1. Toggle Visibilitas Password (Login Admin)
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const passwordInput = document.getElementById(toggle.getAttribute('aria-controls'));
        const showIcon = toggle.querySelector('[data-password-icon="show"]');
        const hideIcon = toggle.querySelector('[data-password-icon="hide"]');
        const toggleText = toggle.querySelector('[data-password-toggle-text]');

        if (!(passwordInput instanceof HTMLInputElement)) {
            return;
        }

        toggle.addEventListener('click', () => {
            const isVisible = passwordInput.type === 'text';
            passwordInput.type = isVisible ? 'password' : 'text';
            toggle.setAttribute('aria-pressed', String(!isVisible));
            toggle.setAttribute('aria-label', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
            showIcon?.classList.toggle('hidden', !isVisible);
            hideIcon?.classList.toggle('hidden', isVisible);

            if (toggleText) {
                toggleText.textContent = isVisible ? 'Tampilkan password' : 'Sembunyikan password';
            }
        });
    });
});

// 2. Portal Publik PHQScan (Device Token UUID + Sinkronisasi Kartu + Scanner QR 3 Lapis)
document.addEventListener('DOMContentLoaded', async () => {
    const portal = document.getElementById('phqscan-portal');
    const scannerRoot = document.getElementById('qr-scanner-root');
    if (!portal || !scannerRoot) {
        return;
    }

    const currentUrl = portal.dataset.currentUrl;
    const scanUrl = portal.dataset.scanUrl;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const queueCardSection = document.getElementById('queue-card-section');
    const cardQueueNumber = document.getElementById('card-queue-number');
    const cardClassLabel = document.getElementById('card-class-label');
    const cardStatusBadge = document.getElementById('card-status-badge');
    const cardScannedAt = document.getElementById('card-scanned-at');
    const btnDownloadTicket = document.getElementById('btn-download-ticket');
    const cardTicketPreview = document.getElementById('card-ticket-preview');
    const btnRefreshStatus = document.getElementById('btn-refresh-status');
    const btnToggleRescan = document.getElementById('btn-toggle-rescan');
    const scannerHeading = document.getElementById('scanner-heading');
    const rescanActiveWarning = document.getElementById('rescan-active-warning');
    const successBanner = document.getElementById('scan-success-banner');
    const deviceTokenDisplay = document.getElementById('device-token-display');

    const startBtn = document.getElementById('btn-start-scan');
    const stopBtn = document.getElementById('btn-stop-scan');
    const readerWrap = document.getElementById('qr-reader-wrap');
    const statusBox = document.getElementById('qr-scan-status');
    const errorBox = document.getElementById('qr-scan-error');
    const errorText = document.getElementById('qr-scan-error-text');
    const fileInput = document.getElementById('qr-file-input');
    const secureWarning = document.getElementById('qr-https-warning');
    const manualForm = document.getElementById('manual-scan-form');
    const manualTokenInput = document.getElementById('manual-device-token-input');
    const manualCodeInput = document.getElementById('manual-class-code-input');

    let deviceToken = await resolveDeviceToken();
    let currentQueue = null;
    let isRescanPanelOpen = false;
    let html5QrCode = null;
    let isScanning = false;
    let isSubmitting = false;

    if (manualTokenInput) {
        manualTokenInput.value = deviceToken;
    }
    if (deviceTokenDisplay) {
        deviceTokenDisplay.textContent = shortenToken(deviceToken);
        deviceTokenDisplay.title = deviceToken;
    }

    const isCameraApiAvailable = () =>
        Boolean(window.isSecureContext && navigator.mediaDevices && navigator.mediaDevices.getUserMedia);

    if (!window.isSecureContext && secureWarning) {
        secureWarning.classList.remove('hidden');
    }

    const showError = (msg) => {
        if (!errorBox || !errorText) return;
        errorText.textContent = msg;
        errorBox.classList.remove('hidden');
    };

    const hideError = () => {
        if (!errorBox) return;
        errorBox.classList.add('hidden');
    };

    const showSuccess = (msg, isForfeitedWarning = false) => {
        if (!successBanner) return;
        successBanner.textContent = msg;
        successBanner.classList.remove(
            'hidden',
            'bg-emerald-50',
            'border-emerald-300',
            'text-emerald-900',
            'bg-blue-50',
            'border-blue-300',
            'text-blue-900',
        );
        if (isForfeitedWarning) {
            successBanner.classList.add('bg-blue-50', 'border-blue-300', 'text-blue-900');
        } else {
            successBanner.classList.add('bg-emerald-50', 'border-emerald-300', 'text-emerald-900');
        }
    };

    const setStatus = (msg) => {
        if (!statusBox) return;
        if (!msg) {
            statusBox.classList.add('hidden');
            statusBox.textContent = '';
            return;
        }
        statusBox.textContent = msg;
        statusBox.classList.remove('hidden');
    };

    const renderQueueState = (queue) => {
        currentQueue = queue;

        if (!queue) {
            queueCardSection?.classList.add('hidden');
            scannerRoot.classList.remove('hidden');
            rescanActiveWarning?.classList.add('hidden');
            if (scannerHeading) {
                scannerHeading.textContent = 'Ambil Nomor Antrean Konsultasi';
            }
            return;
        }

        queueCardSection?.classList.remove('hidden');

        if (cardQueueNumber) {
            cardQueueNumber.textContent = queue.formatted_number;
        }
        if (cardClassLabel) {
            cardClassLabel.textContent = `CLASS – ${queue.class_name}`;
        }
        if (cardStatusBadge) {
            cardStatusBadge.textContent = queue.status_label;
            cardStatusBadge.className = `inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border ${queue.status_badge_classes}`;
        }
        if (cardScannedAt) {
            cardScannedAt.textContent = queue.scanned_at_wib;
        }
        if (btnDownloadTicket && queue.download_url) {
            btnDownloadTicket.href = queue.download_url;
        }
        if (cardTicketPreview && queue.ticket_image_url) {
            cardTicketPreview.src = queue.ticket_image_url;
            cardTicketPreview.alt = `Queue Card ${queue.formatted_number}`;
        }

        if (queue.is_active) {
            rescanActiveWarning?.classList.remove('hidden');
            if (scannerHeading) {
                scannerHeading.textContent = 'Scan Ulang QR Code Kelas';
            }
            if (!isRescanPanelOpen) {
                scannerRoot.classList.add('hidden');
            }
            if (btnToggleRescan) {
                btnToggleRescan.textContent = isRescanPanelOpen ? 'Tutup Panel Scan Ulang' : 'Scan Ulang QR Kelas';
            }
        } else {
            rescanActiveWarning?.classList.add('hidden');
            scannerRoot.classList.remove('hidden');
            if (scannerHeading) {
                scannerHeading.textContent = 'Ambil Nomor Antrean Baru';
            }
            if (btnToggleRescan) {
                btnToggleRescan.textContent = 'Scan QR Baru';
            }
        }
    };

    const syncCurrentQueue = async (showFeedback = false) => {
        if (!currentUrl || !deviceToken) return;

        try {
            const url = new URL(currentUrl, window.location.origin);
            url.searchParams.set('device_token', deviceToken);

            const response = await fetch(url.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Device-Token': deviceToken,
                },
            });

            if (response.status === 503) {
                const payload = await response.json().catch(() => ({}));
                if (payload.redirect) {
                    window.location.href = payload.redirect;
                }
                return;
            }

            const data = await response.json().catch(() => ({}));
            if (response.ok && data.ok) {
                renderQueueState(data.queue || null);
                if (showFeedback) {
                    showSuccess(
                        data.queue
                            ? `Status terbaru: #${data.queue.formatted_number} (Kelas ${data.queue.class_name}) — ${data.queue.status_label}.`
                            : 'Belum ada antrean aktif pada perangkat ini.',
                        false,
                    );
                }
            }
        } catch {
            // abaikan kegagalan jaringan latar belakang
        }
    };

    btnRefreshStatus?.addEventListener('click', () => {
        syncCurrentQueue(true);
    });

    btnToggleRescan?.addEventListener('click', () => {
        if (currentQueue?.is_active) {
            isRescanPanelOpen = !isRescanPanelOpen;
            scannerRoot.classList.toggle('hidden', !isRescanPanelOpen);
            btnToggleRescan.textContent = isRescanPanelOpen ? 'Tutup Panel Scan Ulang' : 'Scan Ulang QR Kelas';
            if (isRescanPanelOpen) {
                scannerRoot.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        } else {
            scannerRoot.classList.remove('hidden');
            scannerRoot.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });

    const stopScanner = async () => {
        if (html5QrCode) {
            if (isScanning) {
                try {
                    await html5QrCode.stop();
                } catch {
                    // ignore stop errors
                }
            }
            try {
                html5QrCode.clear();
            } catch {
                // ignore clear errors
            }
            html5QrCode = null;
        }
        isScanning = false;
        readerWrap?.classList.add('hidden');
        stopBtn?.classList.add('hidden');
        startBtn?.classList.remove('hidden');
    };

    const formatCameraError = (err) => {
        const raw = typeof err === 'string'
            ? err
            : `${err?.name || ''} ${err?.message || ''}`.trim();

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            return 'Browser memblokir kamera live karena halaman dibuka lewat HTTP (bukan HTTPS/localhost). Gunakan HTTPS untuk kamera live, atau klik tombol "Foto QR (Kamera HP / Galeri)" di bawah yang tetap berjalan tanpa HTTPS.';
        }
        if (/NotAllowedError|PermissionDeniedError|Permission dismissed/i.test(raw)) {
            return 'Izin kamera ditolak oleh browser/perangkat. Klik ikon gembok/kamera di address bar browser untuk mengizinkan (Allow) akses kamera, lalu coba lagi.';
        }
        if (/NotFoundError|DevicesNotFoundError|Kamera tidak ditemukan/i.test(raw)) {
            return 'Kamera tidak ditemukan pada perangkat ini. Anda dapat menggunakan "Foto QR (Kamera HP / Galeri)" atau input manual kode kelas di bawah.';
        }
        if (/NotReadableError|TrackStartError/i.test(raw)) {
            return 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi lain yang memakai kamera lalu coba lagi.';
        }

        return `Tidak dapat membuka kamera live (${raw || 'kesalahan tidak diketahui'}). Gunakan tombol "Foto QR (Kamera HP / Galeri)" atau input manual di bawah.`;
    };

    const submitScannedCode = async (decodedText) => {
        if (isSubmitting) return;
        isSubmitting = true;
        hideError();
        setStatus('Memvalidasi QR Code kelas dan menerbitkan antrean...');

        await stopScanner();

        try {
            deviceToken = await resolveDeviceToken();
            if (manualTokenInput) {
                manualTokenInput.value = deviceToken;
            }

            const response = await fetch(scanUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Device-Token': deviceToken,
                },
                body: JSON.stringify({
                    class_code: decodedText.trim(),
                    device_token: deviceToken,
                }),
            });

            const data = await response.json().catch(() => ({}));

            if (response.ok && data.ok && data.queue) {
                isRescanPanelOpen = false;
                setStatus('');
                if (manualCodeInput) {
                    manualCodeInput.value = '';
                }
                renderQueueState(data.queue);
                showSuccess(data.message || 'Nomor antrean berhasil diterbitkan.', Boolean(data.forfeited_previous));
                queueCardSection?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }

            if (response.status === 503 && data.redirect) {
                window.location.href = data.redirect;
                return;
            }

            const message =
                data?.errors?.class_code?.[0] ||
                data?.errors?.device_token?.[0] ||
                data?.message ||
                'Kode QR kelas tidak valid — silakan scan QR Code resmi yang tertempel di ruang kelas.';

            setStatus('');
            showError(message);
        } catch {
            setStatus('');
            showError('Gagal terhubung ke server. Silakan coba lagi atau gunakan input manual.');
        } finally {
            isSubmitting = false;
        }
    };

    startBtn?.addEventListener('click', async () => {
        hideError();

        if (!isCameraApiAvailable()) {
            showError(formatCameraError(new Error('InsecureContext')));
            return;
        }

        setStatus('Meminta izin akses kamera...');
        readerWrap?.classList.remove('hidden');
        startBtn?.classList.add('hidden');
        stopBtn?.classList.remove('hidden');

        try {
            const probeStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            probeStream.getTracks().forEach((track) => track.stop());

            let cameraSource = { facingMode: 'environment' };
            try {
                const cameras = await Html5Qrcode.getCameras();
                if (cameras && cameras.length > 0) {
                    const backCam = cameras.find((cam) =>
                        /back|rear|belakang|environment/i.test(cam.label || '')
                    );
                    cameraSource = backCam ? backCam.id : cameras[0].id;
                }
            } catch {
                cameraSource = { facingMode: { ideal: 'environment' } };
            }

            html5QrCode = new Html5Qrcode('qr-reader');
            const config = {
                fps: 10,
                qrbox: { width: 240, height: 240 },
            };

            await html5QrCode.start(
                cameraSource,
                config,
                (decodedText) => submitScannedCode(decodedText),
                () => {}
            );

            isScanning = true;
            setStatus('Arahkan kamera ke QR Code kelas yang tertempel di ruang kelas.');
        } catch (err) {
            await stopScanner();
            setStatus('');
            showError(formatCameraError(err));
        }
    });

    stopBtn?.addEventListener('click', async () => {
        await stopScanner();
        setStatus('');
    });

    fileInput?.addEventListener('change', async (event) => {
        const file = event.target.files?.[0];
        if (!file) return;

        hideError();
        await stopScanner();
        setStatus('Membaca QR Code dari foto...');

        const fileScanner = new Html5Qrcode('qr-file-decoder');
        try {
            const decodedText = await fileScanner.scanFile(file, false);
            try {
                fileScanner.clear();
            } catch {
                // ignore
            }
            await submitScannedCode(decodedText);
        } catch {
            try {
                fileScanner.clear();
            } catch {
                // ignore
            }
            setStatus('');
            showError('QR Code tidak terbaca pada foto. Pastikan foto QR Code jelas, terang, dan tidak terpotong.');
        } finally {
            fileInput.value = '';
        }
    });

    // Pastikan input manual selalu membawa device_token terbaru & memberi feedback instan via AJAX
    manualForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const code = manualCodeInput?.value?.trim() || '';
        if (!code) return;

        await submitScannedCode(code);
    });

    // Sinkronkan kartu antrean aktif saat pertama kali membuka halaman
    await syncCurrentQueue(false);

    // Auto-refresh status ringan setiap 15 detik selama tab aktif & memiliki antrean aktif
    window.setInterval(() => {
        if (document.visibilityState === 'visible' && currentQueue?.is_active && !isSubmitting) {
            syncCurrentQueue(false);
        }
    }, 15000);
});

// 3. Interactive 3D Slide Toggle Switch di Admin Dashboard (klik & drag kiri-kanan)
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('service-switch-form');
    const switchBtn = document.getElementById('service-toggle-switch');
    const knob = document.getElementById('service-switch-knob');
    if (!form || !switchBtn || !knob) {
        return;
    }

    const card = document.getElementById('service-control-card');
    const badge = document.getElementById('service-status-badge');
    const dot = document.getElementById('service-status-dot');
    const statusLabel = document.getElementById('service-status-label');
    const descOn = document.getElementById('service-desc-on');
    const descOff = document.getElementById('service-desc-off');
    const iconOn = document.getElementById('service-icon-on');
    const iconOff = document.getElementById('service-icon-off');
    const labelOff = document.getElementById('service-label-off');
    const labelOn = document.getElementById('service-label-on');
    const hiddenInput = document.getElementById('service-enabled-input');
    const feedback = document.getElementById('service-live-feedback');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const MAX_SLIDE_PX = 40;
    let enabled = form.dataset.enabled === '1';
    let isSaving = false;
    let isDragging = false;
    let didDrag = false;
    let suppressNextClick = false;
    let startX = 0;
    let baseOffset = enabled ? MAX_SLIDE_PX : 0;
    let currentOffset = baseOffset;

    const applyTrackVisual = (visualOn) => {
        switchBtn.classList.toggle('from-emerald-500', visualOn);
        switchBtn.classList.toggle('to-green-500', visualOn);
        switchBtn.classList.toggle('border-emerald-600/30', visualOn);
        switchBtn.classList.toggle('focus:ring-emerald-500', visualOn);

        switchBtn.classList.toggle('from-rose-500', !visualOn);
        switchBtn.classList.toggle('to-pink-500', !visualOn);
        switchBtn.classList.toggle('border-rose-600/30', !visualOn);
        switchBtn.classList.toggle('focus:ring-rose-500', !visualOn);

        iconOn?.classList.toggle('opacity-100', visualOn);
        iconOn?.classList.toggle('opacity-0', !visualOn);
        iconOff?.classList.toggle('opacity-0', visualOn);
        iconOff?.classList.toggle('opacity-100', !visualOn);

        labelOn?.classList.toggle('text-emerald-600', visualOn);
        labelOn?.classList.toggle('text-slate-400', !visualOn);
        labelOff?.classList.toggle('text-slate-400', visualOn);
        labelOff?.classList.toggle('text-rose-600', !visualOn);
    };

    const applyFullState = (state) => {
        enabled = state;
        form.dataset.enabled = state ? '1' : '0';
        if (hiddenInput) {
            hiddenInput.value = state ? '0' : '1';
        }
        switchBtn.setAttribute('aria-checked', state ? 'true' : 'false');
        switchBtn.setAttribute('aria-label', state ? 'Matikan layanan PHQScan' : 'Aktifkan layanan PHQScan');

        knob.style.transition = '';
        knob.style.transform = `translateX(${state ? MAX_SLIDE_PX : 0}px)`;
        applyTrackVisual(state);

        if (card) {
            card.classList.toggle('bg-white', state);
            card.classList.toggle('border-emerald-200', state);
            card.classList.toggle('bg-rose-50/70', !state);
            card.classList.toggle('border-rose-300', !state);
        }

        if (badge) {
            badge.classList.toggle('bg-emerald-100', state);
            badge.classList.toggle('text-emerald-800', state);
            badge.classList.toggle('border-emerald-200', state);
            badge.classList.toggle('bg-rose-100', !state);
            badge.classList.toggle('text-rose-800', !state);
            badge.classList.toggle('border-rose-200', !state);
        }

        if (dot) {
            dot.classList.toggle('bg-emerald-500', state);
            dot.classList.toggle('animate-pulse', state);
            dot.classList.toggle('bg-rose-600', !state);
        }

        if (statusLabel) {
            statusLabel.textContent = state ? 'Layanan Aktif (ON)' : 'Layanan Dimatikan (OFF)';
        }

        descOn?.classList.toggle('hidden', !state);
        descOff?.classList.toggle('hidden', state);
    };

    const showFeedback = (message, isError = false) => {
        if (!feedback) return;
        feedback.textContent = message;
        feedback.classList.remove(
            'hidden',
            'bg-emerald-50',
            'border-emerald-200',
            'text-emerald-800',
            'bg-rose-100',
            'border-rose-300',
            'text-rose-900',
            'bg-red-50',
            'border-red-300',
            'text-red-800',
        );
        if (isError) {
            feedback.classList.add('bg-red-50', 'border-red-300', 'text-red-800');
        } else if (enabled) {
            feedback.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
        } else {
            feedback.classList.add('bg-rose-100', 'border-rose-300', 'text-rose-900');
        }
    };

    const commitToggle = async (nextState) => {
        if (isSaving || nextState === enabled) {
            applyFullState(enabled);
            return;
        }

        const prevState = enabled;
        isSaving = true;
        switchBtn.disabled = true;
        applyFullState(nextState);

        try {
            const response = await fetch(form.action, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ enabled: nextState ? 1 : 0 }),
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.ok) {
                throw new Error(data?.message || 'Gagal memperbarui status layanan.');
            }

            applyFullState(Boolean(data.enabled));
            if (data.message) {
                showFeedback(data.message, false);
            }
        } catch (err) {
            applyFullState(prevState);
            showFeedback(err?.message || 'Gagal terhubung ke server. Silakan coba lagi.', true);
        } finally {
            isSaving = false;
            switchBtn.disabled = false;
        }
    };

    switchBtn.addEventListener('pointerdown', (event) => {
        if (isSaving || (event.pointerType === 'mouse' && event.button !== 0)) {
            return;
        }
        isDragging = true;
        didDrag = false;
        startX = event.clientX;
        baseOffset = enabled ? MAX_SLIDE_PX : 0;
        currentOffset = baseOffset;
        knob.style.transition = 'none';
        switchBtn.setPointerCapture?.(event.pointerId);
    });

    switchBtn.addEventListener('pointermove', (event) => {
        if (!isDragging) return;
        const dx = event.clientX - startX;
        if (Math.abs(dx) > 4) {
            didDrag = true;
        }
        currentOffset = Math.max(0, Math.min(MAX_SLIDE_PX, baseOffset + dx));
        knob.style.transform = `translateX(${currentOffset}px)`;
        applyTrackVisual(currentOffset >= MAX_SLIDE_PX / 2);
    });

    const finishPointer = (event) => {
        if (!isDragging) return;
        isDragging = false;
        knob.style.transition = '';
        if (switchBtn.hasPointerCapture?.(event.pointerId)) {
            switchBtn.releasePointerCapture(event.pointerId);
        }

        suppressNextClick = true;
        setTimeout(() => {
            suppressNextClick = false;
        }, 50);

        const targetState = didDrag ? currentOffset >= MAX_SLIDE_PX / 2 : !enabled;
        commitToggle(targetState);
    };

    switchBtn.addEventListener('pointerup', finishPointer);
    switchBtn.addEventListener('pointercancel', () => {
        if (!isDragging) return;
        isDragging = false;
        applyFullState(enabled);
    });

    labelOff?.addEventListener('click', () => {
        if (!isSaving && enabled) {
            commitToggle(false);
        }
    });
    labelOff?.classList.add('cursor-pointer');

    labelOn?.addEventListener('click', () => {
        if (!isSaving && !enabled) {
            commitToggle(true);
        }
    });
    labelOn?.classList.add('cursor-pointer');

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (suppressNextClick || isSaving) {
            return;
        }
        commitToggle(!enabled);
    });
});
