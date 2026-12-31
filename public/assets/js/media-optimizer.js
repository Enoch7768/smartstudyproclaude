/**
 * SmartStudyPro Media Optimizer
 * Client-side image → WebP (≤100 KB target) and video → WebM (≤10 MB target).
 * Free, no server dependencies, graceful fallback — if conversion fails the
 * original file is uploaded instead.
 */
(function () {
    'use strict';

    const IMAGE_TARGET_BYTES = 100 * 1024;
    const VIDEO_TARGET_BYTES = 10 * 1024 * 1024;
    const MAX_IMAGE_DIMENSION = 2048;
    const VIDEO_MAX_DURATION_FOR_REALTIME = 300;
    const IMAGE_QUALITY_LADDER = [0.85, 0.75, 0.65, 0.55, 0.45, 0.35, 0.25, 0.15];

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    function canConvertImage(file) {
        return file.type.startsWith('image/') &&
               ['image/jpeg', 'image/png', 'image/webp', 'image/gif'].includes(file.type);
    }

    function canConvertVideo(file) {
        return file.type.startsWith('video/') &&
               ['video/mp4', 'video/webm', 'video/quicktime', 'video/x-matroska', 'video/x-msvideo'].includes(file.type);
    }

    function getWebPName(name) {
        return name.replace(/\.(jpe?g|png|gif|webp)$/i, '.webp');
    }

    function getWebMName(name) {
        return name.replace(/\.(mp4|mov|mkv|avi|webm)$/i, '.webm');
    }

    function loadImageBlob(blob) {
        return new Promise((resolve, reject) => {
            const url = URL.createObjectURL(blob);
            const img = new Image();
            img.onload = () => { URL.revokeObjectURL(url); resolve(img); };
            img.onerror = () => { URL.revokeObjectURL(url); reject(new Error('Failed to load image for compression')); };
            img.src = url;
        });
    }

    function loadVideoBlob(blob) {
        return new Promise((resolve, reject) => {
            const url = URL.createObjectURL(blob);
            const video = document.createElement('video');
            video.muted = true;
            video.preload = 'metadata';
            video.onloadedmetadata = () => { URL.revokeObjectURL(url); resolve(video); };
            video.onerror = () => { URL.revokeObjectURL(url); reject(new Error('Failed to load video for conversion')); };
            video.src = url;
        });
    }

    function getCanvasContext(width, height) {
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d', { alpha: true, willReadFrequently: false });
        return { canvas, ctx };
    }

    function computeImageScale(originalWidth, originalHeight) {
        const maxDim = Math.max(originalWidth, originalHeight);
        if (maxDim <= MAX_IMAGE_DIMENSION) return 1;
        return MAX_IMAGE_DIMENSION / maxDim;
    }

    function tryImageToWebP(img, quality, scale) {
        const { canvas, ctx } = getCanvasContext(
            Math.round(img.width * scale),
            Math.round(img.height * scale)
        );
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
        return new Promise(resolve => {
            canvas.toBlob(blob => resolve(blob), 'image/webp', quality);
        });
    }

    // ----------------------------------------------------------------
    // Image optimization
    // ----------------------------------------------------------------

    async function optimizeImage(file, onProgress) {
        const originalBytes = file.size;
        if (originalBytes <= IMAGE_TARGET_BYTES && file.type === 'image/webp') {
            return { converted: false, note: 'Already WebP under 100 KB', originalBytes, outputBytes: originalBytes };
        }

        let img;
        try {
            img = await loadImageBlob(file);
        } catch (e) {
            return { converted: false, note: 'Image decode failed: ' + e.message, originalBytes, outputBytes: originalBytes, error: e };
        }

        const scale = computeImageScale(img.width, img.height);
        let bestBlob = null, bestQuality = 0, bestBytes = Infinity;

        for (const quality of IMAGE_QUALITY_LADDER) {
            if (onProgress) onProgress('Optimizing image (quality ' + Math.round(quality * 100) + '%)…', 0);
            const blob = await tryImageToWebP(img, quality, scale);
            if (!blob) continue;
            if (blob.size <= IMAGE_TARGET_BYTES) {
                bestBlob = blob;
                bestQuality = quality;
                bestBytes = blob.size;
                break;
            }
            if (blob.size < bestBytes) {
                bestBlob = blob;
                bestQuality = quality;
                bestBytes = blob.size;
            }
        }

        if (!bestBlob) {
            return { converted: false, note: 'Could not compress image under target', originalBytes, outputBytes: originalBytes };
        }

        // Keep original if the result is actually larger (very small source files)
        if (bestBytes >= originalBytes && originalBytes <= IMAGE_TARGET_BYTES) {
            return { converted: false, note: 'Original is already optimal', originalBytes, outputBytes: originalBytes };
        }

        const name = getWebPName(file.name);
        const newFile = new File([bestBlob], name, { type: 'image/webp', lastModified: Date.now() });

        return {
            converted: true,
            file: newFile,
            blob: bestBlob,
            originalBytes,
            outputBytes: bestBytes,
            quality: bestQuality,
            scale,
            dimensions: img.width + '×' + img.height + ' → ' + Math.round(img.width * scale) + '×' + Math.round(img.height * scale),
            note: 'Compressed ' + (originalBytes / 1024).toFixed(0) + ' KB → ' + (bestBytes / 1024).toFixed(0) + ' KB (WebP q' + Math.round(bestQuality * 100) + ')'
        };
    }

    // ----------------------------------------------------------------
    // Video optimization (single-pass, computed bitrate)
    // ----------------------------------------------------------------

    function findVideoMimeType() {
        if (!window.MediaRecorder) return null;
        const types = [
            'video/webm;codecs=vp9',
            'video/webm;codecs=vp8',
            'video/webm',
        ];
        for (const t of types) {
            if (MediaRecorder.isTypeSupported(t)) return t;
        }
        return null;
    }

    function computeTargetBitrateKbps(duration) {
        // 90% of target bytes to leave headroom for container overhead
        const targetBits = (VIDEO_TARGET_BYTES * 0.9 * 8) / Math.max(duration, 1);
        const kbps = Math.round(targetBits / 1000);
        return Math.max(100, Math.min(3000, kbps));
    }

    async function convertVideoToWebM(blob, mimeType, bitrateKbps, onProgress) {
        const video = document.createElement('video');
        video.muted = true;
        video.preload = 'auto';
        const url = URL.createObjectURL(blob);

        return new Promise((resolve, reject) => {
            video.onloadedmetadata = () => {
                URL.revokeObjectURL(url);
                const duration = video.duration;

                const videoStream = (video.captureStream)
                    ? video.captureStream(30)
                    : video.mozCaptureStream ? video.mozCaptureStream() : null;
                if (!videoStream) return reject(new Error('captureStream not supported'));

                // Wire up audio through Web Audio so the audio track reaches the recorder
                let audioContext = null, audioStream = null;
                try {
                    audioContext = new (window.AudioContext || window.webkitAudioContext)();
                    const source = audioContext.createMediaElementSource(video);
                    const dest = audioContext.createMediaStreamDestination();
                    source.connect(dest);
                    audioStream = dest.stream;
                } catch (e) {
                    audioContext = null;
                }

                const tracks = [...videoStream.getVideoTracks()];
                if (audioStream) tracks.push(...audioStream.getAudioTracks());
                const mixedStream = new MediaStream(tracks);

                const recorderOptions = {
                    mimeType,
                    videoBitsPerSecond: bitrateKbps * 1000,
                };
                if (audioStream) recorderOptions.audioBitsPerSecond = 128000;

                const recorder = new MediaRecorder(mixedStream, recorderOptions);
                const chunks = [];

                recorder.ondataavailable = e => { if (e.data && e.data.size > 0) chunks.push(e.data); };

                recorder.onstop = () => {
                    videoStream.getVideoTracks().forEach(t => t.stop());
                    if (audioContext) audioContext.close().catch(() => {});
                    const resultBlob = new Blob(chunks, { type: 'video/webm' });
                    resolve(resultBlob);
                };

                recorder.onerror = e => {
                    videoStream.getVideoTracks().forEach(t => t.stop());
                    if (audioContext) audioContext.close().catch(() => {});
                    reject(new Error('MediaRecorder error: ' + (e.error ? e.error.message : 'unknown')));
                };

                video.currentTime = 0;
                recorder.start(500);

                const updateProgress = () => {
                    if (video.ended) return;
                    if (onProgress) {
                        const pct = Math.min(99, Math.round((video.currentTime / duration) * 100));
                        onProgress('Converting to WebM (' + pct + '%)…', pct / 100);
                    }
                    requestAnimationFrame(updateProgress);
                };
                requestAnimationFrame(updateProgress);

                video.addEventListener('ended', () => {
                    setTimeout(() => {
                        if (recorder.state === 'recording') recorder.stop();
                    }, 200);
                }, { once: true });

                // Safety net: stop after duration + 5 s even if 'ended' doesn't fire
                setTimeout(() => {
                    if (recorder.state === 'recording') {
                        video.pause();
                        recorder.stop();
                    }
                }, (duration + 5) * 1000);

                video.play().catch(err => {
                    videoStream.getVideoTracks().forEach(t => t.stop());
                    if (audioContext) audioContext.close().catch(() => {});
                    reject(new Error('Could not play video for conversion: ' + err.message));
                });
            };

            video.onerror = () => {
                URL.revokeObjectURL(url);
                reject(new Error('Video element failed to load'));
            };
            video.src = url;
        });
    }

    async function optimizeVideo(file, onProgress) {
        const originalBytes = file.size;
        if (originalBytes <= VIDEO_TARGET_BYTES && file.type === 'video/webm') {
            return { converted: false, note: 'Already WebM under 10 MB', originalBytes, outputBytes: originalBytes };
        }

        const mimeType = findVideoMimeType();
        if (!mimeType) {
            return { converted: false, note: 'WebM encoding not supported in this browser — uploading original', originalBytes, outputBytes: originalBytes };
        }

        let video;
        try {
            video = await loadVideoBlob(file);
        } catch (e) {
            return { converted: false, note: 'Video decode failed: ' + e.message, originalBytes, outputBytes: originalBytes, error: e };
        }

        const duration = video.duration;
        if (!duration || duration < 0.5) {
            return { converted: false, note: 'Video is too short to convert', originalBytes, outputBytes: originalBytes };
        }
        if (duration > VIDEO_MAX_DURATION_FOR_REALTIME) {
            return {
                converted: false,
                note: 'Video is ' + Math.round(duration / 60) + ' min — exceeds 5 min real-time conversion limit. Upload as-is.',
                originalBytes,
                outputBytes: originalBytes,
                warning: true
            };
        }

        const bitrateKbps = computeTargetBitrateKbps(duration);

        try {
            const blob = await convertVideoToWebM(file, mimeType, bitrateKbps, onProgress);
            if (!blob) return { converted: false, note: 'WebM conversion produced no data', originalBytes, outputBytes: originalBytes };

            // If the result is still over target, just accept the smallest we got
            const outputBytes = blob.size;
            const name = getWebMName(file.name);
            const newFile = new File([blob], name, { type: 'video/webm', lastModified: Date.now() });

            const note = outputBytes <= VIDEO_TARGET_BYTES
                ? 'Converted ' + (originalBytes / 1024 / 1024).toFixed(1) + ' MB → ' + (outputBytes / 1024 / 1024).toFixed(1) + ' MB (WebM ' + mimeType.split(';')[1] + ', ' + bitrateKbps + ' kbps)'
                : 'Converted to WebM (' + (outputBytes / 1024 / 1024).toFixed(1) + ' MB) — still above 10 MB target';

            return {
                converted: true,
                file: newFile,
                blob,
                originalBytes,
                outputBytes,
                bitrateKbps,
                duration: Math.round(duration),
                note
            };
        } catch (e) {
            return {
                converted: false,
                note: 'WebM conversion failed: ' + e.message + ' — uploading original',
                originalBytes,
                outputBytes: originalBytes,
                error: e,
                warning: true
            };
        }
    }

    // ----------------------------------------------------------------
    // Public API
    // ----------------------------------------------------------------

    window.SSPMediaOptimize = async function (file, onProgress) {
        if (!file || file.size < 1) return null;

        if (canConvertImage(file)) {
            return optimizeImage(file, onProgress);
        }
        if (canConvertVideo(file)) {
            return optimizeVideo(file, onProgress);
        }
        return { converted: false, note: 'Unsupported type for optimization', originalBytes: file.size, outputBytes: file.size };
    };

    window.SSPMediaOptimize.canOptimize = function (file) {
        return canConvertImage(file) || canConvertVideo(file);
    };
})();
