import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const MAX_BACTERIAS = 5000;
const RADIO_PLACA = 2.4;

const PALETA_BACTERIAS = [0x00ff88, 0x38bdf8, 0x4ade80, 0xfacc15];
const PALETA_VIRUS = [0xff2a6d, 0xa855f7, 0xfb923c];

let escena = null;
let camara = null;
let renderizador = null;
let controles = null;
let mallaBacterias = null;
let mallaVirus = null;
let materialAgar = null;
let haloAntibiotico = null;
let posiciones = [];
const mapaColoresEspecies = new Map();

function esEspecieVirus(nombre) {
  return /virus|fago|phage|covid|sars|hiv|vih|influenza|adenovirus/i.test(String(nombre || ''));
}

function obtenerColorEspecie(nombre) {
  const clave = String(nombre || 'default').toLowerCase().trim();
  if (!mapaColoresEspecies.has(clave)) {
    const esVirus = esEspecieVirus(clave);
    const paleta = esVirus ? PALETA_VIRUS : PALETA_BACTERIAS;
    const idx = mapaColoresEspecies.size % paleta.length;
    mapaColoresEspecies.set(clave, new THREE.Color(paleta[idx]));
  }
  return mapaColoresEspecies.get(clave);
}

function generarPosiciones(cantidad) {
  const lista = [];
  let semilla = 4219;
  const rnd = () => {
    semilla = (semilla * 1664525 + 1013904223) % 4294967296;
    return semilla / 4294967296;
  };

  for (let i = 0; i < cantidad; i++) {
    const r = Math.sqrt(rnd()) * (RADIO_PLACA * 0.88);
    const angulo = rnd() * Math.PI * 2;
    const x = Math.cos(angulo) * r;
    const z = Math.sin(angulo) * r;
    const y = 0.24 + rnd() * 0.08;
    const escala = 0.75 + rnd() * 0.65;
    lista.push({ x, y, z, escala });
  }
  return lista;
}

function iniciarEscena3D(contenedor) {
  if (!contenedor || renderizador) return;

  const ancho = contenedor.clientWidth || 640;
  const alto = contenedor.clientHeight || 400;

  escena = new THREE.Scene();
  escena.background = new THREE.Color(0x050a08);

  camara = new THREE.PerspectiveCamera(45, ancho / alto, 0.1, 100);
  camara.position.set(0, 4.2, 5.2);

  renderizador = new THREE.WebGLRenderer({ antialias: true });
  renderizador.setSize(ancho, alto);
  renderizador.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  contenedor.innerHTML = '';
  contenedor.appendChild(renderizador.domElement);

  controles = new OrbitControls(camara, renderizador.domElement);
  controles.enableDamping = true;
  controles.maxPolarAngle = Math.PI * 0.48;

  escena.add(new THREE.AmbientLight(0x94a3b8, 0.95));

  const luzDireccional = new THREE.DirectionalLight(0xffffff, 1.25);
  luzDireccional.position.set(4, 8, 5);
  escena.add(luzDireccional);

  const luzNeon = new THREE.PointLight(0x00ff88, 1.2, 12);
  luzNeon.position.set(0, 2.5, 0);
  escena.add(luzNeon);

  const paredPlaca = new THREE.Mesh(
    new THREE.CylinderGeometry(RADIO_PLACA, RADIO_PLACA, 0.45, 64, 1, true),
    new THREE.MeshPhysicalMaterial({
      color: 0x94a3b8,
      transparent: true,
      opacity: 0.35,
      roughness: 0.1,
      metalness: 0.1,
      side: THREE.DoubleSide
    })
  );
  paredPlaca.position.y = 0.22;
  escena.add(paredPlaca);

  const basePlaca = new THREE.Mesh(
    new THREE.CylinderGeometry(RADIO_PLACA, RADIO_PLACA, 0.08, 64),
    new THREE.MeshStandardMaterial({
      color: 0x1e293b,
      roughness: 0.6,
      metalness: 0.2
    })
  );
  basePlaca.position.y = -0.02;
  escena.add(basePlaca);

  materialAgar = new THREE.MeshStandardMaterial({
    color: 0x0d261d,
    emissive: 0x06202a,
    roughness: 0.35,
    metalness: 0.05,
    transparent: true,
    opacity: 0.92
  });

  const agar = new THREE.Mesh(
    new THREE.CylinderGeometry(RADIO_PLACA * 0.94, RADIO_PLACA * 0.94, 0.16, 64),
    materialAgar
  );
  agar.position.y = 0.1;
  escena.add(agar);

  haloAntibiotico = new THREE.Mesh(
    new THREE.RingGeometry(0.15, RADIO_PLACA * 0.9, 48),
    new THREE.MeshBasicMaterial({
      color: 0xff2a6d,
      side: THREE.DoubleSide,
      transparent: true,
      opacity: 0.28
    })
  );
  haloAntibiotico.rotation.x = -Math.PI / 2;
  haloAntibiotico.position.y = 0.21;
  haloAntibiotico.visible = false;
  escena.add(haloAntibiotico);

  posiciones = generarPosiciones(MAX_BACTERIAS);

  const geomBacteria = new THREE.SphereGeometry(0.058, 12, 12);
  const matBacteria = new THREE.MeshStandardMaterial({
    color: 0xffffff,
    roughness: 0.3,
    metalness: 0.1
  });

  const geomVirus = new THREE.IcosahedronGeometry(0.036, 0);
  const matVirus = new THREE.MeshStandardMaterial({
    color: 0xffffff,
    roughness: 0.2,
    metalness: 0.35
  });

  mallaBacterias = new THREE.InstancedMesh(geomBacteria, matBacteria, MAX_BACTERIAS);
  mallaVirus = new THREE.InstancedMesh(geomVirus, matVirus, MAX_BACTERIAS);

  const dummy = new THREE.Object3D();
  const colorBase = new THREE.Color(0x00ff88);

  for (let i = 0; i < MAX_BACTERIAS; i++) {
    const p = posiciones[i];
    dummy.position.set(p.x, p.y, p.z);
    dummy.scale.setScalar(p.escala);
    dummy.updateMatrix();
    mallaBacterias.setMatrixAt(i, dummy.matrix);
    mallaBacterias.setColorAt(i, colorBase);

    dummy.position.set(p.z * 0.95, p.y + 0.03, -p.x * 0.95);
    dummy.rotation.set(p.escala, p.x, p.z);
    dummy.updateMatrix();
    mallaVirus.setMatrixAt(i, dummy.matrix);
    mallaVirus.setColorAt(i, colorBase);
  }

  mallaBacterias.count = 0;
  mallaVirus.count = 0;
  escena.add(mallaBacterias);
  escena.add(mallaVirus);

  window.addEventListener('resize', () => {
    if (!renderizador || !camara || !contenedor) return;
    const w = contenedor.clientWidth || 640;
    const h = contenedor.clientHeight || 400;
    camara.aspect = w / h;
    camara.updateProjectionMatrix();
    renderizador.setSize(w, h);
  });

  const animar = () => {
    requestAnimationFrame(animar);
    if (haloAntibiotico && haloAntibiotico.visible) {
      haloAntibiotico.rotation.z += 0.015;
    }
    if (controles) controles.update();
    if (renderizador && escena && camara) {
      renderizador.render(escena, camara);
    }
  };
  animar();
}

