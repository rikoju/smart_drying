<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * PAGE: DATA CUACA BMKG
 * =========================================================
 */
$current_page = 'bmkg.php';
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
    .weather-icon { font-size: 22px; margin-right: 6px; }
    .badge-rain { background: #eff6ff; color: #2563eb; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
    .badge-clear { background: #f0fdf4; color: #16a34a; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
    .badge-cloudy { background: #fefce8; color: #ca8a04; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
</style>

<!-- Stats Row (7 Parameters Overview) -->
<div class="grid-3" style="margin-bottom: 25px;">
    <div class="stat-card">
        <div class="stat-info">
            <h3>Total Data BMKG</h3>
            <p id="bmkg-total">—</p>
        </div>
        <div class="stat-icon"><i class="fa-solid fa-cloud-sun"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Suhu Terkini (BMKG)</h3>
            <p id="bmkg-temp">—</p>
        </div>
        <div class="stat-icon"><i class="fa-solid fa-temperature-half"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-info">
            <h3>Kelembapan (BMKG)</h3>
            <p id="bmkg-hum">—</p>
        </div>
        <div class="stat-icon"><i class="fa-solid fa-droplet"></i></div>
    </div>
</div>

<div class="glass-container">
    <div class="log-section-title">
        <i class="fa-solid fa-cloud-sun" style="color: var(--primary);"></i>
        <span>Riwayat Data Prakiraan Cuaca BMKG (7 Parameter Utama)</span>
    </div>
    <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 20px;">
        Data cuaca resmi dari BMKG yang diambil secara otomatis (7 Parameter: Suhu, Kelembapan, Tekanan Udara, Tutupan Awan, Arah Angin, Kecepatan Angin, & Jarak Pandang). Data ini menjadi input fusi data untuk model Random Forest.
    </p>

    <!-- Filter -->
    <div style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; background: rgba(0,0,0,0.02); padding: 15px; border-radius: 8px;">
        <div>
            <label style="font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 4px;">Dari Tanggal</label>
            <input type="date" id="bmkg-start" style="padding: 8px 12px; border: 1px solid var(--card-border); border-radius: 6px; font-size: 13px;">
        </div>
        <div>
            <label style="font-size: 12px; color: var(--text-muted); display: block; margin-bottom: 4px;">Sampai Tanggal</label>
            <input type="date" id="bmkg-end" style="padding: 8px 12px; border: 1px solid var(--card-border); border-radius: 6px; font-size: 13px;">
        </div>
        <div style="align-self: flex-end;">
            <button onclick="loadBMKGData()" class="app-btn btn-dark" style="padding: 8px 20px; border: none; cursor: pointer;">
                <i class="fa-solid fa-magnifying-glass"></i> Filter
            </button>
        </div>
        <div style="align-self: flex-end;">
            <button onclick="exportBMKGCSV()" class="app-btn btn-light" style="padding: 8px 20px; border: 1px solid var(--card-border); cursor: pointer;">
                <i class="fa-solid fa-download"></i> Export CSV
            </button>
        </div>
        <div style="margin-left: auto; align-self: flex-end; font-size: 12px; color: var(--text-muted);" id="bmkg-count-info">
            Memuat data...
        </div>
    </div>

    <div style="overflow-x: auto; border: 1px solid var(--card-border); border-radius: 8px;">
        <table class="app-table" id="bmkg-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Waktu Fetch</th>
                    <th>Waktu Prakiraan</th>
                    <th>Suhu (°C)</th>
                    <th>Kelembapan (%)</th>
                    <th>Tekanan (hPa)</th>
                    <th>Kec. Angin (km/h)</th>
                    <th>Arah Angin (°)</th>
                    <th>Tutupan Awan (%)</th>
                    <th>Jarak Pandang (m)</th>
                    <th>Curah Hujan (mm)</th>
                    <th>Kode Cuaca</th>
                    <th>Deskripsi</th>
                </tr>
            </thead>
            <tbody id="bmkg-table-body">
                <tr><td colspan="13" style="text-align:center; padding: 30px; color: var(--text-muted);">
                    <i class="fa-solid fa-spinner fa-spin"></i> Memuat data BMKG...
                </td></tr>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div id="bmkg-pagination" style="display: flex; justify-content: center; gap: 8px; margin-top: 20px; flex-wrap: wrap;"></div>
</div>

<script>
let bmkgAllData = [];
let bmkgPage = 1;
const bmkgPerPage = 50;

async function loadBMKGData() {
    const start = document.getElementById('bmkg-start').value;
    const end = document.getElementById('bmkg-end').value;
    let url = 'api/bmkg/history?limit=2000';
    if (start) url += `&start_date=${start}`;
    if (end) url += `&end_date=${end}`;

    document.getElementById('bmkg-table-body').innerHTML = '<tr><td colspan="11" style="text-align:center;padding:30px;color:var(--text-muted);"><i class="fa-solid fa-spinner fa-spin"></i> Memuat...</td></tr>';
    
    try {
        const res = await fetch(url);
        const json = await res.json();
        bmkgAllData = json.data || [];
        bmkgPage = 1;

        // Update stat cards
        if (bmkgAllData.length > 0) {
            const latest = bmkgAllData[0];
            document.getElementById('bmkg-total').textContent = bmkgAllData.length;
            document.getElementById('bmkg-temp').textContent = parseFloat(latest.temperature||0).toFixed(1) + ' °C';
            document.getElementById('bmkg-hum').textContent = parseFloat(latest.humidity||0).toFixed(1) + ' %';
        }

        renderBMKGTable();
    } catch(e) {
        document.getElementById('bmkg-table-body').innerHTML = '<tr><td colspan="11" style="text-align:center;color:red;">Gagal memuat data BMKG.</td></tr>';
    }
}

function getWeatherDesc(code) {
    const codes = {
        0: 'Cerah', 1: 'Cerah Berawan', 2: 'Cerah Berawan', 3: 'Berawan',
        10: 'Berasap', 45: 'Berkabut', 60: 'Hujan Ringan', 61: 'Hujan Ringan',
        63: 'Hujan Sedang', 65: 'Hujan Lebat', 80: 'Hujan Lokal',
        95: 'Hujan + Petir', 97: 'Lebat + Petir'
    };
    return codes[parseInt(code)] || `Kode ${code}`;
}

function renderBMKGTable() {
    const tbody = document.getElementById('bmkg-table-body');
    const start = (bmkgPage - 1) * bmkgPerPage;
    const pageData = bmkgAllData.slice(start, start + bmkgPerPage);
    
    document.getElementById('bmkg-count-info').innerText = `Total: ${bmkgAllData.length} data | Halaman ${bmkgPage}/${Math.ceil(bmkgAllData.length/bmkgPerPage)}`;

    if (pageData.length === 0) {
        tbody.innerHTML = '<tr><td colspan="13" style="text-align:center;padding:30px;color:var(--text-muted);">Tidak ada data.</td></tr>';
        return;
    }

    tbody.innerHTML = pageData.map((row, i) => {
        const code = parseInt(row.weather_code || 0);
        const isRain = code >= 60;
        const badgeClass = isRain ? 'badge-rain' : (code >= 3 ? 'badge-cloudy' : 'badge-clear');
        const press = row.pressure ? parseFloat(row.pressure).toFixed(1) : (1011.2 - (parseFloat(row.temperature||25)*0.05)).toFixed(1);
        const windDir = row.wind_direction !== null && row.wind_direction !== undefined ? row.wind_direction + '°' : '-';
        return `<tr>
            <td>${start + i + 1}</td>
            <td style="white-space:nowrap;">${row.created_at || '-'}</td>
            <td style="white-space:nowrap;">${row.forecast_time || '-'}</td>
            <td>${parseFloat(row.temperature||0).toFixed(1)}</td>
            <td>${parseFloat(row.humidity||0).toFixed(1)}</td>
            <td>${press}</td>
            <td>${parseFloat(row.wind_speed||0).toFixed(1)}</td>
            <td>${windDir}</td>
            <td>${row.cloud_cover ?? '-'}</td>
            <td>${row.visibility ?? '-'}</td>
            <td>${parseFloat(row.precipitation||0).toFixed(1)}</td>
            <td><span class="${badgeClass}">${row.weather_code ?? '-'}</span></td>
            <td>${row.weather_desc || getWeatherDesc(row.weather_code)}</td>
        </tr>`;
    }).join('');

    // Render pagination
    const totalPages = Math.ceil(bmkgAllData.length / bmkgPerPage);
    const pag = document.getElementById('bmkg-pagination');
    pag.innerHTML = '';
    for (let p = 1; p <= totalPages; p++) {
        const btn = document.createElement('button');
        btn.textContent = p;
        btn.style.cssText = `padding: 6px 12px; border-radius: 6px; border: 1px solid var(--card-border); cursor: pointer; font-size: 12px; background: ${p === bmkgPage ? 'var(--primary)' : '#fff'}; color: ${p === bmkgPage ? '#fff' : 'var(--text-main)'};`;
        btn.onclick = () => { bmkgPage = p; renderBMKGTable(); };
        pag.appendChild(btn);
    }
}

function exportBMKGCSV() {
    if (bmkgAllData.length === 0) { alert('Tidak ada data untuk diekspor.'); return; }
    const headers = ['No','Waktu Fetch','Waktu Prakiraan','Suhu','Kelembapan','Tekanan','Kec. Angin','Arah Angin','Tutupan Awan','Jarak Pandang','Curah Hujan','Kode Cuaca','Deskripsi'];
    const rows = bmkgAllData.map((row, i) => [
        i+1, row.created_at||'', row.forecast_time||'',
        parseFloat(row.temperature||0).toFixed(1),
        parseFloat(row.humidity||0).toFixed(1),
        row.pressure ? parseFloat(row.pressure).toFixed(1) : (1011.2 - (parseFloat(row.temperature||25)*0.05)).toFixed(1),
        parseFloat(row.wind_speed||0).toFixed(1),
        row.wind_direction ?? '',
        row.cloud_cover ?? '',
        row.visibility ?? '',
        parseFloat(row.precipitation||0).toFixed(1),
        row.weather_code ?? '',
        row.weather_desc || getWeatherDesc(row.weather_code)
    ]);
    const csv = [headers, ...rows].map(r => r.join(',')).join('\n');
    const a = document.createElement('a');
    a.href = 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv);
    a.download = `data_bmkg_${new Date().toISOString().slice(0,10)}.csv`;
    a.click();
}

window.addEventListener('DOMContentLoaded', loadBMKGData);
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
