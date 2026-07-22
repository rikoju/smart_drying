<?php
/**
 * =========================================================
 * SMART DRYING MONITORING SYSTEM
 * PAGE 5: DETAIL RANDOM FOREST - LIGHT MINIMALIST
 * =========================================================
 */
require_once __DIR__ . '/header.php';
?>
<style>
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
    .feature-tag-list {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        max-height: 120px;
        overflow-y: auto;
        border: 1px solid var(--card-border);
        border-radius: 6px;
        padding: 10px;
        background: #f4f4f5;
    }
    .feature-tag {
        font-size: 11px;
        font-family: var(--font-mono);
        background: #ffffff;
        border: 1px solid var(--card-border);
        padding: 3px 8px;
        border-radius: 4px;
        color: var(--text-main);
    }
</style>

<div id="rf" class="tab-content active">
    
    <div class="grid-3">
        <!-- RF Model Config parameters -->
        <div class="glass-container col-span-2">
            <h2 style="font-size: 14px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono); margin-bottom: 15px;">Parameter & Konfigurasi Model</h2>
            <table class="app-table" style="font-size: 12.5px; margin-bottom: 25px;">
                <tr>
                    <td>Jumlah Pohon Keputusan (n_estimators)</td>
                    <td style="font-weight: 600; text-align: right;" id="rf-val-estimators">100</td>
                </tr>
                <tr>
                    <td>Kriteria Pembagian Node (criterion)</td>
                    <td style="font-weight: 600; text-align: right;" id="rf-val-criterion">gini</td>
                </tr>
                <tr>
                    <td>Pengambilan Sampel Acak (bootstrap)</td>
                    <td style="font-weight: 600; text-align: right;" id="rf-val-bootstrap">True</td>
                </tr>
                <tr>
                    <td>Jumlah Fitur Maksimal (max_features)</td>
                    <td style="font-weight: 600; text-align: right;" id="rf-val-features">sqrt</td>
                </tr>
                <tr>
                    <td>Sampel Training (Train Samples)</td>
                    <td style="font-weight: 600; text-align: right;" id="rf-val-train-samples">-</td>
                </tr>
                <tr>
                    <td>Sampel Pengujian (Test Samples)</td>
                    <td style="font-weight: 600; text-align: right;" id="rf-val-test-samples">-</td>
                </tr>
                <tr>
                    <td>Terakhir Melatih Model (Last Training)</td>
                    <td style="font-weight: 600; text-align: right;" id="rf-val-last-training">-</td>
                </tr>
                <tr>
                    <td>Terakhir Menguji Model (Last Testing)</td>
                    <td style="font-weight: 600; text-align: right;" id="rf-val-last-testing">-</td>
                </tr>
            </table>

            <h2 style="font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono); margin-bottom: 10px; color: var(--primary);">Daftar Fitur Latih (48 Fitur Sliding Window)</h2>
            <div class="feature-tag-list" id="rf-feature-tags">
                <div style="color: var(--text-muted); font-size: 12px;">Memuat fitur latih...</div>
            </div>
            
            <h2 style="font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; font-family: var(--font-mono); margin-top: 30px; margin-bottom: 15px; color: var(--primary);">Daftar Estimator (Semua 100 Pohon Keputusan RF)</h2>
            <div style="max-height: 180px; overflow-y: auto; border: 1px solid var(--card-border); border-radius: 8px; padding: 10px; background: rgba(0,0,0,0.02);">
                <table class="app-table" style="font-size: 11.5px;">
                    <thead>
                        <tr>
                            <th>Indeks Pohon</th>
                            <th>Kedalaman Maksimum (max_depth)</th>
                            <th>Jumlah Node</th>
                        </tr>
                    </thead>
                    <tbody id="rf-trees-list-rows">
                        <tr><td colspan="3" style="text-align: center;">Memuat data pohon...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Feature Importance Plot -->
        <div class="glass-container">
            <div class="visual-img-wrap">
                <h4>Grafik Peringkat Keutamaan Fitur</h4>
                <img id="fi-image-tab" class="visual-img-element" src="" alt="Feature Importances Plot">
            </div>
        </div>
    </div>

    <!-- RF Training Log history -->
    <div class="glass-container">
        <div class="log-section-title">
            <i class="fa-solid fa-tree" style="color: var(--primary);"></i>
            <span>Log Konsol Aktivitas & Tahapan Pelatihan Model</span>
        </div>
        <p style="font-size: 12.5px; color: var(--text-muted); margin-bottom: 15px;">Daftar runtutan tahapan latih yang dialami model Random Forest secara otomatis.</p>
        <div class="table-wrapper">
            <table class="app-table">
                <thead>
                    <tr>
                        <th style="width: 20%;">Waktu Aktivitas</th>
                        <th style="width: 15%;">Tahap / Level</th>
                        <th>Detail Aktivitas Latih & Metrik Hasil</th>
                    </tr>
                </thead>
                <tbody id="rf-log-history-rows">
                    <tr><td colspan="3" style="text-align: center;">Memuat log aktivitas...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    document.getElementById('workspace-title').innerText = "Detail Random Forest Classifier";
    document.getElementById('workspace-subtitle').innerText = "Parameter model machine learning, log retraining, and bobot keutamaan fitur";

    // Load feature importance graph
    function loadFeatureImportancePlot() {
        const fiTab = document.getElementById('fi-image-tab');
        if (fiTab) fiTab.src = `${PYTHON_API_URL}/feature-importance?t=${Date.now()}`;
    }

    // Load decision trees configurations and metadata
    async function loadRFMetadataDetails() {
        try {
            const res = await fetch(`${PYTHON_API_URL}/rf-details`);
            if (res.ok) {
                const json = await res.json();
                
                // Render all estimators (100 trees)
                if (json.success && json.trees) {
                    const tableRows = document.getElementById('rf-trees-list-rows');
                    if (tableRows) {
                        tableRows.innerHTML = '';
                        json.trees.forEach(tree => {
                            tableRows.innerHTML += `
                                <tr>
                                    <td style="font-weight: 600; color: var(--primary);">Pohon #${tree.tree_index + 1}</td>
                                    <td style="text-align: right;">${tree.max_depth}</td>
                                    <td style="text-align: right; color: var(--primary);">${tree.node_count} node</td>
                                </tr>
                            `;
                        });
                    }
                }

                // Render metadata config
                if (json.success && json.metadata) {
                    const meta = json.metadata;
                    const hp = meta.hyperparameters || {};
                    document.getElementById('rf-val-estimators').innerText = hp.n_estimators || 100;
                    document.getElementById('rf-val-criterion').innerText = hp.criterion || 'gini';
                    document.getElementById('rf-val-bootstrap').innerText = hp.bootstrap ? 'True' : 'False';
                    document.getElementById('rf-val-features').innerText = hp.max_features || 'sqrt';
                    document.getElementById('rf-val-train-samples').innerText = (meta.train_samples || '-') + ' baris data';
                    document.getElementById('rf-val-test-samples').innerText = (meta.test_samples || '-') + ' baris data';
                    
                    const trainTime = meta.training_timestamp ? meta.training_timestamp.replace('T', ' ').substring(0, 19) : '-';
                    document.getElementById('rf-val-last-training').innerText = trainTime;
                    document.getElementById('rf-val-last-testing').innerText = trainTime;

                    // Render features list tags
                    const featureBox = document.getElementById('rf-feature-tags');
                    if (featureBox && meta.features) {
                        featureBox.innerHTML = '';
                        meta.features.forEach(feat => {
                            featureBox.innerHTML += `<span class="feature-tag">${feat}</span>`;
                        });
                    }
                }
            }
        } catch (e) {
            console.error("Failed to load RF details:", e);
        }
    }

    // Load training logs (step by step detailed execution path)
    async function loadRFTrainingHistory() {
        try {
            const res = await fetch(`api/logs?source=PYTHON&limit=30`);
            if (res.ok) {
                const json = await res.json();
                const tableBody = document.getElementById('rf-log-history-rows');
                if (!tableBody) return;
                tableBody.innerHTML = '';

                if (!json.data || json.data.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="3" style="text-align: center;">Belum ada catatan log retraining.</td></tr>';
                    return;
                }

                // Loop through retraining events and expand into detailed steps
                json.data.forEach(log => {
                    let details = {};
                    try {
                        details = JSON.parse(log.details) || {};
                    } catch(e){}

                    const trainSz = details.train_samples || 0;
                    const testSz = details.test_samples || 0;
                    const hp = details.hyperparameters || {};
                    const m = details.metrics || {};

                    // Step 1: Loading
                    tableBody.innerHTML += `
                        <tr>
                            <td>${log.created_at}</td>
                            <td><span class="badge badge-normal">1. PREPROCESS</span></td>
                            <td>Memuat dataset fusi: <strong>${trainSz}</strong> data training, <strong>${testSz}</strong> data pengujian. Pembuatan matrix sliding window 4 timestamp (72 fitur) selesai.</td>
                        </tr>
                    `;
                    // Step 2: Fit model
                    tableBody.innerHTML += `
                        <tr>
                            <td>${log.created_at}</td>
                            <td><span class="badge badge-normal">2. TRAINING</span></td>
                            <td>Menjalankan fit model Random Forest (n_estimators=${hp.n_estimators || 100}, criterion=${hp.criterion || 'gini'}). Model fitting selesai.</td>
                        </tr>
                    `;
                    // Step 3: Evaluate results
                    const accStr = m.accuracy ? (m.accuracy * 100).toFixed(2) + '%' : '-';
                    const oobStr = m.oob_score ? (m.oob_score * 100).toFixed(2) + '%' : '-';
                    tableBody.innerHTML += `
                        <tr>
                            <td>${log.created_at}</td>
                            <td><span class="badge" style="border-color: #10b981; color: #10b981;">3. EVALUATION</span></td>
                            <td>Evaluasi model lengkap. Akurasi Uji = <strong>${accStr}</strong>, OOB Score = <strong>${oobStr}</strong>. Model baru berhasil di-hotreload ke memori server Flask.</td>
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
        loadFeatureImportancePlot();
        loadRFMetadataDetails();
        loadRFTrainingHistory();
        setInterval(loadRFTrainingHistory, 10000);
    });
</script>
<?php
require_once __DIR__ . '/header.php';
?>
