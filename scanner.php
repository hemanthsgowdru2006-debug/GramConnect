<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$pageTitle = t('scanner_title');
include __DIR__ . '/header.php';
?>

<div class="page-header">
    <div>
        <p class="eyebrow"><?= e(t('app_tagline')) ?></p>
        <h1><?= e(t('scanner_title')) ?></h1>
        <p><?= e(t('scanner_subtitle')) ?></p>
    </div>
</div>

<div class="grid-asymmetric">
    <section class="panel" style="text-align:center;">
        <div id="reader" aria-label="QR Code camera preview"></div>
        <div id="scan-status" class="alert alert-info" role="status" aria-live="polite" style="text-align:left;margin-top:14px;">
            <span id="scan-result-text"><?= e(t('scanner_status_ready')) ?></span>
        </div>

        <div id="scan-action-box" style="display:none;margin:12px 0;">
            <a id="scan-open-btn" class="btn btn-accent" href="#"><?= e(t('scanner_open_link')) ?></a>
            <p id="scan-preview-url" class="small muted" style="word-break:break-all;margin:8px 0 0;"></p>
        </div>

        <div class="btn-group" style="justify-content:center;margin-top:14px;">
            <button type="button" class="btn" id="start-scan"><?= e(t('scanner_start')) ?></button>
            <button type="button" class="btn btn-secondary" id="switch-cam" style="display:none;"><?= e(t('scanner_switch')) ?></button>
            <button type="button" class="btn btn-danger" id="stop-scan" disabled><?= e(t('scanner_stop')) ?></button>
        </div>
    </section>

    <div>
        <section class="panel">
            <h2><?= e(t('scanner_instructions_title')) ?></h2>
            <ol class="clean-list">
                <li><?= e(t('scanner_inst_1')) ?></li>
                <li><?= e(t('scanner_inst_2')) ?></li>
                <li><?= e(t('scanner_inst_3')) ?></li>
                <li><?= e(t('scanner_inst_4')) ?></li>
            </ol>
        </section>

        <section class="panel">
            <h2><?= e(t('scanner_manual_title')) ?></h2>
            <p class="small muted"><?= e(t('scanner_manual_desc')) ?></p>
            <form method="get" action="track.php">
                <div class="form-group">
                    <label for="manual-ticket"><?= e(t('track_input_label')) ?></label>
                    <input id="manual-ticket" type="text" name="ticket" placeholder="<?= e(t('track_input_placeholder')) ?>" maxlength="30" required>
                </div>
                <button type="submit" class="btn btn-accent" style="width:100%;"><?= e(t('track_btn')) ?></button>
            </form>
        </section>
    </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
