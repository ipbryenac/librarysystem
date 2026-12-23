import Alpine from 'alpinejs';

/**
 * Registration document scanner.
 *
 * Opens the phone/laptop camera, lets the reader line up their school ID,
 * captures a still into a canvas, and attaches the resulting JPEG to the
 * normal <input type="file"> with a DataTransfer. The server therefore only
 * receives an ordinary multipart upload — the same path as the file picker.
 */
const MAX_BYTES = 5 * 1024 * 1024;
const ACCEPTED_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

Alpine.data('documentScanner', () => ({
    open: false,
    starting: false,
    streaming: false,
    captured: false,
    attached: false,
    preparing: false,
    error: '',
    capturedImage: null,
    preview: null,
    previewIsPdf: false,
    fileName: '',
    fileSize: '',
    objectUrl: null,
    stream: null,
    lastFocus: null,

    openScanner() {
        this.lastFocus = document.activeElement;
        this.error = '';
        this.captured = false;
        this.capturedImage = null;
        this.open = true;

        this.$nextTick(() => {
            const panel = this.$refs.scannerPanel;
            if (panel && !panel.open) {
                panel.showModal();
            }
            this.startCamera();
        });
    },

    closeDialog() {
        const panel = this.$refs.scannerPanel;
        if (panel?.open) {
            panel.close();
        }
    },

    async startCamera() {
        this.error = '';

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            this.error = 'This browser cannot open the camera. Choose a file instead below.';
            return;
        }

        this.stopCamera();
        this.starting = true;

        try {
            this.stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: { ideal: 'environment' },
                    width: { ideal: 1920 },
                    height: { ideal: 1080 },
                },
                audio: false,
            });

            const video = this.$refs.video;
            video.srcObject = this.stream;
            await video.play().catch(() => {});
            this.streaming = true;
        } catch (error) {
            this.error = this.cameraErrorMessage(error);
        } finally {
            this.starting = false;
        }
    },

    cameraErrorMessage(error) {
        switch (error && error.name) {
            case 'NotAllowedError':
            case 'SecurityError':
                return 'Camera permission was blocked. Allow the camera, or choose a file instead.';
            case 'NotFoundError':
            case 'OverconstrainedError':
                return 'No camera was found on this device. Choose a file instead.';
            case 'NotReadableError':
                return 'The camera is busy in another app. Close it and try again, or choose a file.';
            default:
                return 'The camera could not start. Choose a file instead.';
        }
    },

    stopCamera() {
        if (this.stream) {
            this.stream.getTracks().forEach((track) => track.stop());
            this.stream = null;
        }

        if (this.$refs.video) {
            this.$refs.video.srcObject = null;
        }

        this.streaming = false;
    },

    capture() {
        const video = this.$refs.video;
        const canvas = this.$refs.canvas;

        if (!video || !canvas || !video.videoWidth) {
            this.error = 'The camera is still warming up. Try again in a moment.';
            return;
        }

        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;

        const context = canvas.getContext('2d');
        // A gentle contrast lift reads more like a scan, while keeping the
        // colours and fine print of the ID legible.
        context.filter = 'contrast(1.06) saturate(0.96)';
        context.drawImage(video, 0, 0, canvas.width, canvas.height);

        this.capturedImage = canvas.toDataURL('image/jpeg', 0.92);
        this.captured = true;
        this.stopCamera();
    },

    retake() {
        this.captured = false;
        this.capturedImage = null;
        this.startCamera();
    },

    useCapture() {
        const canvas = this.$refs.canvas;

        if (!canvas || this.preparing) {
            return;
        }

        this.preparing = true;
        this.error = '';

        canvas.toBlob((blob) => {
            this.preparing = false;

            if (!blob) {
                this.error = 'The scan could not be prepared. Please try again.';
                return;
            }

            const file = new File([blob], `student-document-${Date.now()}.jpg`, {
                type: 'image/jpeg',
            });

            if (this.attachFile(file, this.capturedImage)) {
                this.captured = false;
                this.capturedImage = null;
                this.open = false;
                this.closeDialog();
            }
        }, 'image/jpeg', 0.92);
    },

    closeScanner() {
        const wasOpen = this.open;
        this.stopCamera();
        this.open = false;
        this.captured = false;
        this.capturedImage = null;

        if (wasOpen) {
            this.closeDialog();
        }
    },

    onFileChange(event) {
        const file = event.target.files && event.target.files[0];

        if (!file) {
            this.clearFile();
            return;
        }

        const problem = this.validate(file);

        if (problem) {
            this.error = problem;
            event.target.value = '';
            return;
        }

        this.error = '';
        this.setPreview(file);
        this.fileName = file.name;
        this.fileSize = this.formatSize(file.size);
        this.attached = true;

        // A file chosen from inside the scanner replaces the camera view.
        const wasOpen = this.open;
        this.stopCamera();
        this.open = false;

        if (wasOpen) {
            this.closeDialog();
        }
    },

    attachFile(file, capturedPreview = null) {
        this.error = '';

        const problem = this.validate(file);

        if (problem) {
            this.error = problem;
            return false;
        }

        try {
            const transfer = new DataTransfer();
            transfer.items.add(file);
            this.$refs.fileInput.files = transfer.files;
        } catch (error) {
            this.error = 'This browser cannot attach the scan. Please choose a file instead.';
            return false;
        }

        this.setPreview(file, capturedPreview);
        this.fileName = file.name;
        this.fileSize = this.formatSize(file.size);
        this.attached = true;

        return true;
    },

    validate(file) {
        if (!ACCEPTED_TYPES.includes(file.type)) {
            return 'Please use a JPG, PNG, WebP or PDF file.';
        }

        if (file.size > MAX_BYTES) {
            return 'The document is larger than 5 MB. Please use a smaller photo or PDF.';
        }

        return '';
    },

    setPreview(file, dataUrl = null) {
        this.revokePreview();

        this.previewIsPdf = file.type === 'application/pdf';

        if (dataUrl) {
            this.preview = dataUrl;
        } else if (!this.previewIsPdf) {
            this.objectUrl = URL.createObjectURL(file);
            this.preview = this.objectUrl;
        } else {
            this.preview = null;
        }
    },

    clearFile() {
        this.revokePreview();

        if (this.$refs.fileInput) {
            this.$refs.fileInput.value = '';
        }

        this.preview = null;
        this.previewIsPdf = false;
        this.fileName = '';
        this.fileSize = '';
        this.attached = false;
        this.error = '';
    },

    revokePreview() {
        if (this.objectUrl) {
            URL.revokeObjectURL(this.objectUrl);
            this.objectUrl = null;
        }
    },

    formatSize(bytes) {
        if (bytes >= 1024 * 1024) {
            return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
        }

        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    },
}));
