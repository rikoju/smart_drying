<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * PAGE 2: LOG PERANGKAT ESP32 - LIGHT MINIMALIST
 * =========================================================
 */
require_once __DIR__ . '/header.php';
?>
<style>
    .sensor-mini-grid {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 15px;
        margin-bottom: 25px;
    }
    .sensor-mini-card {
        background: #ffffff;
        border: 1px solid var(--card-border);
        border-radius: 8px;
        padding: 15px;
        text-align: center;
        box-shadow: 0 1px 2px rgba(0,0,0,0.01);
    }
    .sensor-mini-card h5 {
        font-size: 10px;
        color: var(--text-muted);
        text-transform: uppercase;
        margin-bottom: 6px;
        font-weight: 600;
        letter-spacing: 0.5px;
    }
    .sensor-mini-card p {
        font-size: 16px;
        font-weight: 700;
        font-family: var(--font-mono);
        color: var(--primary);
    }
    
    .rule-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid rgba(0, 0, 0, 0.04);
        font-size: 12.5px;
    }
    .rule-item:last-child {
        border-bottom: none;
    }
    .rule-name {
        font-weight: 500;
        color: var(--text-main);
    }
    .rule-val {
        font-weight: 700;
        font-size: 11px;
    }
    .rule-active { color: var(--primary); }
    .rule-inactive { color: var(--text-muted); }
    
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