(function () {
    'use strict';

    const MSG = {
        ready: <?= json_encode(t('scanner_status_ready')) ?>,
        requesting: <?= json_encode(t('scanner_status_requesting')) ?>,
        scanning: <?= json_encode(t('scanner_status_scanning')) ?>,
        stopped: <?= json_encode(t('scanner_status_stopped')) ?>,
        libError: <?= json_encode(t('scanner_status_lib_error')) ?>,
        noHttps: <?= json_encode(t('scanner_status_no_https')) ?>,
        noCamera: <?= json_encode(t('scanner_status_no_camera')) ?>,
        denied: <?= json_encode(t('scanner_status_denied')) ?>,
        error: <?= json_encode(t('scanner_status_error')) ?>,
        detected: <?= json_encode(t('scanner_status_detected')) ?>,
        unsafe: <?= json_encode(t('scanner_unsafe_content')) ?>,
        ticketFound: <?= json_encode(t('scanner_ticket_found')) ?>,
        openLink: <?= json_encode(t('scanner_open_link')) ?>,
        retry: <?= json_encode(t('scanner_retry')) ?>
    };

    const statusBox = document.getElementById('scan-status');
    const resultText = document.getElementById('scan-result-text');
    const actionBox = document.getElementById('scan-action-box');
    const openBtn = document.getElementById('scan-open-btn');
    const previewUrl = document.getElementById('scan-preview-url');
    const startBtn = document.getElementById('start-scan');
    const stopBtn = document.getElementById('stop-scan');
    const switchBtn = document.getElementById('switch-cam');

    let scanner = null;
    let cameras = [];
    let currentCamIdx = 0;
    let isRunning = false;

    function setStatus(msg, type) {
        resultText.textContent = msg;
        statusBox.className = 'alert alert-' + (type || 'info');
    }

    function hideAction() {
        actionBox.style.display = 'none';
        openBtn.href = '#';
        previewUrl.textContent = '';
    }

    function isSecureContextSupported() {
        return window.isSecureContext || location.hostname === 'localhost' || location.hostname === '127.0.0.1';
    }

    async function stopCamera(updateMsg) {
        if (scanner && isRunning) {
            try {
                await scanner.stop();
            } catch (e) {}
            isRunning = false;
        }
        stopBtn.disabled = true;
        startBtn.disabled = false;
        if (updateMsg) setStatus(MSG.stopped, 'info');
    }

    function handleDecoded(raw) {
        const text = String(raw || '').trim();
        stopCamera(false);
        hideAction();

        // Check if QR contains a direct GramConnect ticket number (e.g. GC261219A1B2C3)
        if (/^GC[0-9]{6}[A-F0-9]{6}$/i.test(text)) {
            const ticket = text.toUpperCase();
            setStatus(MSG.ticketFound.replace('{ticket}', ticket), 'success');
            openBtn.href = 'track.php?ticket=' + encodeURIComponent(ticket);
            openBtn.textContent = MSG.openLink + ' (' + ticket + ')';
            previewUrl.textContent = 'track.php?ticket=' + ticket;
            actionBox.style.display = 'block';
            return;
        }

        // Validate HTTP/HTTPS URL strictly (never javascript:, data:, etc.)
        let parsed = null;
        try {
            parsed = new URL(text, location.href);
        } catch (e) {
            setStatus(MSG.unsafe, 'warning');
            previewUrl.textContent = text;
            actionBox.style.display = 'block';
            openBtn.style.display = 'none';
            return;
        }

        if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
            openBtn.style.display = 'inline-flex';
            openBtn.href = parsed.href;
            openBtn.textContent = MSG.openLink;
            previewUrl.textContent = parsed.href;
            actionBox.style.display = 'block';
            setStatus(MSG.detected, 'success');
        } else {
            openBtn.style.display = 'none';
            previewUrl.textContent = text;
            actionBox.style.display = 'block';
            setStatus(MSG.unsafe, 'warning');
        }
    }

    async function startCamera() {
        hideAction();
        if (!window.Html5Qrcode) {
            setStatus(MSG.libError, 'error');
            return;
        }
        if (!isSecureContextSupported() || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus(MSG.noHttps, 'error');
            return;
        }

        setStatus(MSG.requesting, 'info');
        startBtn.disabled = true;

        try {
            if (!scanner) {
                scanner = new Html5Qrcode('reader');
            }
            if (!cameras.length) {
                cameras = await Html5Qrcode.getCameras();
                if (!cameras.length) {
                    setStatus(MSG.noCamera, 'error');
                    startBtn.disabled = false;
                    startBtn.textContent = MSG.retry;
                    return;
                }
                const backIdx = cameras.findIndex(c => /back|rear|environment/i.test(c.label || ''));
                currentCamIdx = backIdx >= 0 ? backIdx : 0;
                switchBtn.style.display = cameras.length > 1 ? 'inline-flex' : 'none';
            }

            await scanner.start(
                cameras[currentCamIdx].id,
                { fps: 10, qrbox: { width: 230, height: 230 } },
                handleDecoded,
                function () {}
            );
            isRunning = true;
            stopBtn.disabled = false;
            setStatus(MSG.scanning, 'success');
        } catch (err) {
            isRunning = false;
            startBtn.disabled = false;
            startBtn.textContent = MSG.retry;
            const msg = String((err && err.message) || err || '');
            if (/permission|denied|notallowed/i.test(msg)) {
                setStatus(MSG.denied, 'error');
            } else if (/notfound|no camera/i.test(msg)) {
                setStatus(MSG.noCamera, 'error');
            } else {
                setStatus(MSG.error + (msg ? ' (' + msg + ')' : ''), 'error');
            }
        }
    }

    startBtn.addEventListener('click', startCamera);
    stopBtn.addEventListener('click', function () { stopCamera(true); });
    switchBtn.addEventListener('click', async function () {
        if (cameras.length < 2) return;
        currentCamIdx = (currentCamIdx + 1) % cameras.length;
        await stopCamera(false);
        await startCamera();
    });

    if (!window.Html5Qrcode) {
        setStatus(MSG.libError, 'warning');
    } else if (!isSecureContextSupported()) {
        setStatus(MSG.noHttps, 'warning');
    }
})();
</script>

<?php include __DIR__ . '/footer.php'; ?>
