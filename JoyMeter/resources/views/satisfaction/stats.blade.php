<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Statistik Kepuasan</title>
  <style>
    body {
      font-family: system-ui, Arial, sans-serif;
      margin: 24px;
      background: #1a1a1a;
      color: #fdf6e3;
    }
    h1 { color: #facc15; margin-bottom: 4px; }
    p, a { color: #e4e4e4; }
    a { text-decoration: none; }
    a:hover { text-decoration: underline; color: #facc15; }
    .pill {
      display:inline-block;
      padding:6px 14px;
      border-radius:999px;
      background:#facc15;
      color:#1a1a1a;
      font-weight:700;
    }
    .chart-container {
      margin: 20px 0;
      background:#262626;
      padding:15px 20px;
      border-radius:12px;
      max-width: 700px;
    }
    canvas {
      width:100% !important;
      height:280px !important;
    }
    table {
      width:100%;
      border-collapse: collapse;
      margin-top:20px;
      background:#262626;
      border-radius:10px;
      overflow:hidden;
    }
    th {
      background:#facc15;
      color:#1a1a1a;
      padding:12px;
      text-align:left;
      font-weight:700;
      text-transform: uppercase;
      font-size: 13px;
    }
    td {
      padding:12px;
      border-bottom:1px solid #3a3a3a;
    }
    tr:hover { background:#333333; }
    .score { font-weight: bold; color: #facc15; }
    .emotion { font-weight: bold; text-transform: capitalize; color: #fde68a; }
    .btn-export {
      background:#facc15; color:#111; padding:8px 14px;
      border:none; border-radius:6px; font-weight:bold;
      cursor:pointer; margin-right:10px;
    }
  </style>
  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <!-- jsPDF & AutoTable -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
  <!-- SheetJS -->
  <script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
</head>
<body>
  <h1>📊 Statistik</h1>
  <p>Rata-rata Kepuasan: <span class="pill">{{ $avg }}</span></p>
  <p><a href="{{ route('home') }}">← Kembali ke Pengukuran</a></p>

  <!-- Tombol Export -->
  <div style="margin:15px 0;">
    <button id="btnExportPDF" class="btn-export">⬇️ Export PDF</button>
    <button id="btnExportExcel" class="btn-export">⬇️ Export Excel</button>
  </div>

  <!-- Grafik -->
  <div class="chart-container">
    <h3 style="margin-bottom:10px; color:#facc15; font-size:16px;">Tren Kepuasan</h3>
    <canvas id="trendChart"></canvas>
  </div>

  <!-- Tabel -->
  <table id="statsTable">
    <thead>
      <tr>
        <th>#</th>
        <th>Waktu</th>
        <th>Dominan</th>
        <th>Satisfaction</th>
      </tr>
    </thead>
    <tbody>
      @foreach($items as $fb)
      <tr>
        <td>{{ $fb->id }}</td>
        <td>{{ $fb->created_at->format('Y-m-d H:i:s') }}</td>
        <td class="emotion">{{ $fb->dominant_emotion }}</td>
        <td class="score">{{ $fb->satisfaction }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>

<script>
  // Data dari backend
  const labels = @json($labels);
  const dataSatisfaction = @json($dataSatisfaction);
  const avg = @json($avg);

  const ctx = document.getElementById('trendChart').getContext('2d');
  new Chart(ctx, {
    type: 'line',
    data: {
      labels: labels,
      datasets: [
        {
          label: 'Satisfaction',
          data: dataSatisfaction,
          borderColor: '#facc15',
          backgroundColor: 'rgba(250, 204, 21, 0.15)',
          borderWidth: 2,
          tension: 0.3,
          fill: true,
          pointBackgroundColor: '#facc15',
          pointRadius: 4
        },
        {
          label: 'Rata-rata',
          data: Array(labels.length).fill(avg),
          borderColor: '#eab308',
          borderDash: [6, 6],
          pointRadius: 0,
          fill: false,
          tension: 0
        }
      ]
    },
    options: {
      maintainAspectRatio: false,
      plugins: {
        legend: {
          labels: { color: '#fdf6e3', font: { size: 12 } }
        }
      },
      scales: {
        x: {
          ticks: { color: '#fdf6e3', font: { size: 11 } },
          grid: { color: '#333' }
        },
        y: {
          ticks: { color: '#fdf6e3', font: { size: 11 } },
          grid: { color: '#333' },
          min: 0,
          max: 100
        }
      }
    }
  });

  // Export PDF
  document.getElementById("btnExportPDF").addEventListener("click", () => {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    doc.setFontSize(14);
    doc.text("Laporan Statistik Kepuasan", 14, 20);
    doc.setFontSize(10);
    doc.text("Rata-rata Kepuasan: {{ $avg }}", 14, 28);

    // Ambil data tabel
    const rows = [];
    document.querySelectorAll("#statsTable tbody tr").forEach(tr => {
      const cols = Array.from(tr.querySelectorAll("td")).map(td => td.innerText);
      rows.push(cols);
    });

    const headers = ["#", "Waktu", "Dominan", "Satisfaction"];

    doc.autoTable({
      head: [headers],
      body: rows,
      startY: 35,
      styles: { fontSize: 9 }
    });

    doc.save("statistik_kepuasan.pdf");
  });

  // Export Excel
  document.getElementById("btnExportExcel").addEventListener("click", () => {
    const wb = XLSX.utils.book_new();
    const ws_data = [["#", "Waktu", "Dominan", "Satisfaction"]];
    
    document.querySelectorAll("#statsTable tbody tr").forEach(tr => {
      const cols = Array.from(tr.querySelectorAll("td")).map(td => td.innerText);
      ws_data.push(cols);
    });

    const ws = XLSX.utils.aoa_to_sheet(ws_data);
    XLSX.utils.book_append_sheet(wb, ws, "Statistik");
    XLSX.writeFile(wb, "statistik_kepuasan.xlsx");
  });
</script>
</body>
</html>