<div id="esp" class="tab-content active">
    
    <!-- ESP32 Real-Time Sensor Metrics -->
    <div class="glass-container">
        <h2 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono); margin-bottom: 15px;">Telemetri Sensor Perangkat (ESP32)</h2>
        <div class="sensor-mini-grid">
            <div class="sensor-mini-card">
                <h5>Temperatur</h5>
                <p id="esp-val-temp">- °C</p>
            </div>
            <div class="sensor-mini-card">
                <h5>Kelembapan</h5>
                <p id="esp-val-hum">- %</p>
            </div>
            <div class="sensor-mini-card">
                <h5>Tekanan</h5>
                <p id="esp-val-press">- hPa</p>
            </div>
            <div class="sensor-mini-card">
                <h5>LDR ADC</h5>
                <p id="esp-val-light">-</p>
            </div>
            <div class="sensor-mini-card">
                <h5>Hujan ADC</h5>
                <p id="esp-val-rain">-</p>
            </div>
            <div class="sensor-mini-card">
                <h5>WiFi RSSI</h5>
                <p id="esp-val-rssi">- dBm</p>
            </div>
        </div>
    </div>

    <div class="grid-3">
        <!-- Active Knowledge Base Variables -->
        <div class="glass-container">
            <h2 style="font-size: 14px; font-weight: 700; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono); color: var(--primary);">Knowledge Base (KB01-10)</h2>
            <div id="kb-items-list">
                <div style="text-align: center; color: var(--text-muted);">Memuat data KB...</div>
            </div>
        </div>

        <!-- Active Rule Engine Rules -->
        <div class="glass-container">
            <h2 style="font-size: 14px; font-weight: 700; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono); color: var(--primary);">Rule Base Engine (R1-R6)</h2>
            <div id="rule-items-list">
                <div style="text-align: center; color: var(--text-muted);">Memuat data Rule...</div>
            </div>
        </div>

        <!-- Hybrid Decisions -->
        <div class="glass-container">
            <h2 style="font-size: 14px; font-weight: 700; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono); color: var(--primary);">Keputusan Hybrid & Buzzer</h2>
            <div class="rule-item">
                <span class="rule-name">RF Probability (Prediksi ML)</span>
                <span class="rule-val" id="log-esp-rf-prob">- %</span>
            </div>
            <div class="rule-item">
                <span class="rule-name">Rule Engine Decision</span>
                <span class="rule-val" id="log-esp-rule-dec">-</span>
            </div>
            <div class="rule-item">
                <span class="rule-name">Hybrid Final Decision</span>
                <span class="rule-val" id="log-esp-hybrid-dec">-</span>
            </div>
            <div class="rule-item">
                <span class="rule-name">Buzzer Alert Status</span>
                <span class="rule-val" id="log-esp-buzzer">-</span>
            </div>
        </div>
    </div>

    <!-- ESP Logs History -->
    <div class="glass-container">
        <div class="log-section-title">
            <i class="fa-solid fa-microchip" style="color: var(--primary);"></i>
            <span>Log Detail Komunikasi & Keputusan ESP32</span>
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
                <tbody id="esp-log-history-rows">
                    <tr><td colspan="3" style="text-align: center;">Memuat riwayat log...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.getElementById('workspace-title').innerText = "Log Perangkat ESP32";
    document.getElementById('workspace-subtitle').innerText = "Pemantauan detail Knowledge Base, aturan logika, and status hybrid perangkat";

    // Render Knowledge Base list
    function renderKnowledgeBase(kb) {
        const kbContainer = document.getElementById('kb-items-list');
        if (!kbContainer) return;
        kbContainer.innerHTML = '';
        const labels = {
            'kb01': 'KB01 (Temp Dingin < Threshold)',
            'kb02': 'KB02 (Temp Panas > Threshold)',
            'kb03': 'KB03 (Humidity Tinggi > Threshold)',
            'kb04': 'KB04 (Humidity Rendah < Threshold)',
            'kb05': 'KB05 (LDR Gelap < Threshold)',
            'kb06': 'KB06 (Rain Sensor Basah)',
            'kb07': 'KB07 (Pressure Trend Menurun)',
            'kb08': 'KB08 (Humidity Trend Meningkat)',
            'kb09': 'KB09 (LDR Trend Meredup)',
            'kb10': 'KB10 (Delta Pressure Signifikan)'
        };
        for (let i = 1; i <= 10; i++) {
            const key = 'kb' + (i < 10 ? '0' + i : i);
            const isActive = kb[key] === true || kb[key] === 1;
            kbContainer.innerHTML += `
                <div class="rule-item">
                    <span class="rule-name">${labels[key]}</span>
                    <span class="rule-val ${isActive ? 'rule-active' : 'rule-inactive'}">
                        <i class="fa-solid ${isActive ? 'fa-circle-check' : 'fa-circle-xmark'}"></i> ${isActive ? 'ACTIVE' : 'INACTIVE'}
                    </span>
                </div>
            `;
        }
    }

    // Render Rule Engine rules
    function renderRuleEngine(rule) {
        const ruleContainer = document.getElementById('rule-items-list');
        if (!ruleContainer) return;
        ruleContainer.innerHTML = '';
        const labels = {
            'r1': 'R1 (Jika Sensor Hujan Basah → DANGER)',
            'r2': 'R2 (Jika LDR Redup & RH Tinggi → WARNING)',
            'r3': 'R3 (Jika Temp Dingin & RH Tinggi → WARNING)',
            'r4': 'R4 (Jika Pressure Turun & RH Naik → WARNING)',
            'r5': 'R5 (Jika RF Prob Tinggi > 80% → HIGH RISK)',
            'r6': 'R6 (Normal - Tidak ada kendala cuaca)'
        };
        
        // Evaluate Normal (R6) status: true if no R1-R5 warning rules are active
        let r1_5_active = rule.r1 || rule.r2 || rule.r3 || rule.r4 || rule.r5;
        let r6_val = rule.r6 || !r1_5_active;

        for (let i = 1; i <= 6; i++) {
            const key = 'r' + i;
            const isActive = (key === 'r6') ? r6_val : (rule[key] === true || rule[key] === 1);
            ruleContainer.innerHTML += `
                <div class="rule-item">
                    <span class="rule-name">${labels[key]}</span>
                    <span class="rule-val ${isActive ? 'rule-active' : 'rule-inactive'}">
                        <i class="fa-solid ${isActive ? 'fa-circle-check' : 'fa-circle-xmark'}"></i> ${isActive ? 'ACTIVE' : 'INACTIVE'}
                    </span>
                </div>
            `;
        }
    }

    // Poll current states
    async function updateESPStates() {
        const status = await checkDeviceHeartbeat();
        if (status) {
            document.getElementById('esp-val-temp').innerText = parseFloat(status.temperature).toFixed(1) + ' °C';
            document.getElementById('esp-val-hum').innerText = parseFloat(status.humidity).toFixed(1) + ' %';
            document.getElementById('esp-val-press').innerText = parseFloat(status.pressure).toFixed(1) + ' hPa';
            document.getElementById('esp-val-light').innerText = status.ldradc;
            document.getElementById('esp-val-rain').innerText = status.rain_adc;
            document.getElementById('esp-val-rssi').innerText = (status.wifi_rssi || 0) + ' dBm';

            document.getElementById('log-esp-rf-prob').innerText = parseFloat(status.rf_probability).toFixed(1) + ' %';
            document.getElementById('log-esp-rule-dec').innerText = status.rule_status;
            document.getElementById('log-esp-hybrid-dec').innerText = status.hybrid_status;
            document.getElementById('log-esp-buzzer').innerText = (status.hybrid_status === 'DANGER' || status.hybrid_status === 'HIGH RISK') ? 'ACTIVE (ON)' : 'STANDBY (OFF)';
            
            if (status.kb) renderKnowledgeBase(status.kb);
            if (status.rule) renderRuleEngine(status.rule);
        }
    }

    // Load logs
    async function loadESPLogHistory() {
        try {
            const res = await fetch(`api/logs?source=ESP&limit=50`);
            if (res.ok) {
                const json = await res.json();
                const tableBody = document.getElementById('esp-log-history-rows');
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
        updateESPStates();
        loadESPLogHistory();
        setInterval(updateESPStates, 3000);
        setInterval(loadESPLogHistory, 10000);
    });
</script>
<?php
require_once __DIR__ . '/footer.php';
?>