window.actualizarEscena3D = function (paso) {
  const contenedor = document.getElementById('visor3d');
  if (!contenedor) return;

  if (!renderizador) {
    iniciarEscena3D(contenedor);
  }

  const poblaciones = paso?.poblaciones && typeof paso.poblaciones === 'object'
    ? paso.poblaciones
    : { default: Number(paso?.poblacion ?? paso?.total ?? 0) };

  const entradas = Object.entries(poblaciones);
  const sumaTotal = entradas.reduce((acc, [, v]) => acc + Math.max(0, Number(v || 0)), 0);
  const factorEscala = sumaTotal > MAX_BACTERIAS ? MAX_BACTERIAS / sumaTotal : 1;

  let idxBac = 0;
  let idxVir = 0;
  const leyenda = [];

  for (const [especie, valorRaw] of entradas) {
    const cantidad = Math.round(Math.max(0, Number(valorRaw || 0)) * factorEscala);
    const color = obtenerColorEspecie(especie);
    const esVirus = esEspecieVirus(especie);
    leyenda.push({
      especie,
      tipo: esVirus ? 'Virus' : 'Bacteria',
      cantidad: Math.round(Number(valorRaw || 0)),
      hex: '#' + color.getHexString()
    });

    if (esVirus) {
      for (let k = 0; k < cantidad && idxVir < MAX_BACTERIAS; k++) {
        mallaVirus.setColorAt(idxVir++, color);
      }
    } else {
      for (let k = 0; k < cantidad && idxBac < MAX_BACTERIAS; k++) {
        mallaBacterias.setColorAt(idxBac++, color);
      }
    }
  }

  if (mallaBacterias) {
    mallaBacterias.count = idxBac;
    mallaBacterias.instanceMatrix.needsUpdate = true;
    if (mallaBacterias.instanceColor) mallaBacterias.instanceColor.needsUpdate = true;
  }

  if (mallaVirus) {
    mallaVirus.count = idxVir;
    mallaVirus.instanceMatrix.needsUpdate = true;
    if (mallaVirus.instanceColor) mallaVirus.instanceColor.needsUpdate = true;
  }

  let badgeLeyenda = document.getElementById('leyenda3d');
  if (!badgeLeyenda && contenedor.parentElement) {
    badgeLeyenda = document.createElement('div');
    badgeLeyenda.id = 'leyenda3d';
    badgeLeyenda.style.cssText = 'display:flex;gap:12px;flex-wrap:wrap;padding:6px 10px;font-size:12px;color:#e2e8f0;background:#0b1220;border-radius:6px;margin-top:6px;';
    contenedor.insertAdjacentElement('afterend', badgeLeyenda);
  }
  if (badgeLeyenda) {
    badgeLeyenda.style.display = contenedor.style.display === 'none' ? 'none' : 'flex';
    badgeLeyenda.innerHTML = leyenda
      .map(item => `<span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:10px;height:10px;border-radius:${item.tipo === 'Virus' ? '2px' : '50%'};background:${item.hex};display:inline-block;"></i>${item.especie} (${item.tipo}): <b>${item.cantidad}</b></span>`)
      .join('');
  }

  const tieneAntibiotico = Boolean(
    paso?.antibioticoActivo ||
    paso?.antibiotico_activo ||
    (Array.isArray(paso?.antibioticos) && paso.antibioticos.length > 0)
  );

  if (haloAntibiotico) haloAntibiotico.visible = tieneAntibiotico;
  if (materialAgar) {
    materialAgar.color.setHex(tieneAntibiotico ? 0x3b1228 : 0x0d261d);
    materialAgar.emissive.setHex(tieneAntibiotico ? 0x4c0519 : 0x06202a);
  }
};