const unavailable = 'La solicitud no pudo conectarse con el servicio SigWeb local. Verifica que esté activo y que el navegador tenga permiso de red local.';
const busy = 'La Topaz ya está en uso. Cierra la captura en la otra pestaña o aplicación y vuelve a intentar.';
const disconnected = 'No se detectó el digitalizador Topaz. Conéctalo y vuelve a intentar.';
const imageError = 'SigWeb no devolvió una imagen válida. Vuelve a capturar la firma.';
const refreshMs = 50;

class CaptureError extends Error {}

function points(value) {
    const text = String(value).trim();
    if (!/^\d+$/.test(text)) throw new CaptureError(unavailable);
    return Number(text);
}

function canvasFile(canvas) {
    return new Promise((resolve, reject) => {
        canvas.toBlob(blob => {
            if (blob) resolve(new File([blob], 'firma.png', { type: 'image/png' }));
            else reject(new CaptureError('No se pudo preparar la imagen de la firma.'));
        }, 'image/png');
    });
}

// A session owns the pad only after a successful transition from inactive to active.
// Keep the browser lock until the final image has been read or the session is cancelled.
class TopazSession {
    constructor(sdk, canvas, onError) {
        this.sdk = sdk;
        this.canvas = canvas;
        this.onError = onError;
        this.closed = false;
        this.lastPoints = 0;
        this.finished = new Promise(resolve => { this.release = resolve; });
    }

    async run(onReady) {
        const locks = this.sdk.navigator.locks;
        if (!locks?.request) throw new CaptureError('Para usar la Topaz, abre PIGD por HTTPS en un navegador compatible con Web Locks.');

        await locks.request('pigd-topaz', { ifAvailable: true }, async lock => {
            if (this.closed) return;
            if (!lock) throw new CaptureError(busy);
            try {
                this.start();
                this.scheduleRefresh();
                onReady();
                await this.finished;
            } finally {
                this.close();
            }
        });
    }

    start() {
        const sdk = this.sdk;
        const required = ['GetTabletState', 'SetTabletComTest', 'SetTabletState', 'ClearTablet',
            'NumberOfTabletPoints', 'SetImageXSize', 'SetImageYSize'];
        if (!sdk.baseUri || required.some(name => typeof sdk[name] !== 'function')) {
            throw new CaptureError('No se cargó SigWeb. Recarga la página y vuelve a intentar.');
        }
        this.context = this.canvas?.getContext('2d');
        if (!this.context) throw new CaptureError('No se pudo preparar la vista previa de la firma.');

        const state = String(sdk.GetTabletState()).trim();
        if (state === '1') throw new CaptureError(busy);
        if (state !== '0') throw new CaptureError(unavailable);

        // State is already 0. Forcing it off could stop another application's capture.
        sdk.SetTabletComTest(false);
        sdk.ClearTablet();
        if (points(sdk.NumberOfTabletPoints()) !== 0) {
            throw new CaptureError('No se pudo limpiar la captura anterior. Reinicia SigWeb e intenta de nuevo.');
        }
        this.context.clearRect(0, 0, this.canvas.width, this.canvas.height);
        sdk.SetImageXSize(this.canvas.width);
        sdk.SetImageYSize(this.canvas.height);
        sdk.SetTabletComTest(true);
        try {
            this.sdkTimer = sdk.SetTabletState(1, this.context, refreshMs);
            // SigWebRefresh has no error callback and can paint after a stop. Replace
            // its interval immediately with one cancellable request at a time.
            if (this.sdkTimer != null) sdk.clearInterval(this.sdkTimer);
            const active = String(sdk.GetTabletState()).trim();
            if (active === '0') throw new CaptureError(disconnected);
            if (active !== '1') throw new CaptureError(unavailable);
            if (this.sdkTimer == null) throw new CaptureError('SigWeb no pudo iniciar la vista previa de la Topaz. Cierra otras capturas y vuelve a intentar.');
        } finally {
            sdk.SetTabletComTest(false);
        }
        this.nextStateCheck = Date.now() + 1000;
    }

    async read(path, controller) {
        const timeout = this.sdk.setTimeout(() => controller.abort(), 5000);
        try {
            const response = await this.sdk.fetch(`${this.sdk.baseUri}${path}?noCache=${Date.now()}`, {
                signal: controller.signal,
                cache: 'no-store',
            });
            if (!response.ok) throw new CaptureError(unavailable);
            return await (path.startsWith('SigImage/') ? response.blob() : response.text());
        } finally {
            this.sdk.clearTimeout(timeout);
        }
    }

