<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * PAGE 3: INFO BMKG - LIGHT MINIMALIST 7-METRICS
 * =========================================================
 */
require_once __DIR__ . '/header.php';
?>
<style>
    /* Sensor Dashboard Grid */
    .sensor-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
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

    .log-section-title {
        font-size: 14px;
        font-weight: 700;
        text-transform: uppercase;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-family: var(--font-mono);
    }
</style>

<div id="bmkg" class="tab-content active">
    <!-- Latest Forecast Info (7 metrics from skripsi) -->
    <div class="glass-container">
        <h2 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono); margin-bottom: 15px;">Prakiraan Cuaca BMKG Terkini (7 Parameter Makroklimat)</h2>
        <div class="sensor-grid">
            <div class="sensor-card">
                <i class="fa-solid fa-cloud-sun"></i>
                <h4>Kondisi Cuaca</h4>
                <p id="bmkg-latest-desc">-</p>
            </div>
            <div class="sensor-card">
                <i class="fa-solid fa-temperature-three-quarters"></i>
                <h4>Suhu Regional</h4>
                <p id="bmkg-latest-temp">- °C</p>
            </div>
            <div class="sensor-card">
                <i class="fa-solid fa-droplet-slash"></i>
                <h4>Kelembapan Regional</h4>
                <p id="bmkg-latest-hum">- %</p>
            </div>
            <div class="sensor-card">
                <i class="fa-solid fa-cloud"></i>
                <h4>Tutupan Awan</h4>
                <p id="bmkg-latest-cloud">- %</p>
            </div>
            <div class="sensor-card">
                <i class="fa-solid fa-wind"></i>
                <h4>Kecepatan Angin</h4>
                <p id="bmkg-latest-wind">- Knot</p>
            </div>
            <div class="sensor-card">
                <i class="fa-solid fa-compass"></i>
                <h4>Arah Angin</h4>
                <p id="bmkg-latest-dir">- °</p>
            </div>
            <div class="sensor-card" style="grid-column: span 2;">
                <i class="fa-solid fa-eye"></i>
                <h4>Jarak Pandang (Visibility)</h4>
                <p id="bmkg-latest-vis">- Km</p>
            </div>
        </div>
    </div>

    <!-- BMKG Logs History -->
    <div class="glass-container">
        <div class="log-section-title">
            <i class="fa-solid fa-cloud-sun" style="color: var(--primary);"></i>
            <span>Log Riwayat Sinkronisasi Cuaca BMKG</span>
        </div>
        <div class="table-wrapper">
            <table class="app-table">
                <thead>
                    <tr>
                        <th style="width: 20%;">Waktu Server</th>
                        <th style="width: 15%;">Log Level</th>
                        <th>Pesan Aktivitas</th>
                    </tr>
                </thead>
                <tbody id="bmkg-log-history-rows">
                    <tr><td colspan="3" style="text-align: center;">Memuat riwayat log...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.getElementById('workspace-title').innerText = "Informasi Cuaca BMKG";
    document.getElementById('workspace-subtitle').innerText = "Hasil sinkronisasi data prakiraan cuaca dari BMKG untuk Desa/Kelurahan";

    // Load Latest BMKG forecast metrics
    async function loadBMKGForecastData() {
        try {
            const res = await fetch('api/bmkg/latest');
            if (res.ok) {
                const json = await res.json();
                if (json.success && json.data) {
                    const d = json.data;
                    document.getElementById('bmkg-latest-desc').innerText = d.weather_desc;
                    document.getElementById('bmkg-latest-temp').innerText = parseFloat(d.temperature).toFixed(1) + ' °C';
                    document.getElementById('bmkg-latest-hum').innerText = parseFloat(d.humidity).toFixed(1) + ' %';
                    document.getElementById('bmkg-latest-cloud').innerText = parseFloat(d.cloud_cover).toFixed(1) + ' %';
                    document.getElementById('bmkg-latest-wind').innerText = parseFloat(d.wind_speed).toFixed(1) + ' Knot';
                    document.getElementById('bmkg-latest-dir').innerText = d.wind_direction + ' °';
                    document.getElementById('bmkg-latest-vis').innerText = parseFloat(d.visibility).toFixed(1) + ' Km';
                }
            }
        } catch (e) {
            console.error("Failed to load BMKG forecasts:", e);
        }
    }

    // Load logs
    async function loadBMKGLogHistory() {
        try {
            const res = await fetch(`/api/logs?source=BMKG&limit=50`);
            if (res.ok) {
                const json = await res.json();
                const tableBody = document.getElementById('bmkg-log-history-rows');
                if (!tableBody) return;
                tableBody.innerHTML = '';

                if (!json.data || json.data.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="3" style="text-align: center;">Belum ada catatan log historis.</td></tr>';
                    return;
                }

                json.data.forEach(log => {
                    let levelColor = 'var(--text-main)';
                    if (log.log_level === 'SUCCESS') levelColor = 'var(--success)';
                    else if (log.log_level === 'ERROR') levelColor = 'var(--danger)';
                    else if (log.log_level === 'WARNING') levelColor = 'var(--warning)';

                    tableBody.innerHTML += `
                        <tr>
                            <td>${log.created_at}</td>
                            <td><span class="badge" style="background: rgba(0,0,0,0.02); color: ${levelColor}; border: 1px solid ${levelColor};">${log.log_level}</span></td>
                            <td>${log.message}</td>
                        </tr>
                    `;
                });
            }
        } catch (e) {
            console.error("Failed to load history logs:", e);
        }
    }

    // Initialization
    window.addEventListener('DOMContentLoaded', () => {
        loadBMKGForecastData();
        loadBMKGLogHistory();
        setInterval(loadBMKGForecastData, 10000);
        setInterval(loadBMKGLogHistory, 10000);
    });
</script>
<?php
require_once __DIR__ . '/footer.php';
?>
