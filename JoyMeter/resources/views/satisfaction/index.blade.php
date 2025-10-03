<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Pengukur Kepuasan dari Ekspresi Wajah</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <style>
    body {
      font-family: system-ui, Arial, sans-serif;
      margin: 24px;
      background: #111;
      color: #fdf6e3;
    }
    h1 { color: #facc15; margin-bottom: 6px; }
    p { color: #e4e4e4; margin-top: 0; }
    .layout { display: grid; grid-template-columns: 1.4fr .9fr; gap: 16px; }
    .card {
      background:#1e1e1e;
      border-radius: 14px;
      padding: 16px;
      box-shadow: 0 6px 20px rgba(0,0,0,.35);
    }
    video, canvas { width: 100%; border-radius: 12px; background: #000; display:block; }
    .toolbar { display:flex; gap:10px; align-items:center; margin-top:12px; }
    .btn {
      border:none; border-radius:10px; padding:10px 14px;
      font-weight:700; cursor:pointer;
    }
    .btn.start{ background: #facc15; color:#111; }
    .btn.stop{ background: #444; color:#fdf6e3; }
    .btn.stop.enabled { background: #dc2626; color:white; }
    .tag {
      display:inline-block; padding:4px 10px; border-radius:999px;
      background:#facc15; color:#111; font-weight:800;
    }
    .muted{ color:#9ca3af; }
    .progress{ height:10px; background:#1f2937; border-radius:999px; overflow:hidden; }
    .bar{ height:100%; width:0; background: #facc15; transition: width .2s; }
    .scoregrid{ display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
    .row { display:flex; align-items:center; gap:8px; }
    .name{ min-width:95px; text-transform:capitalize; }
    small.mono{ font-family: ui-monospace, Menlo, Consolas, monospace; color:#9ca3af; }
  </style>
  <!-- face-api.js -->
  <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@latest/dist/face-api.min.js"></script>
</head>
<body>
  <h1>🎯 Pengukur Kepuasan dari Ekspresi Wajah</h1>
  <p>Semua pemrosesan ekspresi dilakukan di perangkat Anda (browser). Yang dikirim ke server hanya ringkasan skor.</p>

  <div class="layout">
    <!-- KIRI: Kamera -->
    <div class="card">
      <div style="position:relative">
        <video id="video" autoplay muted playsinline></video>
        <canvas id="overlay" style="position:absolute; left:0; top:0;"></canvas>
      </div>

      <div class="toolbar">
        <button class="btn start" id="btnStart">Mulai Sesi</button>
        <button class="btn stop" id="btnStop" disabled>Stop & Simpan</button>
        <span id="status" class="tag" style="display:none;">Memuat model...</span>
      </div>
      <small class="mono" id="timer">00:00</small>
    </div>

    <!-- KANAN: Skor -->
    <div class="card">
      <h3 style="color:#facc15;">Skor Real-time</h3>
      <hr style="opacity:.2; border-color:#444">
      <div class="scoregrid" id="scores"></div>
      <div style="margin-top:12px">
        <div class="progress"><div id="satBar" class="bar"></div></div>
        <p><b>Kepuasan (0–100):</b> <span id="satText" style="color:#facc15;">0</span></p>
        <p class="muted">Dominan: <b id="dominant" style="color:#fde68a;">-</b></p>
      </div>
    </div>
  </div>

<script>
(async function(){
  const video = document.getElementById('video');
  const overlay = document.getElementById('overlay');
  const ctx = overlay.getContext('2d');
  const btnStart = document.getElementById('btnStart');
  const btnStop  = document.getElementById('btnStop');
  const statusTag= document.getElementById('status');
  const scoresEl = document.getElementById('scores');
  const satBar   = document.getElementById('satBar');
  const satText  = document.getElementById('satText');
  const dominantEl = document.getElementById('dominant');
  const timerEl  = document.getElementById('timer');

  let running=false, startedAt=null, raf=null, tick=0;
  let sums = { neutral:0, happy:0, sad:0, angry:0, fearful:0, disgusted:0, surprised:0 };

  function mmss(sec){ const m=String(Math.floor(sec/60)).padStart(2,'0'); const s=String(sec%60).padStart(2,'0'); return `${m}:${s}`; }
  function updateTimer(){ if(!running) return; const s=Math.floor((Date.now()-startedAt)/1000); timerEl.textContent=mmss(s); }
  function resetSums(){ for (const k in sums) sums[k]=0; tick=0; }
  function renderScores(avg){
    scoresEl.innerHTML = '';
    Object.entries(avg).forEach(([k,v])=>{
      const pct = Math.round(v*100);
      const row = document.createElement('div');
      row.className = 'row';
      row.innerHTML = `
        <span class="name">${k}</span>
        <div class="progress" style="flex:1"><div class="bar" style="width:${pct}%"></div></div>
        <b style="min-width:40px; text-align:right">${pct}%</b>
      `;
      scoresEl.appendChild(row);
    });
  }
  function computeSatisfaction(avg){
    const pos = (avg.happy??0)*1.0 + (avg.surprised??0)*0.5 + (avg.neutral??0)*0.2;
    const neg = (avg.sad??0)*0.9 + (avg.angry??0)*1.0 + (avg.fearful??0)*0.8 + (avg.disgusted??0)*0.8;
    let score = (pos - neg + 1) / 2;
    return Math.round(Math.max(0, Math.min(1, score))*100);
  }

  async function startCamera(){
    try{
      const constraints = { video: { width:{ideal:640}, height:{ideal:480}, facingMode:'user' }, audio:false };
      const stream = await navigator.mediaDevices.getUserMedia(constraints);
      video.srcObject = stream;
      await new Promise(res=>{ video.onloadedmetadata = () => { video.play(); res(); }; });
      overlay.width  = video.videoWidth  || 640;
      overlay.height = video.videoHeight || 480;
    }catch(e){
      alert('Kamera tidak bisa diakses. Cek izin browser.');
      throw e;
    }
  }

  async function loadModels(){
    statusTag.style.display='inline-block';
    statusTag.textContent='Memuat model...';
    const url = '/models';
    await faceapi.nets.tinyFaceDetector.loadFromUri(url);
    await faceapi.nets.faceExpressionNet.loadFromUri(url);
    statusTag.textContent='Model siap';
    setTimeout(()=> statusTag.style.display='none', 1200);
  }

  async function analyzeLoop(){
    if(!running) return;
    const det = await faceapi.detectSingleFace(video, new faceapi.TinyFaceDetectorOptions()).withFaceExpressions();
    ctx.clearRect(0,0,overlay.width, overlay.height);

    if(det){
      const { x, y, width, height } = det.detection.box;
      ctx.strokeStyle = '#facc15'; ctx.lineWidth = 2; ctx.strokeRect(x,y,width,height);
      const expr = det.expressions;
      tick++;
      for (const k in sums) sums[k] += (expr[k] ?? 0);
      const avg = {}; for (const k in sums) avg[k] = sums[k]/tick;
      let dom='neutral', val=0; for (const [k,v] of Object.entries(avg)) if (v>val){ val=v; dom=k; }
      dominantEl.textContent = dom;
      renderScores(avg);
      const sat = computeSatisfaction(avg);
      satBar.style.width = sat + '%';
      satText.textContent = sat;
    }
    updateTimer();
    raf = requestAnimationFrame(analyzeLoop);
  }

  btnStart.onclick = async ()=>{
    btnStart.disabled = true;
    btnStop.disabled = true;
    btnStop.classList.remove('enabled');
    resetSums();
    await loadModels();
    await startCamera();
    running = true;
    startedAt = Date.now();
    btnStop.disabled = false;
    btnStop.classList.add('enabled');
    analyzeLoop();
  };

  btnStop.onclick = async ()=>{
    if(!running) return;
    running = false;
    cancelAnimationFrame(raf);
    const tracks = (video.srcObject && video.srcObject.getTracks()) || [];
    tracks.forEach(t => t.stop());

    const avg = {}; for (const k in sums) avg[k] = tick ? (sums[k]/tick) : 0;
    let dom='neutral', val=0; for (const [k,v] of Object.entries(avg)) if (v>val){ val=v; dom=k; }
    const sat = computeSatisfaction(avg);

    const payload = {
      session_id: "{{ $sessionId }}",
      avg_scores: avg,
      dominant_emotion: dom,
      satisfaction: sat,
      started_at: startedAt ? new Date(startedAt).toISOString() : null,
      ended_at: new Date().toISOString(),
      notes: ''
    };

    try{
      const res = await fetch("{{ route('feedback.store') }}", {
        method:'POST',
        headers: {
          'Content-Type':'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(payload)
      });
      const out = await res.json();
      alert('Tersimpan! ID: '+out.id+' | Skor: '+sat);
      window.location.href = "{{ route('feedback.stats') }}";
    }catch(e){
      alert('Gagal menyimpan ke server.');
    }finally{
      btnStart.disabled = false;
      btnStop.disabled = true;
      btnStop.classList.remove('enabled');
    }
  };
})();
</script>
</body>
</html>
