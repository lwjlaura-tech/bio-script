(function () {
  const CATALOGO = {
    bacterias: [
      { nombre: 'ecoli', etiqueta: 'E. coli', poblacion: 600, desc: 'Crecimiento rápido · Sensible a penicilina' },
      { nombre: 'saureus', etiqueta: 'S. aureus', poblacion: 450, desc: 'Coco grampositivo · Alta resistencia' },
      { nombre: 'salmonella', etiqueta: 'Salmonella', poblacion: 500, desc: 'Bacilo entérico · Respuesta moderada' },
      { nombre: 'lactobacillus', etiqueta: 'Lactobacillus', poblacion: 700, desc: 'Flora benéfica · Competencia por nutrientes' }
    ],
    virus: [
      { nombre: 'fagoT4', etiqueta: 'Bacteriófago T4', poblacion: 120, desc: 'Ciclo lítico rápido sobre E. coli' },
      { nombre: 'fagoLambda', etiqueta: 'Fago Lambda', poblacion: 90, desc: 'Replicación sostenida en cultivo mixto' },
      { nombre: 'adenovirus', etiqueta: 'Adenovirus', poblacion: 150, desc: 'Alta tasa de infección · Inmune a antibiótico' }
    ],
    antibioticos: [
      { nombre: 'penicilina', etiqueta: 'Penicilina', conc: 65, dosis: 75, desc: 'Betalactámico · Eficaz contra grampositivos' },
      { nombre: 'ciprofloxacino', etiqueta: 'Ciprofloxacino', conc: 50, dosis: 85, desc: 'Amplio espectro · Inhibe ADN girasa' },
      { nombre: 'amoxicilina', etiqueta: 'Amoxicilina', conc: 80, dosis: 70, desc: 'Acción bactericida progresiva' }
    ],
    nutrientes: [
      { nombre: 'glucosa_alta', etiqueta: 'Glucosa Enriquecida', nivel: 140, desc: 'Aumenta nutrientes al 140% (crecimiento acelerado)' },
      { nombre: 'agar_sangre', etiqueta: 'Agar Sangre', nivel: 120, desc: 'Enriquece el medio al 120% de capacidad' },
      { nombre: 'medio_minimo', etiqueta: 'Medio Mínimo (M9)', nivel: 45, desc: 'Reduce nutrientes al 45% (crecimiento lento)' }
    ]
  };

  function insertarEnSimulacion(tipo, item) {
    const editor = document.getElementById('codeEditor');
    if (!editor) return;

    let src = editor.value.trim();
    if (!/SIMULACION\s+"/i.test(src)) {
      src = [
        'SIMULACION "Laboratorio Personalizado" {',
        '    placa petril { capacidad: 5000 celulas }',
        '    observar 6 h cada 1 h;',
        '}'
      ].join('\n');
    }

    const lineas = src.split('\n');
    let idxApertura = lineas.findIndex(l => l.includes('{') && /SIMULACION|laboratorio/i.test(l));
    let idxCierre = -1;
    for (let i = lineas.length - 1; i >= 0; i--) {
      if (lineas[i].trim() === '}') {
        idxCierre = i;
        break;
      }
    }
    if (idxApertura === -1 || idxCierre === -1) return;

    const matchPlaca = src.match(/placa\s+([a-zA-Z0-9_]+)/);
    const placa = matchPlaca ? matchPlaca[1] : 'petril';
    const declaraciones = [];
    const acciones = [];

    if (!matchPlaca) {
      declaraciones.push(`    placa ${placa} { capacidad: 5000 celulas }`);
    }

    if (tipo === 'bacterias' || tipo === 'virus') {
      const kw = tipo === 'virus' ? 'virus' : 'bacteria';
      if (!new RegExp(`\\b${kw}\\s+${item.nombre}\\b`).test(src)) {
        declaraciones.push(`    ${kw} ${item.nombre} { poblacion: ${item.poblacion} celulas }`);
      }
      acciones.push(`    sembrar ${item.nombre} en ${placa} cantidad ${item.poblacion};`);
    } else if (tipo === 'antibioticos') {
      if (!new RegExp(`\\bantibiotico\\s+${item.nombre}\\b`).test(src)) {
        declaraciones.push(`    antibiotico ${item.nombre} { concentracion: ${item.conc} mg }`);
      }
      acciones.push(`    aplicar ${item.nombre} en ${placa} dosis ${item.dosis};`);
    } else if (tipo === 'nutrientes') {
      acciones.push(`    nutrientes ${item.nivel} en ${placa};`);
    }

    if (!/observar\s+\d+/i.test(src)) {
      acciones.push('    observar 6 h cada 1 h;');
    }

    if (acciones.length > 0) {
      lineas.splice(idxCierre, 0, ...acciones);
    }
    if (declaraciones.length > 0) {
      lineas.splice(idxApertura + 1, 0, ...declaraciones);
    }

    editor.value = lineas.join('\n');
    editor.dispatchEvent(new Event('input', { bubbles: true }));
  }

  function montarPanelCatalogo() {
    const panel = document.getElementById('panelCatalogoBio');
    if (!panel) return;

    panel.innerHTML = `
      <div class="catalogo-header">
        <span class="catalogo-titulo">🧬 BANCO DE ENTIDADES (Clic para añadir y simular)</span>
        <div class="catalogo-tabs">
          <button type="button" class="cat-tab active" data-cat="bacterias">Bacterias</button>
          <button type="button" class="cat-tab" data-cat="virus">Virus</button>
          <button type="button" class="cat-tab" data-cat="antibioticos">Antibióticos</button>
          <button type="button" class="cat-tab" data-cat="nutrientes">Nutrientes</button>
        </div>
      </div>
      <div class="catalogo-grid" id="catalogoGridBio"></div>
    `;

    const grid = panel.querySelector('#catalogoGridBio');

    function renderCategoria(cat) {
      grid.innerHTML = CATALOGO[cat].map((item, idx) => `
        <button type="button" class="cat-chip cat-${cat}" data-idx="${idx}" title="${item.desc}">
          <span class="cat-dot"></span>
          <span class="cat-info">
            <strong>${item.etiqueta}</strong>
            <small>${item.desc}</small>
          </span>
          <span class="cat-add">+ Añadir</span>
        </button>
      `).join('');

      grid.querySelectorAll('.cat-chip').forEach(btn => {
        btn.addEventListener('click', () => {
          const item = CATALOGO[cat][Number(btn.dataset.idx)];
          insertarEnSimulacion(cat, item);
        });
      });
    }

    panel.querySelectorAll('.cat-tab').forEach(tab => {
      tab.addEventListener('click', () => {
        panel.querySelectorAll('.cat-tab').forEach(t => t.classList.remove('active'));
        tab.classList.add('active');
        renderCategoria(tab.dataset.cat);
      });
    });

    renderCategoria('bacterias');
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', montarPanelCatalogo);
  } else {
    montarPanelCatalogo();
  }
})();