<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * PAGE 6: CONFUSION MATRIX & METRICS - LIGHT MINIMALIST
 * =========================================================
 */
require_once __DIR__ . '/header.php';
?>
<style>
    /* Grid metrics */
    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
        margin-top: 15px;
    }
    .metric-box {
        background: #ffffff;
        border: 1px solid var(--card-border);
        border-radius: 8px;
        padding: 15px;
        text-align: center;
        box-shadow: 0 1px 2px rgba(0,0,0,0.01);
    }
    .metric-val {
        font-size: 20px;
        font-weight: 700;
        font-family: var(--font-mono);
        color: var(--primary);
    }
    .metric-lbl {
        font-size: 10px;
        color: var(--text-muted);
        margin-top: 4px;
        text-transform: uppercase;
        font-weight: 600;
        letter-spacing: 0.5px;
    }
    .visual-img-wrap {
        text-align: center;
    }
    .visual-img-wrap h4 {
        font-size: 11px;
        color: var(--text-muted);
        text-transform: uppercase;
        margin-bottom: 12px;
        font-weight: 600;
        letter-spacing: 0.5px;
        font-family: var(--font-mono);
    }
    .visual-img-element {
        width: 100%;
        max-width: 500px;
        border-radius: 8px;
        border: 1px solid var(--card-border);
        background: #ffffff;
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

<div id="cm" class="tab-content active">
    <div class="grid-2">
        <!-- Evaluation Metrics & Coordinate Matrix Details -->
        <div>
            <!-- Metrics Box -->
            <div class="glass-container" style="margin-bottom: 25px;">
                <h2 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono); margin-bottom: 15px;">Metrik Evaluasi Model Random Forest</h2>
                <div class="metrics-grid">
                    <div class="metric-box">
                        <div class="metric-val" id="tab6-metric-acc">-</div>
                        <div class="metric-lbl">Akurasi</div>
                    </div>
                    <div class="metric-box">
                        <div class="metric-val" id="tab6-metric-prec">-</div>
                        <div class="metric-lbl">Presisi</div>
                    </div>
                    <div class="metric-box">
                        <div class="metric-val" id="tab6-metric-rec">-</div>
                        <div class="metric-lbl">Recall</div>
                    </div>
                    <div class="metric-box">
                        <div class="metric-val" id="tab6-metric-f1">-</div>
                        <div class="metric-lbl">F1-Score</div>
                    </div>
                    <div class="metric-box" style="grid-column: span 2;">
                        <div class="metric-val" id="tab6-metric-oob">-</div>
                        <div class="metric-lbl">OOB (Out-of-Bag) Score</div>
                    </div>
                </div>
            </div>

            <!-- Coordinate Matrix Box -->
            <div class="glass-container">
                <h2 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono); margin-bottom: 20px;">Matriks Koordinat Hasil Prediksi (Confusion Matrix)</h2>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; text-align: center;">
                    <div style="border: 1px solid var(--card-border); padding: 15px; border-radius: 8px; background: #ffffff;">
                        <div style="font-size: 22px; font-weight: 700; font-family: var(--font-mono); color: var(--primary);" id="cm-val-tn">-</div>
                        <div style="font-size: 9.5px; color: var(--text-muted); text-transform: uppercase; margin-top: 4px; font-weight: 600;">True Negatives (TN)</div>
                    </div>
                    <div style="border: 1px solid var(--card-border); padding: 15px; border-radius: 8px; background: #ffffff;">
                        <div style="font-size: 22px; font-weight: 700; font-family: var(--font-mono); color: var(--primary);" id="cm-val-fp">-</div>
                        <div style="font-size: 9.5px; color: var(--text-muted); text-transform: uppercase; margin-top: 4px; font-weight: 600;">False Positives (FP)</div>
                    </div>
                    <div style="border: 1px solid var(--card-border); padding: 15px; border-radius: 8px; background: #ffffff;">
                        <div style="font-size: 22px; font-weight: 700; font-family: var(--font-mono); color: var(--primary);" id="cm-val-fn">-</div>
                        <div style="font-size: 9.5px; color: var(--text-muted); text-transform: uppercase; margin-top: 4px; font-weight: 600;">False Negatives (FN)</div>
                    </div>
                    <div style="border: 1px solid var(--card-border); padding: 15px; border-radius: 8px; background: #ffffff;">
                        <div style="font-size: 22px; font-weight: 700; font-family: var(--font-mono); color: var(--primary);" id="cm-val-tp">-</div>
                        <div style="font-size: 9.5px; color: var(--text-muted); text-transform: uppercase; margin-top: 4px; font-weight: 600;">True Positives (TP)</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Confusion Matrix Image -->
        <div class="glass-container">
            <div class="visual-img-wrap">
                <h4>Matriks Kekacauan (Confusion Matrix Plot)</h4>
                <img id="cm-image-tab" class="visual-img-element" src="" alt="Confusion Matrix Plot">
            </div>
        </div>
    </div>

    <!-- CM metrics history -->
    <div class="glass-container">
        <div class="log-section-title">
            <i class="fa-solid fa-chart-pie" style="color: var(--primary);"></i>
            <span>Log Riwayat Metrik & Kinerja Evaluasi Model</span>
        </div>
        <div class="table-wrapper">
            <table class="app-table">
                <thead>
                    <tr>
                        <th style="width: 20%;">Waktu Evaluasi</th>
                        <th>Akurasi</th>
                        <th>Presisi</th>
                        <th>Recall</th>
                        <th>F1-Score</th>
                        <th>OOB Score</th>
                    </tr>
                </thead>
                <tbody id="cm-log-history-rows">
                    <tr><td colspan="6" style="text-align: center;">Memuat riwayat metrik...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.getElementById('workspace-title').innerText = "Metrik Confusion Matrix";
    document.getElementById('workspace-subtitle').innerText = "Metrik presisi, akurasi, recall, f1-score, and grafik visualisasi matriks kekacauan";

    // Load confusion matrix graph
    function loadConfusionMatrixPlot() {
        const cmTab = document.getElementById('cm-image-tab');
        if (cmTab) cmTab.src = `${PYTHON_API_URL}/confusion-matrix?t=${Date.now()}`;
    }

    // Load confusion matrix coordinate details from python
    async function loadCMDetails() {
        try {
            const res = await fetch(`${PYTHON_API_URL}/rf-details`);
            if (res.ok) {
                const json = await res.json();
                if (json.success && json.metadata && json.metadata.metrics) {
                    const metrics = json.metadata.metrics;
                    const cm = metrics.confusion_matrix || [[0, 0], [0, 0]];
                    let tn = 0, fp = 0, fn = 0, tp = 0;
                    if (cm.length === 2) {
                        tn = cm[0][0] || 0; fp = cm[0][1] || 0;
                        fn = cm[1][0] || 0; tp = cm[1][1] || 0;
                    } else if (cm.length === 1) {
                        // If only 1 class, usually it's label 0 (TN)
                        tn = cm[0][0] || 0;
                    }
                    
                    document.getElementById('cm-val-tn').innerText = tn;
                    document.getElementById('cm-val-fp').innerText = fp;
                    document.getElementById('cm-val-fn').innerText = fn;
                    document.getElementById('cm-val-tp').innerText = tp;
                }
            }
        } catch (e) {
            console.error("Failed to load CM coordinates details:", e);
        }
    }

    // Load confusion matrix history & update main boxes
    async function loadCMHistory() {
        try {
            const res = await fetch(`api/logs?source=PYTHON&limit=50`);
            if (res.ok) {
                const json = await res.json();
                const tableBody = document.getElementById('cm-log-history-rows');
                if (!tableBody) return;
                tableBody.innerHTML = '';

                if (!json.data || json.data.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="6" style="text-align: center;">Belum ada catatan log evaluasi.</td></tr>';
                    return;
                }

                json.data.forEach((log, index) => {
                    let details = {};
                    try {
                        details = JSON.parse(log.details) || {};
                    } catch(e){}
                    const m = details.metrics || {};
                    const accuracy = m.accuracy ? (m.accuracy * 100).toFixed(2) + ' %' : '-';
                    const precision = m.precision ? (m.precision * 100).toFixed(2) + ' %' : '-';
                    const recall = m.recall ? (m.recall * 100).toFixed(2) + ' %' : '-';
                    const f1 = m.f1_score ? (m.f1_score * 100).toFixed(2) + ' %' : '-';
                    const oob = m.oob_score ? (m.oob_score * 100).toFixed(2) + ' %' : '-';

                    // Update metrics boxes with the latest evaluation record
                    if (index === 0) {
                        document.getElementById('tab6-metric-acc').innerText = accuracy;
                        document.getElementById('tab6-metric-prec').innerText = precision;
                        document.getElementById('tab6-metric-rec').innerText = recall;
                        document.getElementById('tab6-metric-f1').innerText = f1;
                        document.getElementById('tab6-metric-oob').innerText = oob;
                    }

                    tableBody.innerHTML += `
                        <tr>
                            <td>${log.created_at}</td>
                            <td>${accuracy}</td>
                            <td>${precision}</td>
                            <td>${recall}</td>
                            <td>${f1}</td>
                            <td>${oob}</td>
                        </tr>
                    `;
                });
            }
        } catch (e) {
            console.error("Failed to load metrics history logs:", e);
        }
    }

    // Initialization
    window.addEventListener('DOMContentLoaded', () => {
        loadConfusionMatrixPlot();
        loadCMDetails();
        loadCMHistory();
        setInterval(() => {
            loadCMDetails();
            loadCMHistory();
        }, 10000);
    });
</script>
<?php
require_once __DIR__ . '/footer.php';
?>