    async draw(path, controller) {
        const blob = await this.read(path, controller);
        const url = URL.createObjectURL(blob);
        try {
            const image = new this.sdk.Image();
            image.src = url;
            await image.decode();
            if (this.request !== controller) return;
            this.context.clearRect(0, 0, this.canvas.width, this.canvas.height);
            this.context.drawImage(image, 0, 0);
        } catch {
            throw new CaptureError(imageError);
        } finally {
            URL.revokeObjectURL(url);
        }
    }

    scheduleRefresh() {
        this.timer = this.sdk.setTimeout(() => this.refresh(), refreshMs);
    }

    async refresh() {
        const controller = this.request = new AbortController();
        try {
            if (Date.now() >= this.nextStateCheck) {
                const state = await this.read('TabletState', controller);
                if (state.trim() !== '1') throw new CaptureError(state.trim() === '0' ? disconnected : unavailable);
                this.nextStateCheck = Date.now() + 1000;
            }
            const count = points(await this.read('TotalPoints', controller));
            if (this.request !== controller) return;
            if (count !== this.lastPoints) {
                await this.draw('SigImage/0', controller);
                if (this.request !== controller) return;
                this.lastPoints = count;
            }
            this.scheduleRefresh();
        } catch (error) {
            if (this.request === controller) this.onError(error);
        }
    }

    cancelRefresh() {
        this.sdk.clearTimeout(this.timer);
        this.request?.abort();
        this.request = null;
    }

    stopPad() {
        if (this.sdkTimer == null) return;
        this.sdk.SetTabletState(0, this.sdkTimer);
        this.sdkTimer = null;
        if (String(this.sdk.GetTabletState()).trim() !== '0') {
            throw new CaptureError('No se pudo confirmar la desconexión de la Topaz. Comprueba el servicio SigWeb local.');
        }
    }

    async capture() {
        const state = String(this.sdk.GetTabletState()).trim();
        if (state !== '1') throw new CaptureError(state === '0' ? disconnected : unavailable);
        if (!points(this.sdk.NumberOfTabletPoints())) return null;
        this.cancelRefresh();
        this.stopPad();
        const controller = this.request = new AbortController();
        await this.draw('SigImage/1', controller);
        if (this.closed) return null;
        return canvasFile(this.canvas);
    }

    close(leaving = false) {
        if (this.closed) return true;
        this.closed = true;
        this.cancelRefresh();
        try {
            if (leaving && this.sdkTimer != null) {
                // Browsers disallow synchronous XHR during page dismissal.
                this.sdk.fetch(`${this.sdk.baseUri}TabletState/0`, { method: 'POST', keepalive: true }).catch(() => {});
            } else {
                this.stopPad();
            }
        } catch {
            return false;
        } finally {
            this.release();
        }
        return true;
    }
}

