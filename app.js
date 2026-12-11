(() => {
  'use strict';

  const PRESETS = {
        lambda_salmonella: [
    '# Simulación de infección viral en cultivo con restricción nutricional (Medio Mínimo M9)',
    'SIMULACION "Fago Lambda y Salmonella en Medio Minimo" {',
    '    bacteria salmonella { poblacion: 500 celulas }',
    '    virus fagoLambda { poblacion: 90 celulas }',
    '    placa petri_m9 { capacidad: 4000 celulas }',
    '',
    '    nutrientes 45 en petri_m9;',
    '    sembrar salmonella en petri_m9 cantidad 500;',
    '    sembrar fagoLambda en petri_m9 cantidad 90;',
    '    observar 8 h cada 1 h;',
    '}'
  ].join('\n'),
  coinfeccion: [
    '# Simulación válida de coinfección: bacteria + bacteriófago + antibiótico',
    'SIMULACION "Coinfeccion Bacteria y Virus" {',
    '    bacteria ecoli { poblacion: 600 celulas }',
    '    virus fagoT4 { poblacion: 120 celulas }',
    '    antibiotico penicilina { concentracion: 65 mg }',
    '    placa petril { capacidad: 5000 celulas }',
    '',
    '    sembrar ecoli en petril cantidad 600;',
    '    sembrar fagoT4 en petril cantidad 120;',
    '    observar 4 h cada 1 h;',
    '    aplicar penicilina en petril dosis 75;',
    '    observar 6 h cada 1 h;',
    '}'
  ].join('\n'),
  sim_penicilina: `# Simulacion valida con entidades, variable, siembra y antibiotico
SIMULACION "Resistencia a la Penicilina" {
    bacteria ecoli { poblacion: 500 celulas }
    antibiotico penicilina { concentracion: 60 mg }
    placa petri1 { capacidad: 8000 celulas }
    Variable(dosisTratamiento, 72);

    sembrar ecoli en petri1 cantidad 500;
    observar 6 h cada 1 h;
    aplicar penicilina en petri1 dosis dosisTratamiento;
    observar 10 h cada 1 h;
}`,

    sim_repetir: `# Simulacion con ciclo repetir y dos bacterias compitiendo
SIMULACION "Tratamiento por ciclos" {
    bacteria ecoli { poblacion: 450 celulas }
    bacteria staph { poblacion: 300 celulas }
    antibiotico amoxicilina { concentracion: 40 mg }
    placa placaA { capacidad: 6000 celulas }
    Variable(dosisCiclo, 35);

    sembrar ecoli en placaA cantidad 450;
    sembrar staph en placaA cantidad 300;
    esperar 4 h cada 1 h;

    repetir 2 veces {
        aplicar amoxicilina en placaA dosis dosisCiclo;
        observar 4 h cada 1 h;
    }
}`,

    sim_condicional: `# Simulacion con monitoreo continuo y disparo condicional de antibiotico
SIMULACION "Control automatico de brote" {
    bacteria ecoli { poblacion: 400 celulas }
    antibiotico ciprofloxacino { concentracion: 50 mg }
    placa placaControl { capacidad: 7000 celulas }
    Variable(umbralAlerta, 1400);
    Variable(dosisChoque, 65);

    sembrar ecoli en placaControl cantidad 400;

    repetir 4 veces {
        observar 3 h cada 1 h;
        mostrar placaControl;

        si (ecoli > umbralAlerta) {
            mostrar "Umbral superado: aplicando dosis de choque";
            aplicar ciprofloxacino en placaControl dosis dosisChoque;
        }
    }
}`,

    sim_errores: `SIMULACION "Errores semanticos de la tabla" {
    bacteria b1 { poblacion: 100 celulas }
    antibiotico a1 { concentracion: 5 mg }
    placa p1 { capacidad: 1000 celulas }
    Variable(n);
    Variable(texto, "alto");

    sembrar b2 en p1 cantidad 100;
    aplicar a1 en p2 dosis 5;
    sembrar a1 en p1 cantidad 100;
    sembrar b1 en a1 cantidad 100;
    aplicar a1 en p1 dosis n;
    aplicar a1 en p1 dosis texto;
    sembrar b1 en p1 cantidad 1.5;
    observar 10 h cada 0 h;
    esperar 5 mg cada 1 h;
    repetir 2.5 veces { }
}`,

    lab_penicilina: `# Modo laboratorio (usa el AFD 24x17 del docente)
laboratorio 'Resistencia a la Penicilina' {
    microscopio {
        agregar bacteria 'E.coli' 500;
        temperatura 37;
        tiempo 20;
    }
    curar {
        antibiotico 'Penicilina';
        poder 80;
        hora 6;
    }
    observar;
}`,

    lab_competencia: `# Modo laboratorio: grupo de control con dos bacterias
laboratorio 'Competencia sin antibiotico' {
    microscopio {
        agregar bacteria 'E.coli' 400;
        agregar bacteria 'S.aureus' 320;
        temperatura 37;
        tiempo 16;
    }
    observar;
}`
  };

  // Referencias DOM
  const codeEditor = document.getElementById('codeEditor');
  const lineNumbers = document.getElementById('lineNumbers');
  const presetSelect = document.getElementById('presetSelect');
  const modeBadge = document.getElementById('modeBadge');
  const engineBadge = document.getElementById('engineBadge');
  const statusPill = document.getElementById('statusPill');
  const statusText = document.getElementById('statusText');
  const protocolWarning = document.getElementById('protocolWarning');

  const btnRun = document.getElementById('btnRun');
  const btnReset = document.getElementById('btnReset');
  const btnClear = document.getElementById('btnClear');

  const canvas = document.getElementById('simCanvas');
  const ctx = canvas.getContext('2d');
  const visualSection = document.getElementById('visualSection');
  const textSection = document.getElementById('textSection');

  const btnPlay = document.getElementById('btnPlay');
  const btnRestart = document.getElementById('btnRestart');
  const btnSpeed = document.getElementById('btnSpeed');
  const timeSlider = document.getElementById('timeSlider');
  const timeReadout = document.getElementById('timeReadout');

  const mInicial = document.getElementById('mInicial');
  const mPico = document.getElementById('mPico');
  const mFinal = document.getElementById('mFinal');
  const mEstado = document.getElementById('mEstado');
  const logCount = document.getElementById('logCount');
  const simTextLog = document.getElementById('simTextLog');

  const tbodyLexico = document.getElementById('tbodyLexico');
  const tbodySintactico = document.getElementById('tbodySintactico');
  const tbodySemantico = document.getElementById('tbodySemantico');
  const sintacticoCaption = document.getElementById('sintacticoCaption');

  const lexicoErrorBox = document.getElementById('lexicoErrorBox');
  const sintacticoErrorBox = document.getElementById('sintacticoErrorBox');
  const semanticoErrorBox = document.getElementById('semanticoErrorBox');
  const ejecucionErrorBox = document.getElementById('ejecucionErrorBox');

  const pillLexico = document.getElementById('pillLexico');
  const pillSintactico = document.getElementById('pillSintactico');
  const pillSemantico = document.getElementById('pillSemantico');
  const pillEjecucion = document.getElementById('pillEjecucion');

  const execStatusText = document.getElementById('execStatusText');
  const execEngineText = document.getElementById('execEngineText');
  const execEventsCount = document.getElementById('execEventsCount');
  const execStepsCount = document.getElementById('execStepsCount');
  const execJsonOutput = document.getElementById('execJsonOutput');
  const btnCopyJson = document.getElementById('btnCopyJson');

  // Estado de reproduccion
  let simData = null;
  let currentStep = 0;
  let isPlaying = false;
  let playTimer = null;
  let speedMs = 550;
  let dotCoords = {};

  if (window.location.protocol === 'file:') {
    protocolWarning.classList.remove('hidden');
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function setStatus(label, type = '') {
    statusText.textContent = label;
    statusPill.className = 'status-pill' + (type ? ' ' + type : '');
  }

  function updateEngineBadge(motorNombre) {
    if (!motorNombre) {
      engineBadge.classList.add('hidden');
      execEngineText.textContent = '—';
      return;
    }
    const esIA = motorNombre.toLowerCase().includes('ia');
    engineBadge.textContent = 'Motor: ' + motorNombre;
    engineBadge.className = 'badge ' + (esIA ? 'badge-ia' : 'badge-neutral');
    engineBadge.classList.remove('hidden');
    execEngineText.textContent = motorNombre;
  }

  function updateLineNumbers() {
    const lines = codeEditor.value.split('\n').length;
    let out = '';
    for (let i = 1; i <= lines; i++) {
      out += i + (i < lines ? '\n' : '');
    }
    lineNumbers.textContent = out;

    const clean = codeEditor.value.replace(/^(\s|#[^\n]*\n)*/g, '');
    const mode = /^SIMULACION\b/.test(clean) ? 'SIMULACION' : 'laboratorio';
    modeBadge.textContent = 'Modo detectado: ' + mode;
  }

  function switchTab(tabName) {
    document.querySelectorAll('.tab-btn').forEach(btn => {
      btn.classList.toggle('active', btn.dataset.tab === tabName);
    });
    document.querySelectorAll('.tab-panel').forEach(panel => {
      panel.classList.toggle('active', panel.id === 'tab-' + tabName);
    });
  }

  // Tabs
  document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => switchTab(btn.dataset.tab));
  });

  // View mode switcher
  document.querySelectorAll('.chip').forEach(chip => {
    chip.addEventListener('click', () => {
      document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      const v = chip.dataset.view;
      visualSection.classList.toggle('hidden', v === 'texto');
      textSection.classList.toggle('hidden', v === 'canvas');
      textSection.classList.toggle('expanded', v === 'texto');
    });
  });

  // Editor listeners
  codeEditor.addEventListener('input', updateLineNumbers);
  codeEditor.addEventListener('scroll', () => {
    lineNumbers.scrollTop = codeEditor.scrollTop;
  });
  codeEditor.addEventListener('keydown', (e) => {
    if (e.key === 'Tab') {
      e.preventDefault();
      const start = codeEditor.selectionStart;
      const end = codeEditor.selectionEnd;
      codeEditor.value = codeEditor.value.substring(0, start) + '    ' + codeEditor.value.substring(end);
      codeEditor.selectionStart = codeEditor.selectionEnd = start + 4;
      updateLineNumbers();
    } else if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
      e.preventDefault();
      runCode();
    }
  });

  // Presets & Buttons
  function loadPreset(key) {
    stopPlayback();
    codeEditor.value = PRESETS[key] || '';
    updateLineNumbers();
    setStatus('Listo');
  }

  presetSelect.addEventListener('change', () => loadPreset(presetSelect.value));
  btnReset.addEventListener('click', () => loadPreset(presetSelect.value));
  btnClear.addEventListener('click', () => {
    stopPlayback();
    codeEditor.value = '';
    updateLineNumbers();
    updateEngineBadge(null);
    setStatus('Editor limpio');
    drawIdleCanvas('Escribe o selecciona un ejemplo de BioScript y presiona Ejecutar.');
  });
  btnRun.addEventListener('click', runCode);

  btnCopyJson.addEventListener('click', async () => {
    if (!simData) return;
    try {
      await navigator.clipboard.writeText(JSON.stringify(simData, null, 2));
      const old = btnCopyJson.textContent;
      btnCopyJson.textContent = '✓ Copiado';
      setTimeout(() => (btnCopyJson.textContent = old), 1400);
    } catch (_) {
      btnCopyJson.textContent = 'No disponible';
    }
  });

  // Reproductor
  function stopPlayback() {
    isPlaying = false;
    if (playTimer) {
      clearInterval(playTimer);
      playTimer = null;
    }
    btnPlay.textContent = '▶ Reproducir';
  }

  function startPlayback() {
    if (!simData || !simData.lineaTiempo || simData.lineaTiempo.length <= 1) return;
    if (currentStep >= simData.lineaTiempo.length - 1) {
      currentStep = 0;
    }
    isPlaying = true;
    btnPlay.textContent = '⏸ Pausar';
    playTimer = setInterval(() => {
      if (currentStep < simData.lineaTiempo.length - 1) {
        currentStep++;
        renderSimulationFrame();
      } else {
        stopPlayback();
      }
    }, speedMs);
  }

  btnPlay.addEventListener('click', () => {
    if (isPlaying) stopPlayback();
    else startPlayback();
  });

  btnRestart.addEventListener('click', () => {
    stopPlayback();
    currentStep = 0;
    renderSimulationFrame();
  });

  btnSpeed.addEventListener('click', () => {
    if (speedMs === 550) {
      speedMs = 240;
      btnSpeed.textContent = '2×';
    } else if (speedMs === 240) {
      speedMs = 950;
      btnSpeed.textContent = '0.5×';
    } else {
      speedMs = 550;
      btnSpeed.textContent = '1×';
    }
    if (isPlaying) {
      stopPlayback();
      startPlayback();
    }
  });

  timeSlider.addEventListener('input', () => {
    stopPlayback();
    currentStep = parseInt(timeSlider.value, 10) || 0;
    renderSimulationFrame();
  });

  // PRNG deterministico para posiciones de bacterias en la placa de Petri
  function mulberry32(seed) {
    let a = seed >>> 0;
    return function () {
      a |= 0;
      a = (a + 0x6d2b79f5) | 0;
      let t = Math.imul(a ^ (a >>> 15), 1 | a);
      t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
      return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
  }

  function buildDotPool(bacterias) {
    dotCoords = {};
    bacterias.forEach((b, idx) => {
      const rand = mulberry32(1337 + idx * 911);
      const pts = [];
      for (let i = 0; i < 220; i++) {
        const angle = rand() * Math.PI * 2;
        const radius = Math.sqrt(rand()) * 0.86;
        const size = 2.0 + rand() * 2.2;
        pts.push({
          dx: Math.cos(angle) * radius,
          dy: Math.sin(angle) * radius,
          r: size
        });
      }
      dotCoords[b.id] = pts;
    });
  }

  function drawIdleCanvas(message, isError = false) {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#070d19';
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    // Marco sutil
    ctx.strokeStyle = isError ? 'rgba(239,68,68,0.45)' : 'rgba(51,65,85,0.6)';
    ctx.lineWidth = 1.5;
    ctx.strokeRect(12, 12, canvas.width - 24, canvas.height - 24);

    // Placa decorativa al centro
    ctx.beginPath();
    ctx.arc(300, 165, 58, 0, Math.PI * 2);
    ctx.fillStyle = isError ? 'rgba(239,68,68,0.08)' : 'rgba(16,185,129,0.08)';
    ctx.fill();
    ctx.strokeStyle = isError ? '#ef4444' : '#10b981';
    ctx.lineWidth = 2;
    ctx.stroke();

    ctx.fillStyle = isError ? '#fca5a5' : '#cbd5e1';
    ctx.font = 'bold 15px system-ui, sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText(isError ? 'Simulación detenida por error' : 'BioScript — Vista de Simulación', 300, 260);

    ctx.fillStyle = '#94a3b8';
    ctx.font = '12.5px system-ui, sans-serif';
    wrapCanvasText(message, 300, 286, 480, 18);
  }

  function wrapCanvasText(text, x, y, maxWidth, lineHeight) {
    const words = String(text).split(' ');
    let line = '';
    let currY = y;
    for (let n = 0; n < words.length; n++) {
      const testLine = line + words[n] + ' ';
      if (ctx.measureText(testLine).width > maxWidth && n > 0) {
        ctx.fillText(line.trim(), x, currY);
        line = words[n] + ' ';
        currY += lineHeight;
      } else {
        line = testLine;
      }
    }
    if (line.trim()) ctx.fillText(line.trim(), x, currY);
  }

  function renderSimulationFrame() {
    if (!simData || !simData.lineaTiempo || simData.lineaTiempo.length === 0) return;

    const frames = simData.lineaTiempo;
    const frame = frames[currentStep] || frames[0];
    const bacterias = simData.entidades.bacterias || [];

    timeSlider.value = String(currentStep);
    timeReadout.textContent = frame.etiqueta;

    // Resaltar linea aproximada en bitacora
    const logNodes = simTextLog.querySelectorAll('.log-line');
    logNodes.forEach(node => node.classList.remove('active-step'));
    const matchText = '[' + String(frame.hora.toFixed(1)).padStart(4, '0') + ' h]';
    for (let i = logNodes.length - 1; i >= 0; i--) {
      if (logNodes[i].textContent.includes(matchText)) {
        logNodes[i].classList.add('active-step');
        break;
      }
    }

        const totalPob3D = Object.values(frame.poblaciones || {}).reduce((acc, v) => acc + Number(v || 0), 0);
    const abxActivo3D = Boolean(
      (Array.isArray(frame.antibioticos) && frame.antibioticos.length > 0) ||
      /aplicar|antibiotico|dosis/i.test(frame.nota || '')
    );
    window.__ultimoEstado3D = { poblaciones: frame.poblaciones || {}, poblacion: totalPob3D, antibioticoActivo: abxActivo3D, hora: frame.hora };
    if (typeof window.actualizarEscena3D === 'function') {
      window.actualizarEscena3D(window.__ultimoEstado3D);
    }
    // Dibujar Canvas 600 x 400
    ctx.clearRect(0, 0, 600, 400);
    ctx.fillStyle = '#070d19';
    ctx.fillRect(0, 0, 600, 400);

    // Encabezado del canvas
    ctx.fillStyle = '#f8fafc';
    ctx.font = 'bold 13px system-ui, sans-serif';
    ctx.textAlign = 'left';
    ctx.fillText(simData.titulo.slice(0, 46), 16, 24);

    ctx.fillStyle = '#94a3b8';
    ctx.font = '11.5px ui-monospace, monospace';
    ctx.textAlign = 'right';
    ctx.fillText(
      `Hora: ${frame.etiqueta}  |  Total: ${frame.total} cél.  |  ${simData.parametros.temperatura}°C`,
      584,
      24
    );

    // =========================================
    // ZONA IZQUIERDA: PLACA DE PETRI (x: 16..230)
    // =========================================
    const cx = 122;
    const cy = 198;
    const dishR = 88;

    // Fondo agar
    const agarGrad = ctx.createRadialGradient(cx - 18, cy - 18, 10, cx, cy, dishR);
    agarGrad.addColorStop(0, '#16243b');
    agarGrad.addColorStop(1, '#0b1324');
    ctx.beginPath();
    ctx.arc(cx, cy, dishR, 0, Math.PI * 2);
    ctx.fillStyle = agarGrad;
    ctx.fill();

    // Halo de antibiotico activo
    if (frame.antibioticoActivo && frame.efectividad > 0) {
      const alpha = Math.min(0.32, 0.08 + (frame.efectividad / 100) * 0.24);
      const abGrad = ctx.createRadialGradient(cx, cy, 8, cx, cy, dishR);
      abGrad.addColorStop(0, `rgba(56, 189, 248, ${alpha})`);
      abGrad.addColorStop(1, 'rgba(56, 189, 248, 0.02)');
      ctx.beginPath();
      ctx.arc(cx, cy, dishR - 2, 0, Math.PI * 2);
      ctx.fillStyle = abGrad;
      ctx.fill();
    }

    // Anillos de referencia
    ctx.strokeStyle = 'rgba(148, 163, 184, 0.14)';
    ctx.lineWidth = 1;
    [32, 60].forEach(r => {
      ctx.beginPath();
      ctx.arc(cx, cy, r, 0, Math.PI * 2);
      ctx.stroke();
    });

    // Colonias bacterianas proporcionales a su poblacion
    const cap = Math.max(100, simData.parametros.capacidadMaxima || 4000);
    bacterias.forEach(b => {
      const pop = frame.poblaciones[b.id] || 0;
      const pts = dotCoords[b.id] || [];
      let visibleDots = 0;
      if (pop > 0) {
        const ratio = Math.min(1, pop / Math.max(cap * 0.65, simData.resumen.picoPoblacion || 1));
        visibleDots = Math.max(2, Math.round(ratio * 140));
      }
      ctx.fillStyle = b.color;
      for (let i = 0; i < Math.min(visibleDots, pts.length); i++) {
        const p = pts[i];
        ctx.beginPath();
        ctx.arc(cx + p.dx * (dishR - 8), cy + p.dy * (dishR - 8), p.r, 0, Math.PI * 2);
        ctx.fill();
      }
    });

    // Borde de cristal de la placa
    ctx.beginPath();
    ctx.arc(cx, cy, dishR, 0, Math.PI * 2);
    ctx.strokeStyle = frame.antibioticoActivo ? '#38bdf8' : '#475569';
    ctx.lineWidth = 2.5;
    ctx.stroke();

    // Etiqueta debajo de la placa
    ctx.textAlign = 'center';
    ctx.fillStyle = '#cbd5e1';
    ctx.font = 'bold 11.5px system-ui, sans-serif';
    ctx.fillText('Placa de Petri', cx, 310);

    ctx.font = '11px system-ui, sans-serif';
    ctx.fillStyle = frame.antibioticoActivo ? '#7dd3fc' : '#94a3b8';
    const abText = frame.antibioticoActivo
      ? `Antibiótico: ${frame.antibioticoActivo} (${frame.efectividad}%)`
      : 'Sin antibiótico activo';
    ctx.fillText(abText, cx, 328);

    // =========================================
    // ZONA DERECHA: GRAFICA DE CURVAS (x: 255..582)
    // =========================================
    const gx = 278;
    const gy = 68;
    const gw = 300;
    const gh = 225;

    ctx.fillStyle = '#0b1324';
    ctx.fillRect(gx, gy, gw, gh);
    ctx.strokeStyle = '#243249';
    ctx.lineWidth = 1;
    ctx.strokeRect(gx, gy, gw, gh);

    const maxHour = Math.max(1, frames[frames.length - 1].hora || 1);
    const maxPop = Math.max(100, simData.resumen.picoPoblacion || 100);
    const yMax = Math.ceil((maxPop * 1.15) / 50) * 50;

    // Grilla horizontal + etiquetas eje Y
    ctx.font = '10px ui-monospace, monospace';
    ctx.textAlign = 'right';
    for (let i = 0; i <= 4; i++) {
      const yy = gy + gh - (gh * i) / 4;
      const val = Math.round((yMax * i) / 4);
      ctx.strokeStyle = 'rgba(148, 163, 184, 0.12)';
      ctx.beginPath();
      ctx.moveTo(gx, yy);
      ctx.lineTo(gx + gw, yy);
      ctx.stroke();

      ctx.fillStyle = '#94a3b8';
      ctx.fillText(String(val), gx - 6, yy + 3);
    }

    // Etiquetas eje X
    ctx.textAlign = 'center';
    for (let i = 0; i <= 4; i++) {
      const xx = gx + (gw * i) / 4;
      const hVal = (maxHour * i) / 4;
      ctx.fillStyle = '#94a3b8';
      ctx.fillText(hVal.toFixed(1) + 'h', xx, gy + gh + 16);
    }

    // Marcadores de aplicacion de antibiotico
    (simData.eventos || []).forEach(ev => {
      if (ev.tipo === 'antibiotico') {
        const ex = gx + (Math.min(ev.hora, maxHour) / maxHour) * gw;
        ctx.save();
        ctx.setLineDash([4, 4]);
        ctx.strokeStyle = 'rgba(56, 189, 248, 0.7)';
        ctx.beginPath();
        ctx.moveTo(ex, gy);
        ctx.lineTo(ex, gy + gh);
        ctx.stroke();
        ctx.restore();

        ctx.fillStyle = '#7dd3fc';
        ctx.font = '9.5px system-ui, sans-serif';
        ctx.fillText('💊', ex, gy - 5);
      }
    });

    // Curvas por bacteria
    bacterias.forEach(b => {
      ctx.beginPath();
      ctx.strokeStyle = b.color;
      ctx.lineWidth = 2.2;
      frames.forEach((fr, idx) => {
        const px = gx + (frames.length === 1 ? 0 : (fr.hora / maxHour) * gw);
        const py = gy + gh - ((fr.poblaciones[b.id] || 0) / yMax) * gh;
        if (idx === 0) ctx.moveTo(px, py);
        else ctx.lineTo(px, py);
      });
      ctx.stroke();
    });

    // Cursor vertical del paso actual
    const curX = gx + (frames.length === 1 ? 0 : (frame.hora / maxHour) * gw);
    ctx.strokeStyle = 'rgba(248, 250, 252, 0.5)';
    ctx.lineWidth = 1.2;
    ctx.beginPath();
    ctx.moveTo(curX, gy);
    ctx.lineTo(curX, gy + gh);
    ctx.stroke();

    // Puntos activos en el paso actual
    bacterias.forEach(b => {
      const py = gy + gh - ((frame.poblaciones[b.id] || 0) / yMax) * gh;
      ctx.beginPath();
      ctx.arc(curX, py, 4.2, 0, Math.PI * 2);
      ctx.fillStyle = b.color;
      ctx.fill();
      ctx.strokeStyle = '#ffffff';
      ctx.lineWidth = 1.2;
      ctx.stroke();
    });

    // Leyenda de bacterias
    let lx = gx;
    const ly = 54;
    ctx.textAlign = 'left';
    ctx.font = '11px system-ui, sans-serif';
    bacterias.slice(0, 4).forEach(b => {
      ctx.fillStyle = b.color;
      ctx.fillRect(lx, ly - 8, 10, 10);
      ctx.fillStyle = '#e2e8f0';
      const label = `${b.nombre}: ${frame.poblaciones[b.id] ?? 0}`;
      ctx.fillText(label, lx + 14, ly);
      lx += ctx.measureText(label).width + 26;
    });

    // Barra inferior de nota del paso actual
    ctx.fillStyle = 'rgba(15, 23, 42, 0.9)';
    ctx.fillRect(14, 354, 572, 32);
    ctx.strokeStyle = '#1e293b';
    ctx.strokeRect(14, 354, 572, 32);
    ctx.fillStyle = '#e2e8f0';
    ctx.font = '11.5px system-ui, sans-serif';
    ctx.textAlign = 'left';
    ctx.fillText('Paso actual: ' + frame.nota.slice(0, 82), 24, 374);
  }

  function renderErrorBox(container, title, errors) {
    if (!errors || errors.length === 0) {
      container.innerHTML = '';
      return;
    }
    const items = errors.map(err => `
      <div class="error-item">
        <strong>[${escapeHtml(err.codigo)}] Línea ${err.linea}, Columna ${err.columna}</strong><br>
        Sentencia: <code>${escapeHtml(err.sentencia)}</code><br>
        ${escapeHtml(err.explicacion)}
      </div>
    `).join('');
    container.innerHTML = `<div class="error-card"><h3>${escapeHtml(title)} (${errors.length})</h3>${items}</div>`;
  }

  function setPill(el, text, state = '') {
    el.textContent = text;
    el.className = 'tab-pill' + (state ? ' ' + state : '');
  }

  function renderResults(res) {
    // 1. LEXICO
    const lexErrors = (res.errores || []).filter(e => e.fase === 'lexico');
    renderErrorBox(lexicoErrorBox, 'Error léxico detectado', lexErrors);
    const tokens = res.tokens || [];
    setPill(pillLexico, String(tokens.length), lexErrors.length ? 'err' : 'ok');

    if (tokens.length === 0) {
      tbodyLexico.innerHTML = '<tr><td colspan="5" class="empty-cell">No se generaron tokens.</td></tr>';
    } else {
      tbodyLexico.innerHTML = tokens.map(t => `
        <tr class="${t.nombreToken === 'ERROR' ? 'row-error' : ''}">
          <td>${escapeHtml(t.token)}</td>
          <td>${escapeHtml(t.nombreToken)}</td>
          <td>${t.lexema === null ? '<em>null</em>' : escapeHtml(t.lexema)}</td>
          <td>${escapeHtml(t.linea)}</td>
          <td>${escapeHtml(t.columna)}</td>
        </tr>
      `).join('');
    }

    // 2. SINTACTICO
    const sinErrors = (res.errores || []).filter(e => e.fase === 'sintactico');
    renderErrorBox(sintacticoErrorBox, 'Error sintáctico detectado', sinErrors);
    sintacticoCaption.textContent = res.modo === 'laboratorio'
      ? 'Transiciones del autómata sintáctico AFD (matriz 24 × 17):'
      : 'Seguimiento paso a paso del analizador sintáctico (modo SIMULACION):';

    setPill(pillSintactico, res.sintaxisValida ? 'ACEPTADO' : 'ERROR', res.sintaxisValida ? 'ok' : 'err');
    const seg = res.seguimiento || [];

    if (seg.length === 0) {
      tbodySintactico.innerHTML = '<tr><td colspan="5" class="empty-cell">Sin transiciones registradas.</td></tr>';
    } else {
      tbodySintactico.innerHTML = seg.map(s => `
        <tr class="${s.estadoSiguiente === null ? 'row-error' : ''}">
          <td>${escapeHtml(s.paso)}</td>
          <td>${escapeHtml(s.estadoActual)}</td>
          <td>${escapeHtml(s.nombreToken)} (${escapeHtml(s.token)})</td>
          <td>${s.lexema === null ? '<em>null</em>' : escapeHtml(s.lexema)}</td>
          <td>${s.estadoSiguiente === null ? '<strong>ERROR</strong>' : escapeHtml(s.estadoSiguiente)}</td>
        </tr>
      `).join('');
    }

    // 3. SEMANTICO
    const semErrors = (res.errores || []).filter(e => e.fase === 'semantico');
    renderErrorBox(semanticoErrorBox, 'Errores semánticos detectados', semErrors);

    if (!res.sintaxisValida) {
      setPill(pillSemantico, 'OMITIDO', '');
    } else {
      setPill(
        pillSemantico,
        semErrors.length === 0 ? 'OK' : `${semErrors.length} ERR`,
        semErrors.length === 0 ? 'ok' : 'err'
      );
    }

    const simbolos = res.tablaSimbolos || [];
    if (simbolos.length === 0) {
      tbodySemantico.innerHTML = '<tr><td colspan="5" class="empty-cell">No hay símbolos registrados (requiere análisis sintáctico válido).</td></tr>';
    } else {
      tbodySemantico.innerHTML = simbolos.map(sym => `
        <tr>
          <td>${escapeHtml(sym.lexema)}</td>
          <td>${escapeHtml(sym.token)}</td>
          <td>${escapeHtml(sym.tipo)}</td>
          <td>${sym.valor === null ? '<em>null</em>' : escapeHtml(sym.valor)}</td>
          <td>${escapeHtml(sym.estado)}</td>
        </tr>
      `).join('');
    }

    // 4. EJECUCION + VISTA DE SIMULACION
    const ejErrors = (res.errores || []).filter(e => e.fase === 'ejecucion');
    renderErrorBox(ejecucionErrorBox, 'Error en ejecución', ejErrors);

    if (res.ejecucionValida && res.ejecucion) {
      simData = res.ejecucion;
      currentStep = 0;

      const motorUsado = (simData.parametros && simData.parametros.motorBiologico) || 'Modelo Matematico (PHP)';
      updateEngineBadge(motorUsado);

      setPill(pillEjecucion, 'OK', 'ok');
      setStatus(`Ejecutado (${res.modo})`, 'ok');

      execStatusText.textContent = simData.estado + ' — ' + simData.resumen.estadoCultivo;
      execEventsCount.textContent = String(simData.resumen.eventosTotales);
      execStepsCount.textContent = String(simData.lineaTiempo.length);
      execJsonOutput.textContent = JSON.stringify(simData, null, 2);
      btnCopyJson.disabled = false;

      // Metricas resumen
      mInicial.textContent = simData.resumen.poblacionInicialTotal + ' cél.';
      mPico.textContent = `${simData.resumen.picoPoblacion} (${simData.resumen.horaPico}h)`;
      mFinal.textContent = simData.resumen.poblacionFinalTotal + ' cél.';
      mEstado.textContent = simData.resumen.estadoCultivo;
      logCount.textContent = simData.bitacoraTexto.length + ' registros';

      // Bitacora textual
      simTextLog.innerHTML = simData.bitacoraTexto.map(line => {
        let cls = 'log-line';
        if (line.includes('TRATAMIENTO:')) cls += ' type-tratamiento';
        else if (line.includes('CONCLUSION:')) cls += ' type-conclusion';
        else if (line.includes('SIEMBRA:')) cls += ' type-siembra';
        else if (line.includes('CONDICION SI:')) cls += ' type-condicion';
        else if (line.includes('MOSTRAR:')) cls += ' type-mostrar';
        else if (line.includes('AVISO:')) cls += ' type-aviso';
        return `<div class="${cls}">${escapeHtml(line)}</div>`;
      }).join('');

      // Configurar controles del reproductor
      const maxIdx = Math.max(0, simData.lineaTiempo.length - 1);
      timeSlider.max = String(maxIdx);
      timeSlider.value = '0';
      timeSlider.disabled = maxIdx === 0;
      btnPlay.disabled = maxIdx === 0;
      btnRestart.disabled = maxIdx === 0;
      btnSpeed.disabled = maxIdx === 0;

      buildDotPool(simData.entidades.bacterias || []);
      renderSimulationFrame();
      switchTab('ejecucion');
    } else {
      simData = null;
      stopPlayback();
      updateEngineBadge(null);
      setPill(pillEjecucion, 'DETENIDO', 'err');

      execStatusText.textContent = 'No ejecutado (hay errores en fases previas)';
      execEventsCount.textContent = '0';
      execStepsCount.textContent = '0';
      execJsonOutput.textContent = JSON.stringify({ errores: res.errores }, null, 2);
      btnCopyJson.disabled = true;

      timeSlider.disabled = true;
      btnPlay.disabled = true;
      btnRestart.disabled = true;
      btnSpeed.disabled = true;
      timeReadout.textContent = '0.0 h';

      mInicial.textContent = '—';
      mPico.textContent = '—';
      mFinal.textContent = '—';
      mEstado.textContent = 'Con errores';
      logCount.textContent = (res.errores || []).length + ' errores';

      const firstErr = (res.errores && res.errores[0]) || null;
      if (firstErr) {
        setStatus(`Error ${firstErr.fase} (L${firstErr.linea}:C${firstErr.columna})`, 'error');
        drawIdleCanvas(
          `Error ${firstErr.fase} en línea ${firstErr.linea}, columna ${firstErr.columna}: ${firstErr.explicacion}`,
          true
        );
        simTextLog.innerHTML = (res.errores || []).map(err => `
          <div class="log-line type-error">
            [ERROR ${escapeHtml(err.fase.toUpperCase())}] L${err.linea}:C${err.columna} — ${escapeHtml(err.explicacion)}
          </div>
        `).join('');

        if (firstErr.fase === 'lexico') switchTab('lexico');
        else if (firstErr.fase === 'sintactico') switchTab('sintactico');
        else if (firstErr.fase === 'semantico') switchTab('semantico');
      } else {
        setStatus('Error de análisis', 'error');
        drawIdleCanvas('No se pudo completar el análisis.', true);
      }
    }
  }

  async function runCode() {
    stopPlayback();
    setStatus('Analizando...', 'running');
    btnRun.disabled = true;

    try {
      const response = await fetch('api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ codigo: codeEditor.value })
      });

      const text = await response.text();
      let payload;
      try {
        payload = JSON.parse(text);
      } catch (_) {
        throw new Error(
          'El servidor no devolvió JSON válido. Verifica que estás ejecutando el proyecto desde Apache/XAMPP o php -S.'
        );
      }

      if (!response.ok || !payload.ok) {
        throw new Error(payload.mensaje || 'Error al procesar el programa.');
      }

      renderResults(payload.resultado);
    } catch (err) {
      setStatus('Error de conexión', 'error');
      updateEngineBadge(null);
      drawIdleCanvas(err.message, true);
      simTextLog.innerHTML = `<div class="log-line type-error">${escapeHtml(err.message)}</div>`;
    } finally {
      btnRun.disabled = false;
    }
  }

  // Inicializacion
  loadPreset('sim_penicilina');
  drawIdleCanvas('Presiona "Ejecutar" para analizar el código y visualizar la simulación.');
})();
document.addEventListener('DOMContentLoaded', () => {
  const btn3D = document.getElementById('btnToggle3D');
  const canvas = document.getElementById('simCanvas');
  const visor3d = document.getElementById('visor3d');
  if (!btn3D || !canvas || !visor3d) return;

  let activo3D = false;
  btn3D.addEventListener('click', () => {
    activo3D = !activo3D;
    canvas.style.display = activo3D ? 'none' : 'block';
    visor3d.style.display = activo3D ? 'block' : 'none';
    btn3D.classList.toggle('active', activo3D);
    btn3D.textContent = activo3D ? 'Volver a 2D' : 'Placa 3D';
    if (activo3D && typeof window.actualizarEscena3D === 'function') {
      window.actualizarEscena3D(window.__ultimoEstado3D || { poblacion: 500, antibioticoActivo: false });
      window.dispatchEvent(new Event('resize'));
    }
  });
});