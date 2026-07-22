<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * PAGE 1: UTAMA (MAIN OVERVIEW) - LIGHT MINIMALIST
 * =========================================================
 */
require_once __DIR__ . '/header.php';
?>
<style>
    /* Sensor Dashboard Grid */
    .sensor-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 16px;
        margin-top: 20px;
    }

    .sensor-card {
        background: #ffffff;
        border: 1px solid var(--card-border);
        border-radius: 10px;
        padding: 20px;
        text-align: center;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.01);
    }

    .sensor-card:hover {
        border-color: #a1a1aa;
    }

    .sensor-card i {
        font-size: 20px;
        margin-bottom: 12px;
        color: var(--primary);
    }

    .sensor-card h4 {
        font-size: 11px;
        color: var(--text-muted);
        margin-bottom: 6px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .sensor-card p {
        font-size: 18px;
        font-weight: 700;
        font-family: var(--font-mono);
        color: var(--primary);
    }

    /* Predict progress circle */
    .circle-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 100%;
    }

    .circle-svg {
        width: 140px;
        height: 140px;
        transform: rotate(-90deg);
    }

    .circle-bg {
        fill: none;
        stroke: #e4e4e7;
        stroke-width: 10;
    }

    .circle-bar {
        fill: none;
        stroke: var(--primary);
        stroke-width: 10;
        stroke-linecap: round;
        stroke-dasharray: 377;
        stroke-dashoffset: 377;
        transition: stroke-dashoffset 0.8s ease;
    }

    .circle-text {
        position: absolute;
        font-size: 24px;
        font-weight: 700;
        font-family: var(--font-mono);
        color: var(--primary);
    }

    /* Buttons styling minimal B&W */
    .btn-group {
        display: flex;
        gap: 12px;
        margin-top: 15px;
    }

    .app-btn {
        flex: 1;
        padding: 12px 20px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 12.5px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.2s ease;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .btn-dark {
        background: #09090b;
        border: 1px solid #09090b;
        color: #ffffff;
    }
    .btn-dark:hover {
        background: #27272a;
        border-color: #27272a;
    }

    .btn-light {
        background: #ffffff;
        border: 1px solid var(--card-border);
        color: var(--primary);
    }
    .btn-light:hover {
        background: #f4f4f5;
        border-color: #a1a1aa;
    }

    /* Terminal Logs Console minimal dark style */
    .terminal {
        background: #09090b;
        border-radius: 8px;
        padding: 16px;
        font-family: var(--font-mono);
        font-size: 11.5px;
        height: 120px;
        overflow-y: auto;
        border: 1px solid #27272a;
        margin-top: 15px;
        color: #ffffff;
    }

    .terminal-line {
        margin-bottom: 6px;
        line-height: 1.4;
        border-left: 2px solid #52525b;
        padding-left: 8px;
    }
</style>

<!-- PAGE 1 CONTENT -->
<div id="utama" class="tab-content active">
    <!-- Statistics Counts -->
    <div class="grid-3">
        <div class="stat-card">
            <div class="stat-info">
                <h3>Total Sensor Logs</h3>
                <p id="db-sensor-count"><?php echo $sensorCount; ?></p>
            </div>
            <div class="stat-icon bg-primary"><i class="fa-solid fa-database"></i></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-info">
                <h3>Total BMKG Data</h3>
                <p id="db-bmkg-count"><?php echo $bmkgCount; ?></p>
            </div>
            <div class="stat-icon bg-primary"><i class="fa-solid fa-cloud-showers-water"></i></div>
        </div>
        
        <div class="stat-card">
            <div class="stat-info">
                <h3>Total Fused Samples</h3>
                <p id="db-fusion-count"><?php echo $fusionCount; ?></p>
            </div>
            <div class="stat-icon bg-primary"><i class="fa-solid fa-circle-nodes"></i></div>
        </div>
    </div>

    <!-- Telemetry & RF Prediction -->
    <div class="grid-3">
        <!-- Real-time Telemetry -->
        <div class="glass-container col-span-2">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono);">Telemetri Real-Time</h2>
                <div id="val-hybrid-badge" class="badge badge-normal">NORMAL</div>
            </div>
            
            <div class="sensor-grid">
                <div class="sensor-card">
                    <i class="fa-solid fa-temperature-half"></i>
                    <h4>Temperatur</h4>
                    <p id="val-temp">- °C</p>
                </div>
                <div class="sensor-card">
                    <i class="fa-solid fa-droplet"></i>
                    <h4>Kelembapan</h4>
                    <p id="val-hum">- %</p>
                </div>
                <div class="sensor-card">
                    <i class="fa-solid fa-gauge"></i>
                    <h4>Tekanan</h4>
                    <p id="val-press">- hPa</p>
                </div>
                <div class="sensor-card">
                    <i class="fa-solid fa-sun"></i>
                    <h4>LDR (ADC)</h4>
                    <p id="val-light">-</p>
                </div>
                <div class="sensor-card">
                    <i class="fa-solid fa-cloud-rain"></i>
                    <h4>Hujan (ADC)</h4>
                    <p id="val-rain">-</p>
                </div>
            </div>

            <div style="display: flex; justify-content: space-between; margin-top: 25px; font-size: 12px; color: var(--text-muted); border-top: 1px solid var(--card-border); padding-top: 15px; font-family: var(--font-mono);">
                <div>Trend Tekanan: <span id="val-trend-press" style="font-weight:600; color: var(--primary);">- hPa</span></div>
                <div>Delta Pressure: <span id="val-delta-press" style="font-weight:600; color: var(--primary);">- hPa</span></div>
                <div>Trend Kelembapan: <span id="val-trend-hum" style="font-weight:600; color: var(--primary);">- %</span></div>
                <div>Waktu Sync Perangkat: <span id="val-device-time" style="font-weight:600; color: var(--primary);">-</span></div>
            </div>
        </div>

        <!-- Prediction percentage radial circle -->
        <div class="glass-container">
            <h2 style="font-size: 14px; font-weight: 700; text-align: center; margin-bottom: 20px; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono);">Probabilitas Hujan (RF)</h2>
            <div class="circle-container">
                <div style="position: relative; display: flex; align-items: center; justify-content: center;">
                    <svg class="circle-svg">
                        <circle class="circle-bg" cx="70" cy="70" r="60"/>
                        <circle id="probability-bar" class="circle-bar" cx="70" cy="70" r="60"/>
                    </svg>
                    <div id="probability-text" class="circle-text">0%</div>
                </div>
                <div style="text-align: center; margin-top: 15px;">
                    <div style="font-size: 11px; color: var(--text-muted); margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.5px;">Keputusan Model:</div>
                    <div id="ml-prediction-label" style="font-size: 16px; font-weight: 700; color: var(--primary); font-family: var(--font-mono);">NORMAL</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Manual Controls & Console Logs -->
    <div class="grid-3">
        <div class="glass-container">
            <h2 style="font-size: 14px; font-weight: 700; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono);">Interupsi Manual (FR-05)</h2>
            <p style="font-size: 12.5px; color: var(--text-muted); margin-bottom: 15px;">Kendali paksa status aktuator buzzer secara manual.</p>
            <div style="display: flex; gap: 10px; margin-bottom: 20px;">
                <button id="btn-buzzer-auto" class="app-btn btn-light" onclick="setBuzzerOverride('AUTO')" style="flex:1;">AUTO</button>
                <button id="btn-buzzer-on" class="app-btn btn-dark" onclick="setBuzzerOverride('ON')" style="flex:1;">ON</button>
                <button id="btn-buzzer-off" class="app-btn btn-dark" onclick="setBuzzerOverride('OFF')" style="flex:1;">OFF</button>
            </div>

            <h2 style="font-size: 14px; font-weight: 700; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono); border-top: 1px solid rgba(0,0,0,0.05); padding-top: 15px;">Pemicu Schedulers</h2>
            <div class="btn-group">
                <button class="app-btn btn-light" onclick="triggerSync('bmkg')">
                    <i class="fa-solid fa-cloud-arrow-down"></i> Sync BMKG
                </button>
                <button class="app-btn btn-dark" onclick="triggerSync('fusion')">
                    <i class="fa-solid fa-circle-nodes"></i> Fusi Data
                </button>
            </div>
        </div>

        <div class="glass-container col-span-2">
            <h2 style="font-size: 14px; font-weight: 700; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono);">Terminal Konsol Sistem</h2>
            <div class="terminal" id="terminal-console">
                <div class="terminal-line">> Terminal log siap menerima perintah...</div>
            </div>
        </div>
    </div>

    <!-- Recent Telemetry History Log -->
    <div class="glass-container">
        <h2 style="font-size: 14px; font-weight: 700; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono);">10 Log Riwayat Sensor Terakhir</h2>
        <div class="table-wrapper">
            <table class="app-table">
                <thead>
                    <tr>
                        <th>Waktu Perangkat</th>
                        <th>Temp (°C)</th>
                        <th>Humidity (%)</th>
                        <th>Pressure (hPa)</th>
                        <th>LDR ADC</th>
                        <th>Rain ADC</th>
                        <th>Delta P (hPa)</th>
                        <th>Rule Status</th>
                        <th>RF Prob (%)</th>
                        <th>Hybrid Status</th>
                    </tr>
                </thead>
                <tbody id="sensor-history-rows">
                    <tr>
                        <td colspan="9" style="text-align: center;">Memuat data...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // Set active page title in layout
    document.getElementById('workspace-title').innerText = "Informasi Utama";
    document.getElementById('workspace-subtitle').innerText = "Ringkasan telemetri, prediksi cuaca, dan status sistem secara real-time";

    // Safe float parser to avoid Javascript crashes on null DB values
    function formatFloat(val, decimals = 1) {
        if (val === null || val === undefined || isNaN(parseFloat(val))) return '-';
        return parseFloat(val).toFixed(decimals);
    }

    // Add log line to console terminal
    function appendConsole(message) {
        const consoleBox = document.getElementById('terminal-console');
        if (consoleBox) {
            const time = new Date().toLocaleTimeString();
            consoleBox.innerHTML += `<div class="terminal-line">[${time}] ${message}</div>`;
            consoleBox.scrollTop = consoleBox.scrollHeight;
        }
    }

    // Radial circular prediction indicator progress
    function setPredictCircle(percentage) {
        const circle = document.getElementById('probability-bar');
        const percentText = document.getElementById('probability-text');
        if (!circle || !percentText) return;
        
        // Circumference for r=60 is 2*PI*r = 376.99 ~ 377
        const strokeDashoffset = 377 - (percentage / 100) * 377;
        circle.style.strokeDasharray = 377;
        circle.style.strokeDashoffset = strokeDashoffset;
        percentText.innerText = percentage.toFixed(0) + '%';
        
        // B&W Monochrome styling transitions
        if (percentage >= 75) {
            circle.style.stroke = '#ef4444'; // Red alert accent for high rain prob
        } else {
            circle.style.stroke = '#09090b'; // solid black for normal
        }
    }

    let lastHybridStatus = null;

    // Dynamic Real-time telemetry values feeding
    async function updateTelemetryValues() {
        const status = await checkDeviceHeartbeat();
        if (status) {
            document.getElementById('val-temp').innerText = formatFloat(status.temperature, 1) + ' °C';
            document.getElementById('val-hum').innerText = formatFloat(status.humidity, 1) + ' %';
            document.getElementById('val-press').innerText = formatFloat(status.pressure, 1) + ' hPa';
            document.getElementById('val-light').innerText = status.ldradc !== null ? status.ldradc : '-';
            document.getElementById('val-rain').innerText = status.rain_adc !== null ? status.rain_adc : '-';

            document.getElementById('val-trend-press').innerText = formatFloat(status.pressure_trend, 2) + ' hPa';
            document.getElementById('val-delta-press').innerText = formatFloat(status.delta_pressure, 2) + ' hPa';
            document.getElementById('val-trend-hum').innerText = formatFloat(status.humidity_trend, 2) + ' %';
            document.getElementById('val-device-time').innerText = status.last_seen || '-';

            setPredictCircle(parseFloat(status.rf_probability || 0.0));
            
            const mlLabel = document.getElementById('ml-prediction-label');
            mlLabel.innerText = status.prediction_label || 'NORMAL';
            mlLabel.style.color = (status.prediction_label === 'RAIN') ? '#ef4444' : 'var(--text-muted)';

            const hybridBadge = document.getElementById('val-hybrid-badge');
            hybridBadge.innerText = status.hybrid_status || 'NORMAL';
            hybridBadge.className = "badge";
            if (status.hybrid_status === 'NORMAL') hybridBadge.classList.add('badge-normal');
            else if (status.hybrid_status === 'WARNING') hybridBadge.classList.add('badge-warning');
            else if (status.hybrid_status === 'HIGH RISK') hybridBadge.classList.add('badge-highrisk');
            else if (status.hybrid_status === 'DANGER') hybridBadge.classList.add('badge-danger');

            // Web Push Notification Logic
            if (lastHybridStatus !== null && lastHybridStatus !== status.hybrid_status) {
                if (['WARNING', 'HIGH RISK', 'DANGER'].includes(status.hybrid_status)) {
                    if (Notification.permission === 'granted') {
                        new Notification("Peringatan Sistem Smart Drying", {
                            body: `Status berubah menjadi ${status.hybrid_status}!\nProbabilitas Hujan: ${formatFloat(status.rf_probability, 1)}%`,
                            icon: "/favicon.ico"
                        });
                    } else if (Notification.permission !== 'denied') {
                        Notification.requestPermission().then(permission => {
                            if (permission === 'granted') {
                                new Notification("Peringatan Sistem Smart Drying", {
                                    body: `Status berubah menjadi ${status.hybrid_status}!\nProbabilitas Hujan: ${formatFloat(status.rf_probability, 1)}%`,
                                    icon: "/favicon.ico"
                                });
                            }
                        });
                    }
                }
            }
            lastHybridStatus = status.hybrid_status;
        }
    }

    // Load 10 recent sensor records from DB
    async function loadHistoryTable() {
        try {
            const res = await fetch('api/sensor/history');
            if (res.ok) {
                const json = await res.json();
                const tableBody = document.getElementById('sensor-history-rows');
                if (!tableBody) return;
                tableBody.innerHTML = '';

                if (!json.data || json.data.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="9" style="text-align: center;">Belum ada riwayat telemetri.</td></tr>';
                    return;
                }

                const recentData = json.data.slice(0, 10);
                recentData.forEach(row => {
                    const ruleColor = row.rule_status === 'NORMAL' ? 'var(--text-main)' : 'var(--text-muted)';
                    const hybridColor = row.hybrid_status === 'NORMAL' ? 'var(--text-main)' : 'var(--primary)';
                    tableBody.innerHTML += `
                        <tr>
                            <td>${row.device_timestamp}</td>
                            <td>${formatFloat(row.temperature, 1)} °C</td>
                            <td>${formatFloat(row.humidity, 1)} %</td>
                            <td>${formatFloat(row.pressure, 1)} hPa</td>
                            <td>${row.ldradc !== null ? row.ldradc : '-'}</td>
                            <td>${row.rain_adc !== null ? row.rain_adc : '-'}</td>
                            <td>${formatFloat(row.delta_pressure, 2)} hPa</td>
                            <td><span style="font-weight: 600; color: ${ruleColor};">${row.rule_status}</span></td>
                            <td>${formatFloat(row.rf_probability, 1)}%</td>
                            <td><span style="font-weight: 600; color: ${hybridColor};">${row.hybrid_status}</span></td>
                        </tr>
                    `;
                });
            }
        } catch (e) {
            console.error("Failed to load history table:", e);
        }
    }

    // Action controls synchronization buttons
    async function triggerSync(type) {
        appendConsole(`Memicu perintah sinkronisasi ${type.toUpperCase()}...`);
        let url = (type === 'bmkg') ? 'api/bmkg/fetch' : 'api/fusion/process';
        try {
            const res = await fetch(url, { method: 'POST' });
            const json = await res.json();
            if (json.success) {
                appendConsole(`SUKSES: ${json.message || 'Sinkronisasi berhasil.'}`);
                loadHistoryTable();
                
                // Refresh counts
                const sCount = await fetch('api/sensor/count').then(r => r.json());
                const bCount = await fetch('api/bmkg/count').then(r => r.json());
                if (sCount.success) document.getElementById('db-sensor-count').innerText = sCount.total;
                if (bCount.success) document.getElementById('db-bmkg-count').innerText = bCount.total;
            } else {
                appendConsole(`GAGAL: ${json.message || 'Terjadi kesalahan server.'}`);
            }
        } catch(e) {
            appendConsole(`KESALAHAN: Gagal terhubung ke API backend. ${e.message}`);
        }
    }

    async function setBuzzerOverride(mode) {
        appendConsole(`Mengirim perintah kendali manual BUZZER: ${mode}...`);
        try {
            const res = await fetch('api/buzzer_override.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ mode: mode })
            });
            const json = await res.json();
            if (json.success) {
                appendConsole(`SUKSES: ${json.message}`);
                // update button styles
                document.getElementById('btn-buzzer-auto').className = (mode === 'AUTO') ? 'app-btn btn-light' : 'app-btn btn-dark';
                document.getElementById('btn-buzzer-on').className = (mode === 'ON') ? 'app-btn btn-light' : 'app-btn btn-dark';
                document.getElementById('btn-buzzer-off').className = (mode === 'OFF') ? 'app-btn btn-light' : 'app-btn btn-dark';
            } else {
                appendConsole(`GAGAL: ${json.message}`);
            }
        } catch(e) {
            appendConsole(`KESALAHAN: ${e.message}`);
        }
    }

    async function triggerSimulation() {
        if (!confirm("PERINGATAN: Ini akan menghapus seluruh data yang ada dan melakukan komputasi berat 2000 data. Apakah Anda yakin?")) return;
        
        appendConsole("MEMULAI MESIN WAKTU SIMULASI 2000 DATA... (Proses ini akan memakan waktu)");
        
        try {
            const res = await fetch('/simulate_pipeline.php', { method: 'GET' });
            const text = await res.text();
            appendConsole("SIMULASI SELESAI!");
            console.log(text);
            loadHistoryTable();
        } catch(e) {
            appendConsole(`KESALAHAN SIMULASI: ${e.message}`);
        }
    }

    // Run updates
    window.addEventListener('DOMContentLoaded', () => {
        appendConsole("Dasbor pemantauan utama diinisialisasi.");
        updateTelemetryValues();
        loadHistoryTable();
        
        setInterval(updateTelemetryValues, 3000);
        setInterval(loadHistoryTable, 10000);
    });
</script>
<?php
require_once __DIR__ . '/footer.php';
?>
