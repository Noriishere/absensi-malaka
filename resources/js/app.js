import { Html5Qrcode } from 'html5-qrcode';

window.malakaQrScanner = function (elementId, onScan) {
    let scanner = null;
    let isRunning = false;
    let scanLocked = false;

    return {
        cameraState: 'idle',
        cameraError: '',

        async start() {
            if (isRunning) {
                return;
            }

            this.cameraError = '';

            if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                this.cameraState = 'error';
                this.cameraError = 'Kamera membutuhkan koneksi HTTPS. Gunakan tab Kode manual untuk absen.';
                return;
            }

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.cameraState = 'error';
                this.cameraError = 'Browser ini tidak mendukung akses kamera. Gunakan tab Kode manual.';
                return;
            }

            this.cameraState = 'starting';
            scanLocked = false;

            try {
                scanner = new Html5Qrcode(elementId);
                await scanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 240, height: 240 } },
                    (decodedText) => {
                        if (scanLocked) {
                            return;
                        }
                        scanLocked = true;
                        this.stop();
                        onScan(decodedText);
                    },
                    () => {},
                );
                isRunning = true;
                this.cameraState = 'running';
            } catch (err) {
                this.cameraState = 'error';
                const message = String(err?.message || err || '');
                if (message.toLowerCase().includes('permission') || message.toLowerCase().includes('notallowed')) {
                    this.cameraError = 'Izin kamera ditolak. Aktifkan izin kamera di pengaturan browser, atau gunakan tab Kode manual.';
                } else {
                    this.cameraError = 'Kamera tidak dapat dibuka di perangkat ini. Gunakan tab Kode manual.';
                }
            }
        },

        async stop() {
            if (!scanner) {
                isRunning = false;
                this.cameraState = 'idle';
                return;
            }

            try {
                if (isRunning) {
                    await scanner.stop();
                }
                scanner.clear();
            } catch (_) {
                // Ignore stop errors when element is already unmounted.
            } finally {
                scanner = null;
                isRunning = false;
                this.cameraState = 'idle';
            }
        },
    };
};
