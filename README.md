# BioScript IDE — Entorno Web de Simulación Microbiológica

Proyecto completo de compilador e intérprete para **BioScript EDU** (modos `SIMULACION` y `laboratorio`), siguiendo la arquitectura de los manuales de **Análisis Semántico** (`TablaSimbolos`) y **Ejecución** (`Ejecutor` → JSON → Canvas + Bitácora textual).

## Contenido del paquete

- `index.html` — Interfaz web del IDE (editor con números de línea, vista de simulación visual + texto y 4 pestañas de resultados del intérprete).
- `styles.css` — Hoja de estilos responsiva.
- `app.js` — Controlador del IDE, conexión `fetch` hacia `api.php`, reproductor paso a paso, placa de Petri + gráfica en Canvas y bitácora textual.
- `api.php` — Endpoint JSON (`POST`) que ejecuta las 4 fases desde `bioscript.php`.
- `bioscript.php` — Motor completo en PHP 8+:
  - Análisis léxico (`Tokenizador` / `ParserSimulacion`)
  - Análisis sintáctico (AFD `24 × 17` para `laboratorio` y parser con seguimiento de estados para `SIMULACION`)
  - Análisis semántico (`TablaSimbolos`, `SemanticaLaboratorio` y `SemanticaSimulacion`)
  - Ejecución (`Ejecutor` para ambos modos, generando eventos, línea de tiempo y bitácora textual)
- `ejemplos/` — Archivos `.bse` de prueba para consola o navegador.

## Cómo ejecutarlo en Windows (XAMPP)

1. Descomprime la carpeta `bioscript_ide` dentro de `C:\xampp\htdocs\`.
2. Inicia **Apache** en el Panel de Control de XAMPP.
3. Abre en tu navegador:
   `http://localhost/bioscript_ide/`
4. Presiona **▶ Ejecutar** (o `Ctrl + Enter`).

## Cómo ejecutarlo con el servidor integrado de PHP

Desde PowerShell o CMD dentro de la carpeta `bioscript_ide`:

```bash
php -S localhost:8000
```

Luego abre `http://localhost:8000` en tu navegador.

## Uso por consola (CLI)

```bash
php bioscript.php
php bioscript.php ejemplos/simulacion_penicilina.bse
php bioscript.php ejemplos/laboratorio_penicilina.bse
```
