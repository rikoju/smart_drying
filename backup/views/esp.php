<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * PAGE: LOG DATA SENSOR ESP32
 * =========================================================
 */
$current_page = 'esp.php';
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
    .badge-rain { background: #eff6ff; color: #2563eb; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
    .badge-normal { background: #f0fdf4; color: #16a34a; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
    .badge-warn { background: #fefce8; color: #ca8a04; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
    .badge-danger { background: #fef2f2; color: #dc2626; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
</style>

<div class="glass-container">
    <div class="log-section-title">
        <i class="fa-solid fa-microchip" style="color: var(--primary);"></i>
        <span>Log Data Sensor ESP32 Real-Time</span>
    </div>
    <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 20px;">
        Seluruh data telemetri yang dikirim oleh perangkat ESP32 (DHT22, BMP180, LDR, Rain Sensor). 
        Setiap 15 menit, ESP32 membaca dan mengirimkan data ke server.
    </p>

    <!-- Filter -->
    <div style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; background: rgba(0,0,0,0.02); padding: 15px; border-radius: 8px;">
        <div>
            <label style="font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 4px;">Dari Tanggal</label>
            <input type="date" id="esp-start" style="padding: 8px 12px; border: 1px solid var(--card-border); border-radius: 6px; font-size: 13px;">
        </div>
        <div>
            <label style="font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 4px;">Sampai Tanggal</label>
            <input type="date" id="esp-end" style="padding: 8px 12px; border: 1px solid var(--card-border); border-radius: 6px; font-size: 13px;">
        </div>
        <div style="align-self: flex-end;">
            <button onclick="loadESPData()" class="app-btn btn-dark" style="padding: 8px 20px; border: none; cursor: pointer;">
                <i class="fa-solid fa-magnifying-glass"></i> Filter
            </button>
        </div>
        <div style="align-self: flex-end;">
            <button onclick="exportCSV()" class="app-btn btn-light" style="padding: 8px 20px; border: 1px solid var(--card-border); cursor: pointer;">
                <i class="fa-solid fa-download"></i> Export CSV
            </button>
        </div>
        <div style="margin-left: auto; align-self: flex-end; font-size: 12px; color: var(--text-muted);" id="esp-count-info">
            Memuat data...
        </div>
    </div>

    <div style="overflow-x: auto; border: 1px solid var(--card-border); border-radius: 8px;">
        <table class="app-table" id="esp-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Waktu Sensor</th>
                    <th>Suhu (°C)</th>
                    <th>Kelembapan (%)</th>
                    <th>Tekanan (hPa)</th>
                    <th>Delta P (hPa)</th>
                    <th>LDR (ADC)</th>
                    <th>Hujan (ADC)</th>
                    <th>Rule Status</th>
                    <th>RF Prob (%)</th>
                    <th>Hybrid Status</th>
                </tr>
            </thead>
            <tbody id="esp-table-body">
                <tr><td colspan="11" style="text-align:center; padding: 30px; color: var(--text-muted);">
                    <i class="fa-solid fa-spinner fa-spin"></i> Memuat data sensor...
                </td></tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div id="esp-pagination" style="display: flex; justify-content: center; gap: 8px; margin-top: 20px; flex-wrap: wrap;"></div>
</div>

<script>
let espAllData = [];
let espPage = 1;
const espPerPage = 50;

async function loadESPData() {
    const start = document.getElementById('esp-start').value;
    const end = document.getElementById('esp-end').value;
    let url = 'api/sensor/history?limit=2000';
    if (start) url += `&start_date=${start}`;
    if (end) url += `&end_date=${end}`;

    document.getElementById('esp-table-body').innerHTML = '<tr><td colspan="11" style="text-align:center;padding:30px;color:var(--text-muted);"><i class="fa-solid fa-spinner fa-spin"></i> Memuat...</td></tr>';
    
    try {
        const res = await fetch(url);
        const json = await res.json();
        espAllData = json.data || [];
        espPage = 1;
        renderESPTable();
    } catch(e) {
        document.getElementById('esp-table-body').innerHTML = '<tr><td colspan="11" style="text-align:center;color:red;">Gagal memuat data.</td></tr>';
    }
}

function renderESPTable() {
    const tbody = document.getElementById('esp-table-body');
    const start = (espPage - 1) * espPerPage;
    const pageData = espAllData.slice(start, start + espPerPage);
    
    document.getElementById('esp-count-info').innerText = `Total: ${espAllData.length} data | Halaman ${espPage}/${Math.ceil(espAllData.length/espPerPage)}`;

    if (pageData.length === 0) {
        tbody.innerHTML = '<tr><td colspan="11" style="text-align:center;padding:30px;color:var(--text-muted);">Tidak ada data.</td></tr>';
        return;
    }

    tbody.innerHTML = pageData.map((row, i) => {
        const hybridClass = row.hybrid_status === 'DANGER' ? 'badge-danger' :
                            row.hybrid_status === 'HIGH RISK' ? 'badge-warn' :
                            row.hybrid_status === 'WARNING' ? 'badge-warn' : 'badge-normal';
        const ruleClass = row.rule_status === 'DANGER' ? 'badge-danger' :
                          row.rule_status === 'WARNING' ? 'badge-warn' : 'badge-normal';
        const prob = parseFloat(row.rf_probability || 0).toFixed(1);
        return `<tr>
            <td>${start + i + 1}</td>
            <td style="white-space:nowrap;">${row.device_timestamp || row.created_at}</td>
            <td>${parseFloat(row.temperature||0).toFixed(1)}</td>
            <td>${parseFloat(row.humidity||0).toFixed(1)}</td>
            <td>${parseFloat(row.pressure||0).toFixed(1)}</td>
            <td>${parseFloat(row.delta_pressure||0).toFixed(2)}</td>
            <td>${row.ldradc ?? '-'}</td>
            <td>${row.rain_adc ?? '-'}</td>
            <td><span class="${ruleClass}">${row.rule_status || '-'}</span></td>
            <td><b>${prob}%</b></td>
            <td><span class="${hybridClass}">${row.hybrid_status || '-'}</span></td>
        </tr>`;
    }).join('');

    // Render pagination
    const totalPages = Math.ceil(espAllData.length / espPerPage);
    const pag = document.getElementById('esp-pagination');
    pag.innerHTML = '';
    for (let p = 1; p <= totalPages; p++) {
        const btn = document.createElement('button');
        btn.textContent = p;
        btn.style.cssText = `padding: 6px 12px; border-radius: 6px; border: 1px solid var(--card-border); cursor: pointer; font-size: 12px; background: ${p === espPage ? 'var(--primary)' : '#fff'}; color: ${p === espPage ? '#fff' : 'var(--text-main)'};`;
        btn.onclick = () => { espPage = p; renderESPTable(); };
        pag.appendChild(btn);
    }
}

function exportCSV() {
    if (espAllData.length === 0) { alert('Tidak ada data untuk diekspor.'); return; }
    const headers = ['No','Waktu','Suhu','Kelembapan','Tekanan','Delta P','LDR ADC','Rain ADC','Rule Status','RF Prob %','Hybrid Status'];
    const rows = espAllData.map((row, i) => [
        i+1,
        row.device_timestamp || row.created_at,
        parseFloat(row.temperature||0).toFixed(1),
        parseFloat(row.humidity||0).toFixed(1),
        parseFloat(row.pressure||0).toFixed(1),
        parseFloat(row.delta_pressure||0).toFixed(2),
        row.ldradc ?? '',
        row.rain_adc ?? '',
        row.rule_status || '',
        parseFloat(row.rf_probability||0).toFixed(1),
        row.hybrid_status || ''
    ]);
    const csv = [headers, ...rows].map(r => r.join(',')).join('\n');
    const a = document.createElement('a');
    a.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
    a.download = `log_esp32_${new Date().toISOString().slice(0,10)}.csv`;
    a.click();
}

window.addEventListener('DOMContentLoaded', loadESPData);
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
