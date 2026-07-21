<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * PAGE: DETAIL DATA FUSION
 * =========================================================
 */
require_once __DIR__ . '/header.php';
?>
<style>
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
    .data-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
    }
    .data-table th, .data-table td {
        padding: 8px;
        border: 1px solid var(--card-border);
        text-align: center;
    }
    .data-table th {
        background: rgba(0,0,0,0.02);
        color: var(--text-muted);
        text-transform: uppercase;
    }
    .sensor-col { background: rgba(0, 255, 0, 0.02); }
    .bmkg-col { background: rgba(0, 0, 255, 0.02); }
    .feature-col { background: rgba(255, 165, 0, 0.02); }
    .predict-col { background: rgba(255, 0, 255, 0.02); }
    .badge-normal { background: #f0fdf4; color: #16a34a; padding: 2px 6px; border-radius: 10px; font-size: 10px; font-weight: 700; }
    .badge-danger { background: #fef2f2; color: #dc2626; padding: 2px 6px; border-radius: 10px; font-size: 10px; font-weight: 700; }
</style>

<div id="fusion" class="tab-content active">
    <!-- Fusion History -->
    <div class="glass-container">
        <div class="log-section-title">
            <i class="fa-solid fa-link" style="color: var(--primary);"></i>
            <span>Detail Keseluruhan Data Fusion (Sensor Lokal + API BMKG)</span>
        </div>
        
        <!-- UI Filter & Export CSV -->
        <div style="margin-bottom: 20px; display: flex; gap: 15px; align-items: flex-end; background: rgba(0,0,0,0.02); padding: 15px; border-radius: 8px;">
            <div>
                <label style="display: block; font-size: 11px; margin-bottom: 5px; font-weight: bold; text-transform: uppercase;">TANGGAL AWAL</label>
                <input type="date" id="filter-start-date" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-family: var(--font-sans);">
            </div>
            <div>
                <label style="display: block; font-size: 11px; margin-bottom: 5px; font-weight: bold; text-transform: uppercase;">TANGGAL AKHIR</label>
                <input type="date" id="filter-end-date" style="padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-family: var(--font-sans);">
            </div>
            <div>
                <button onclick="loadFusionDetailHistory()" style="padding: 8px 15px; background: var(--primary); color: white; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; font-family: var(--font-sans);">Tampilkan Data</button>
            </div>
            <div style="margin-left: auto;">
                <button onclick="exportCSV()" style="padding: 8px 15px; background: #28a745; color: white; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; font-family: var(--font-sans);">Ekspor CSV</button>
            </div>
        </div>

        <div class="table-wrapper" style="overflow-x: auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th rowspan="2">Waktu Fusi</th>
                        <th colspan="5" class="sensor-col">Data Sensor (Real-time)</th>
                        <th colspan="7" class="bmkg-col">Data BMKG (Forecast)</th>
                        <th colspan="1" class="feature-col">Fitur Time-Series</th>
                        <th colspan="2" class="predict-col">Hasil Prediksi RF</th>
                    </tr>
                    <tr>
                        <th class="sensor-col">Temp (°C)</th>
                        <th class="sensor-col">Hum (%)</th>
                        <th class="sensor-col">Press (hPa)</th>
                        <th class="sensor-col">LDR</th>
                        <th class="sensor-col">Rain</th>
                        <th class="bmkg-col">Temp (°C)</th>
                        <th class="bmkg-col">Hum (%)</th>
                        <th class="bmkg-col">Wind (Knot)</th>
                        <th class="bmkg-col">Dir (°)</th>
                        <th class="bmkg-col">Cloud (%)</th>
                        <th class="bmkg-col">Vis (Km)</th>
                        <th class="bmkg-col">Precip (mm)</th>
                        <th class="feature-col">Delta Press</th>
                        <th class="predict-col">Prob (%)</th>
                        <th class="predict-col">Label</th>
                    </tr>
                </thead>
                <tbody id="fusion-detail-rows">
                    <tr><td colspan="16" style="text-align: center; padding: 20px;">Memuat detail data fusion...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.getElementById('workspace-title').innerText = "Detail Data Fusion";
    document.getElementById('workspace-subtitle').innerText = "Penjajaran titik-ke-titik dari data Sensor Lokal, Ekstraksi Fitur Time-Series, dan Prakiraan BMKG";

    async function loadFusionDetailHistory() {
        try {
            const start = document.getElementById('filter-start-date').value;
            const end = document.getElementById('filter-end-date').value;
            
            let url = 'api/fusion/history';
            // Note: Since we are using standard history API endpoint we need to add date support there, or we can just send query params
            const queryParams = new URLSearchParams();
            if (start) queryParams.append('start_date', start);
            if (end) queryParams.append('end_date', end);
            
            if (queryParams.toString()) {
                url += '?' + queryParams.toString();
            }

            const res = await fetch(url);
            if (res.ok) {
                const json = await res.json();
                const tbody = document.getElementById('fusion-detail-rows');
                if (!tbody) return;
                tbody.innerHTML = '';
                
                if (!json.success || !json.data || json.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="16" style="text-align: center; padding: 20px;">Belum ada data fusion tersedia.</td></tr>';
                    return;
                }

                json.data.forEach(item => {
                    const probVal = item.rf_probability !== null && item.rf_probability !== undefined ? parseFloat(item.rf_probability).toFixed(1) : '-';
                    const probStr = probVal !== '-' ? probVal + '%' : '-';
                    const labelClass = item.prediction_label === 'RAIN' ? 'badge-danger' : 'badge-normal';
                    
                    tbody.innerHTML += `
                        <tr>
                            <td style="font-weight: 600;">${item.created_at}</td>
                            
                            <!-- Sensor -->
                            <td class="sensor-col">${parseFloat(item.temperature).toFixed(1)}</td>
                            <td class="sensor-col">${parseFloat(item.humidity).toFixed(1)}</td>
                            <td class="sensor-col">${parseFloat(item.pressure).toFixed(1)}</td>
                            <td class="sensor-col">${item.ldradc}</td>
                            <td class="sensor-col">${item.rain_adc}</td>
                            
                            <!-- BMKG -->
                            <td class="bmkg-col">${parseFloat(item.bmkg_temperature).toFixed(1)}</td>
                            <td class="bmkg-col">${parseFloat(item.bmkg_humidity).toFixed(1)}</td>
                            <td class="bmkg-col">${parseFloat(item.bmkg_wind_speed).toFixed(1)}</td>
                            <td class="bmkg-col">${item.bmkg_wind_direction}</td>
                            <td class="bmkg-col">${parseFloat(item.bmkg_cloud_cover).toFixed(1)}</td>
                            <td class="bmkg-col">${parseFloat(item.bmkg_visibility).toFixed(1)}</td>
                            <td class="bmkg-col">${parseFloat(item.bmkg_precipitation).toFixed(1)}</td>
                            
                            <!-- Features -->
                            <td class="feature-col">${parseFloat(item.delta_pressure).toFixed(1)}</td>
                            
                            <!-- Predictions -->
                            <td class="predict-col"><b>${probStr}</b></td>
                            <td class="predict-col"><span class="${labelClass}">${item.prediction_label || '-'}</span></td>
                        </tr>
                    `;
                });
            }
        } catch(e) {
            console.error("Gagal memuat detail fusion", e);
        }
    }

    function exportCSV() {
        const start = document.getElementById('filter-start-date').value;
        const end = document.getElementById('filter-end-date').value;
        
        let url = 'api/export_csv.php';
        const queryParams = new URLSearchParams();
        if (start) queryParams.append('start_date', start);
        if (end) queryParams.append('end_date', end);
        
        if (queryParams.toString()) {
            url += '?' + queryParams.toString();
        }
        
        window.location.href = url;
    }

    window.addEventListener('DOMContentLoaded', () => {
        loadFusionDetailHistory();
        setInterval(loadFusionDetailHistory, 15000); // refresh 15s
    });
</script>
<?php require_once __DIR__ . '/footer.php'; ?>
