# 🧬 BioScript IDE — Simulador Microbiológico & Lenguaje de Dominio Específico (DSL)

**BioScript IDE** es un entorno web interactivo que integra un compilador completo (**Léxico, Sintáctico, Semántico y Ejecutor**) junto con un motor de simulación biológica en tiempo real, visualización **2D/3D (Three.js)** y un **Banco de Entidades** para experimentar con bacterias, bacteriófagos (virus), antibióticos y nutrientes.

## ✨ Características Principales

* **Compilador DSL Completo en PHP:** Análisis léxico (línea/columna), sintáctico (transiciones de estado), semántico (tabla de símbolos y verificación de tipos) y ejecutor biológico dinámico.
* **Visor 3D Interactivo (`visor3d.js`):** Placa de Petri en Three.js con esferas bacterianas (`#00FF88`), icosaedros virales (`#FF2A6D`), halos de antibiótico y control de reproducción por hora.
* **Banco de Entidades (`catalogo.js`):** Inserción directa en el código de cepas (*E. coli*, *S. aureus*, *Salmonella*, *Lactobacillus*), virus (*Fago T4*, *Fago Lambda*, *Adenovirus*), antibióticos (*Penicilina*, *Ciprofloxacino*, *Amoxicilina*) y medios nutritivos.

## 🧪 Ejemplo de Sintaxis BioScript DSL

```bioscript
SIMULACION "Coinfeccion Bacteria y Virus" {
    bacteria ecoli { poblacion: 600 celulas }
    virus fagoT4 { poblacion: 120 celulas }
    antibiotico penicilina { concentracion: 65 mg }
    placa petril { capacidad: 5000 celulas }

    nutrientes 120 en petril;
    sembrar ecoli en petril cantidad 600;
    sembrar fagoT4 en petril cantidad 120;
    observar 4 h cada 1 h;
    aplicar penicilina en petril dosis 75;
    observar 6 h cada 1 h;
}
```

## 🚀 Ejecución Local

```bash
git clone https://github.com/lwjlaura-tech/bio-script.git
cd bio-script
php -S localhost:8000
```

## ☁️ Despliegue con Docker (Render / Railway)

```bash
docker build -t bioscript-ide .
docker run -p 8000:8000 bioscript-ide
```

## 👥 Equipo de Desarrollo
* Sebastian · Wily · Alexys — *Ingeniería de Sistemas · Compiladores*
