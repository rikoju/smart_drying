<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * PAGE 4: METODE & BUFFER - LIGHT MINIMALIST RESPONSIVE
 * =========================================================
 */
require_once __DIR__ . '/header.php';
?>
<style>
    /* Pipeline description */
    .pipeline-flow {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 20px;
        background: #ffffff;
        border: 1px dashed var(--card-border);
        border-radius: 8px;
        margin-bottom: 25px;
    }
    .pipeline-node {
        text-align: center;
        flex: 1;
        padding: 10px;
    }
    .pipeline-node i {
        font-size: 22px;
        color: var(--primary);
        margin-bottom: 10px;
    }
    .pipeline-node h4 {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
        font-family: var(--font-mono);
    }
    .pipeline-node p {
        font-size: 11px;
        color: var(--text-muted);
    }
    .pipeline-arrow {
        font-size: 16px;
        color: var(--text-muted);
        padding: 0 10px;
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

    /* Accordion Logs Style */
    .accordion-container {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-top: 15px;
    }

    .fusion-item {
        background: #ffffff;
        border: 1px solid var(--card-border);
        border-radius: 8px;
        overflow: hidden;
        transition: border-color 0.2s ease;
    }

    .fusion-item:hover {
        border-color: #a1a1aa;
    }

    .fusion-header {
        padding: 16px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        cursor: pointer;
        background: #f4f4f5;
        font-family: var(--font-mono);
        font-size: 13px;
        font-weight: 600;
    }

    .fusion-header-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .fusion-header-left i {
        color: var(--primary);
    }

    .fusion-chevron {
        transition: transform 0.2s ease;
        color: var(--text-muted);
    }

    .fusion-item.expanded .fusion-chevron {
        transform: rotate(180deg);
    }

    .fusion-detail {
        display: none;
        padding: 20px;
        border-top: 1px solid var(--card-border);
        background: #ffffff;
        font-size: 12.5px;
        line-height: 1.6;
    }

    .fusion-detail-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }

    .fusion-detail-col {
        background: #f4f4f5;
        border: 1px solid var(--card-border);
        border-radius: 6px;
        padding: 15px;
    }

    .fusion-detail-col h5 {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 10px;
        border-bottom: 1px solid var(--card-border);
        padding-bottom: 6px;
        color: var(--primary);
        font-family: var(--font-mono);
    }

    .fusion-detail-col ul {
        list-style: none;
    }

    .fusion-detail-col li {
        display: flex;
        justify-content: space-between;
        padding: 6px 0;
        border-bottom: 1px dashed rgba(0,0,0,0.05);
    }

    .fusion-detail-col li:last-child {
        border-bottom: none;
    }

    .fusion-lbl {
        color: var(--text-muted);
    }

    .fusion-val {
        font-weight: 600;
        color: var(--text-main);
    }

    /* Timeline style for buffer */
    .timeline {
        display: flex;
        flex-direction: column;
        gap: 15px;
        margin-top: 15px;
    }

    .timeline-item {
        display: flex;
        gap: 15px;
        font-size: 13px;
    }

    .timeline-time {
        width: 140px;
        font-family: var(--font-mono);
        color: var(--text-muted);
        font-weight: 500;
        font-size: 12px;
        padding-top: 2px;
    }

    .timeline-marker {
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .timeline-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--primary);
        border: 2px solid var(--bg-color);
        box-shadow: 0 0 0 1px var(--card-border);
    }

    .timeline-line {
        flex: 1;
        width: 1px;
        background: var(--card-border);
        margin: 5px 0;
    }

    .timeline-content {
        flex: 1;
        background: #ffffff;
        border: 1px solid var(--card-border);
        border-radius: 6px;
        padding: 12px 16px;
        color: var(--text-main);
        box-shadow: 0 1px 2px rgba(0,0,0,0.01);
    }

    /* Media query for mobile responsive pipeline and grid details */
    @media screen and (max-width: 768px) {
        .pipeline-flow {
            flex-direction: column;
            gap: 15px;
            text-align: center;
        }
        .pipeline-arrow {
            transform: rotate(90deg);
            padding: 5px 0;
        }
        .fusion-detail-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        .timeline-item {
            flex-direction: column;
            gap: 5px;
        }
        .timeline-time {
            width: 100%;
        }
        .timeline-marker {
            display: none; /* Hide standard desktop timeline lines on mobile for cleaner stack */
        }
    }
</style>