export function signatureCapture(browser = window) {
    let session = null;
    let destroyed = false;

    return {
        captureMode: 'tablet',
        connecting: false,
        capturing: false,
        preparing: false,
        captureError: '',
        uploadError: '',
        uploadProgress: null,
        uploadedFilename: null,
        uploadedPreviewUrl: null,
        removingUpload: false,
        drawing: false,
        hasTouchSignature: false,

        get locked() {
            return this.connecting || this.preparing || this.removingUpload
                || !!this.uploadedFilename || this.uploadProgress !== null;
        },

        toggleTabletCommunication() {
            if (this.captureMode !== 'tablet' || this.locked) return;
            if (session) {
                this.stopCapture();
                this.clearCanvas();
                return;
            }
            this.captureError = '';
            this.connecting = true;
            const fail = error => {
                if (session !== current) return;
                this.captureError = error instanceof CaptureError ? error.message : unavailable;
                this.stopCapture();
            };
            const current = session = new TopazSession(browser, this.$refs.signatureCanvas, fail);
            current.run(() => {
                this.connecting = false;
                this.capturing = true;
            }).catch(fail);
        },

        stopCapture(leaving = false) {
            if (session && !session.close(leaving)) this.captureError = unavailable;
            session = null;
            this.connecting = this.capturing = this.preparing = false;
        },

        async captureTabletSignature(wire) {
            if (!session || !this.capturing || this.locked) return;
            const current = session;
            this.captureError = '';
            this.preparing = true;
            let file;
            try {
                file = await current.capture();
            } catch (error) {
                if (session !== current) return;
                this.stopCapture();
                this.captureError = error instanceof CaptureError ? error.message : unavailable;
                return;
            }
            if (session !== current) return;
            if (!file) {
                this.captureError = 'La tableta no registró trazos. Firma en el digitalizador e intenta de nuevo.';
                this.preparing = false;
                return;
            }
            this.stopCapture();
            this.uploadSignature(wire, file);
        },

        clearCanvas() {
            const canvas = this.$refs.signatureCanvas;
            canvas.getContext('2d')?.clearRect(0, 0, canvas.width, canvas.height);
            this.drawing = this.hasTouchSignature = false;
        },

        selectMode(mode) {
            if (this.captureMode === mode || this.locked) return;
            this.stopCapture();
            this.clearCanvas();
            this.clearUploadedPreview();
            this.captureMode = mode;
            this.captureError = this.uploadError = '';
        },

        pointerPosition(event) {
            const canvas = this.$refs.signatureCanvas;
            const bounds = canvas.getBoundingClientRect();
            return {
                x: (event.clientX - bounds.left) * canvas.width / bounds.width,
                y: (event.clientY - bounds.top) * canvas.height / bounds.height,
            };
        },

        startTouchDrawing(event) {
            if (this.captureMode !== 'touch' || this.locked) return;
            const canvas = this.$refs.signatureCanvas;
            const context = canvas.getContext('2d');
            const point = this.pointerPosition(event);
            this.captureError = '';
            this.drawing = this.hasTouchSignature = true;
            context.lineWidth = 4;
            context.lineCap = context.lineJoin = 'round';
            context.strokeStyle = context.fillStyle = '#111827';
            context.beginPath();
            context.arc(point.x, point.y, context.lineWidth / 2, 0, Math.PI * 2);
            context.fill();
            context.beginPath();
            context.moveTo(point.x, point.y);
            canvas.setPointerCapture(event.pointerId);
        },

        drawTouch(event) {
            if (!this.drawing) return;
            const context = this.$refs.signatureCanvas.getContext('2d');
            const point = this.pointerPosition(event);
            context.lineTo(point.x, point.y);
            context.stroke();
        },

        endTouchDrawing(event) {
            if (!this.drawing) return;
            this.drawing = false;
            const canvas = this.$refs.signatureCanvas;
            if (canvas.hasPointerCapture(event.pointerId)) canvas.releasePointerCapture(event.pointerId);
        },

        async captureTouchSignature(wire) {
            if (this.captureMode !== 'touch' || !this.hasTouchSignature || this.locked) return;
            this.preparing = true;
            this.captureError = '';
            try {
                const file = await canvasFile(this.$refs.signatureCanvas);
                if (!destroyed && this.preparing) this.uploadSignature(wire, file);
            } catch {
                this.captureError = 'No se pudo preparar la imagen de la firma táctil.';
            } finally {
                this.preparing = false;
            }
        },

        clearUploadedPreview() {
            if (this.uploadedPreviewUrl) URL.revokeObjectURL(this.uploadedPreviewUrl);
            this.uploadedPreviewUrl = null;
        },

        selectSignatureFile(wire, event) {
            const image = event.target.files?.[0];
            event.target.value = '';
            if (!image || this.locked) return;
            this.captureError = '';
            this.clearUploadedPreview();
            this.uploadedPreviewUrl = URL.createObjectURL(image);
            this.uploadSignature(wire, image);
        },

        uploadSignature(wire, image) {
            this.uploadProgress = 0;
            this.uploadError = '';
            const fail = () => {
                this.uploadError = 'No se pudo cargar la firma. Intenta nuevamente.';
                this.uploadProgress = null;
            };
            try {
                wire.upload('signatureImage', image,
                    filename => {
                        this.uploadedFilename = filename;
                        this.uploadProgress = 100;
                    },
                    fail,
                    event => { this.uploadProgress = event.detail.progress; },
                    () => { this.uploadProgress = null; }
                );
            } catch {
                fail();
            }
        },

        clearSignature(wire) {
            if (this.capturing || this.connecting || this.preparing || this.removingUpload) return;
            this.clearCanvas();
            this.clearUploadedPreview();
            this.captureError = this.uploadError = '';
            if (this.uploadedFilename) {
                this.removingUpload = true;
                wire.removeUpload('signatureImage', this.uploadedFilename, () => {
                    this.uploadedFilename = this.uploadProgress = null;
                    this.removingUpload = false;
                });
            } else if (this.uploadProgress !== null) {
                wire.cancelUpload('signatureImage');
                this.uploadProgress = null;
            }
        },

        destroy() {
            destroyed = true;
            this.stopCapture();
            this.clearUploadedPreview();
        },
    };
}