<div id="metode" class="tab-content active">
    <!-- Pipeline Flow Description -->
    <div class="glass-container">
        <h2 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono); margin-bottom: 20px;">Arsitektur Aliran Metode Pengambilan Keputusan</h2>
        <div class="pipeline-flow">
            <div class="pipeline-node">
                <i class="fa-solid fa-microchip"></i>
                <h4>1. Telemetri Real-Time</h4>
                <p>Sensor dibaca ESP32 setiap 1 detik dan dikirim ke backend.</p>
            </div>
            <div class="pipeline-arrow"><i class="fa-solid fa-arrow-right-long"></i></div>
            <div class="pipeline-node">
                <i class="fa-solid fa-database"></i>
                <h4>2. Fusi Data (15 Menit)</h4>
                <p>Penyelarasan sensor dengan prakiraan cuaca lokal BMKG.</p>
            </div>
            <div class="pipeline-arrow"><i class="fa-solid fa-arrow-right-long"></i></div>
            <div class="pipeline-node">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <h4>3. Sliding Window</h4>
                <p>Mengambil 4 timestamp kontigu (t, t_15, t_30, t_45) untuk model.</p>
            </div>
            <div class="pipeline-arrow"><i class="fa-solid fa-arrow-right-long"></i></div>
            <div class="pipeline-node">
                <i class="fa-solid fa-tree"></i>
                <h4>4. Prediksi Model (RF)</h4>
                <p>Model memprediksi probabilitas hujan 30 menit ke depan.</p>
            </div>
        </div>
    </div>

    <!-- Collapsible Progress logs side by side -->
    <div class="grid-2">
        <!-- Interactive Accordion Data Fusion Logs -->
        <div class="glass-container">
            <div class="log-section-title">
                <i class="fa-solid fa-circle-nodes" style="color: var(--primary);"></i>
                <span>Log Progress Fusi Data (Collapsible)</span>
            </div>
            <p style="font-size: 12.5px; color: var(--text-muted); margin-bottom: 15px;">Klik baris fusi untuk menjabarkan penyelarasan parameter sensor ESP32 dan prakiraan cuaca BMKG.</p>
            
            <div class="accordion-container" id="fusion-accordion-list">
                <div style="text-align: center; color: var(--text-muted); padding: 20px;">Memuat riwayat fusi data...</div>
            </div>
        </div>

        <!-- Buffer Sync Logs Timeline -->
        <div class="glass-container">
            <div class="log-section-title">
                <i class="fa-solid fa-clock-rotate-left" style="color: var(--primary);"></i>
                <span>Log Riwayat Buffer Sync Offline</span>
            </div>
            <p style="font-size: 12.5px; color: var(--text-muted); margin-bottom: 15px;">Catatan aktivitas sinkronisasi data telemetri ketika koneksi terputus.</p>
            
            <div class="timeline" id="buffer-timeline-list">
                <div style="text-align: center; color: var(--text-muted); padding: 20px;">Memuat log buffer...</div>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('workspace-title').innerText = "Metodologi Aliran Data";
    document.getElementById('workspace-subtitle').innerText = "Detail fusi parameter sensor + BMKG, sliding window, dan sinkronisasi buffer offline";

    // Safe float parser to avoid Javascript crashes on null DB values
    function formatFloat(val, decimals = 1) {
        if (val === null || val === undefined || isNaN(parseFloat(val))) return '-';
        return parseFloat(val).toFixed(decimals);
    }

    // Toggle accordion item expansion
    function toggleFusionDetail(headerEl) {
        const item = headerEl.parentElement;
        const detail = item.querySelector('.fusion-detail');
        const isExpanded = item.classList.contains('expanded');
        
        // Close all other items first
        document.querySelectorAll('.fusion-item').forEach(otherItem => {
            if (otherItem !== item) {
                otherItem.classList.remove('expanded');
                otherItem.querySelector('.fusion-detail').style.display = 'none';
            }
        });

        if (isExpanded) {
            item.classList.remove('expanded');
            detail.style.display = 'none';
        } else {
            item.classList.add('expanded');
            detail.style.display = 'block';
        }
    }

    // Load dynamic fusions and render dropdowns
    async function loadFusionsHistory() {
        try {
            const res = await fetch('/api/fusion/history');
            if (res.ok) {
                const json = await res.json();
                const container = document.getElementById('fusion-accordion-list');
                if (!container) return;
                container.innerHTML = '';

                if (!json.data || json.data.length === 0) {
                    container.innerHTML = '<div style="text-align: center; color: var(--text-muted); padding: 20px;">Belum ada fusi data tersimpan.</div>';
                    return;
                }

                json.data.forEach(row => {
                    const statusClass = row.prediction_label === 'RAIN' ? 'badge-danger' : 'badge-normal';
                    container.innerHTML += `
                        <div class="fusion-item">
                            <div class="fusion-header" onclick="toggleFusionDetail(this)">
                                <div class="fusion-header-left">
                                    <i class="fa-solid fa-code-merge"></i>
                                    <span>FUSI: ${row.created_at}</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    <span class="badge ${statusClass}">${row.prediction_label}</span>
                                    <i class="fa-solid fa-chevron-down fusion-chevron"></i>
                                </div>
                            </div>
                            <div class="fusion-detail">
                                <div class="fusion-detail-grid">
                                    <div class="fusion-detail-col">
                                        <h5>Data Sensor ESP32 (${row.sensor_time})</h5>
                                        <ul>
                                            <li><span class="fusion-lbl">Temperatur</span><span class="fusion-val">${formatFloat(row.temperature, 1)} °C</span></li>
                                            <li><span class="fusion-lbl">Kelembapan (RH)</span><span class="fusion-val">${formatFloat(row.humidity, 1)} %</span></li>
                                            <li><span class="fusion-lbl">Tekanan Udara</span><span class="fusion-val">${formatFloat(row.pressure, 1)} hPa</span></li>
                                            <li><span class="fusion-lbl">LDR (ADC)</span><span class="fusion-val">${row.ldradc !== null ? row.ldradc : '-'}</span></li>
                                            <li><span class="fusion-lbl">Sensor Hujan</span><span class="fusion-val">${row.rain_adc !== null ? row.rain_adc : '-'}</span></li>
                                            <li><span class="fusion-lbl">Delta P (15m)</span><span class="fusion-val">${formatFloat(row.delta_pressure, 2)} hPa</span></li>
                                            <li><span class="fusion-lbl">Humidity Trend</span><span class="fusion-val">${formatFloat(row.humidity_trend, 2)} %</span></li>
                                        </ul>
                                    </div>
                                    <div class="fusion-detail-col">
                                        <h5>Prakiraan Cuaca BMKG (${row.forecast_time})</h5>
                                        <ul>
                                            <li><span class="fusion-lbl">Cuaca Deskripsi</span><span class="fusion-val">${row.bmkg_weather_desc || '-'}</span></li>
                                            <li><span class="fusion-lbl">Temperatur Udara</span><span class="fusion-val">${formatFloat(row.bmkg_temperature, 1)} °C</span></li>
                                            <li><span class="fusion-lbl">Kelembapan Udara</span><span class="fusion-val">${formatFloat(row.bmkg_humidity, 1)} %</span></li>
                                            <li><span class="fusion-lbl">Kecepatan Angin</span><span class="fusion-val">${formatFloat(row.bmkg_wind_speed, 1)} Knot</span></li>
                                            <li><span class="fusion-lbl">Arah Angin</span><span class="fusion-val">${row.bmkg_wind_direction !== null ? row.bmkg_wind_direction + '°' : '-'}</span></li>
                                            <li><span class="fusion-lbl">Curah Hujan (Prec)</span><span class="fusion-val">${formatFloat(row.bmkg_precipitation, 2)} mm</span></li>
                                            <li><span class="fusion-lbl">Jarak Pandang</span><span class="fusion-val">${formatFloat(row.bmkg_visibility, 1)} Km</span></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }
        } catch (e) {
            console.error("Failed to load fusions history:", e);
        }
    }

    // Load buffer logs as timeline items
    async function loadBufferTimeline() {
        try {
            const res = await fetch(`/api/logs?source=BUFFER&limit=15`);
            if (res.ok) {
                const json = await res.json();
                const container = document.getElementById('buffer-timeline-list');
                if (!container) return;
                container.innerHTML = '';

                if (!json.data || json.data.length === 0) {
                    container.innerHTML = '<div style="text-align: center; color: var(--text-muted); padding: 20px;">Belum ada riwayat sinkronisasi buffer.</div>';
                    return;
                }

                json.data.forEach((log, index) => {
                    const isLast = (index === json.data.length - 1);
                    container.innerHTML += `
                        <div class="timeline-item">
                            <div class="timeline-time">${log.created_at}</div>
                            <div class="timeline-marker">
                                <div class="timeline-dot"></div>
                                ${isLast ? '' : '<div class="timeline-line"></div>'}
                            </div>
                            <div class="timeline-content">
                                <strong>Sinkronisasi Buffer</strong>
                                <p style="margin-top: 4px; font-size: 12px; color: var(--text-muted);">${log.message}</p>
                            </div>
                        </div>
                    `;
                });
            }
        } catch (e) {
            console.error("Failed to load buffer timeline:", e);
        }
    }

    // Initialization
    window.addEventListener('DOMContentLoaded', () => {
        loadFusionsHistory();
        loadBufferTimeline();
        setInterval(() => {
            loadFusionsHistory();
            loadBufferTimeline();
        }, 10000);
    });
</script>
<?php
require_once __DIR__ . '/footer.php';
?>
