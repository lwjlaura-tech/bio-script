<?php
declare(strict_types=1);

/* ============================================================
 * TOKENS DEL LENGUAJE (MODO LABORATORIO)
 * ============================================================ */
const LABORATORIO = 0;
const MICROSCOPIO = 1;
const CURAR       = 2;

const AGREGAR     = 3;
const OBSERVAR    = 4;

const BACTERIA    = 5;
const ANTIBIOTICO = 6;

const TEMPERATURA = 7;
const TIEMPO      = 8;
const PODER       = 9;
const HORA        = 10;
const NUTRIENTES  = 11;

const CADENA      = 12;
const NUM         = 13;

const ALLAVE      = 14;
const CLLAVE      = 15;
const PCOMA       = 16;

const FIN         = 666;
const ERROR       = 999;

const COLUMNA_FIN    = 17;
const TOTAL_COLUMNAS = 18;

/* ============================================================
 * CARGA DE MÓDULOS EN src/
 * ============================================================ */
spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/src/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

require_once __DIR__ . '/src/Tokenizador.php';
require_once __DIR__ . '/src/AnalizadorSintactico.php';
require_once __DIR__ . '/src/AnalizadorSemantico.php';
require_once __DIR__ . '/src/Consola.php';

/* ============================================================
 * ENTRADA COMPLETA DE LAS 4 FASES (USADA POR api.php Y CLI)
 * ============================================================ */
function AnalizarPrograma(string $fuente): array
{
    $sinComentariosIniciales = preg_replace('/\A(?:\s+|#[^\r\n]*(?:\r?\n|$))*/', '', $fuente);
    $modo = preg_match('/\ASIMULACION\b/', $sinComentariosIniciales) ? 'SIMULACION' : 'laboratorio';

    $errores = [];
    $tokens = [];
    $seguimiento = [];
    $tablaSimbolos = [];
    $sintaxisValida = false;
    $semanticaValida = false;
    $ejecucionValida = false;
    $ejecucion = null;

    if ($modo === 'SIMULACION') {
        $parser = new ParserSimulacion($fuente);
        try {
            $nodos = $parser->Analizar();
            $sintaxisValida = true;
            $tokens = $parser->getTokens();
            $seguimiento = $parser->getSeguimiento();

            $semantico = new SemanticaSimulacion();
            $errores = $semantico->Analizar($nodos);
            $tablaSimbolos = $semantico->getTablaSimbolos()->ObtenerLista();
            $semanticaValida = count($errores) === 0;

            if ($semanticaValida) {
                $ejecutor = new Ejecutor();
                $ejecucionValida = $ejecutor->EjecutarSimulacion($nodos, $parser->getTitulo());
                if ($ejecucionValida) {
                    $ejecucion = $ejecutor->getResultado();
                } elseif ($ejecutor->getError() !== null) {
                    $errores[] = $ejecutor->getError();
                }
            }
        } catch (FalloSimulacion $fallo) {
            $tokens = $parser->getTokens();
            $seguimiento = $parser->getSeguimiento();
            $errores = [$fallo->diagnostico];
        }
    } else {
        $tablaLexica = new TablaLexica();
        $tokens = TokenizarLaboratorio($fuente, $tablaLexica);
        $parser = new AnalizadorSintactico(new Tokenizador($fuente, $tablaLexica), true);
        $sintaxisValida = $parser->Analizar();
        $seguimiento = $parser->getSeguimiento();

        if ($sintaxisValida) {
            $resSem = SemanticaLaboratorio($parser);
            $errores = $resSem['errores'];
            $tablaSimbolos = $resSem['tablaSimbolos']->ObtenerLista();
            $semanticaValida = count($errores) === 0;

            if ($semanticaValida) {
                $ejecutor = new Ejecutor();
                $ejecucionValida = $ejecutor->EjecutarLaboratorio($fuente, $tablaLexica);
                if ($ejecucionValida) {
                    $ejecucion = $ejecutor->getResultado();
                } elseif ($ejecutor->getError() !== null) {
                    $errores[] = $ejecutor->getError();
                }
            }
        } else {
            $e = $parser->getError();
            $errores[] = Diagnostico(
                $e['tipo'], 'E_ANALISIS', $e['linea'], $e['columna'],
                $e['lexema'] ?? 'FIN', $e['descripcion']
            );
        }
    }

    return [
        'modo'            => $modo,
        'sintaxisValida'  => $sintaxisValida,
        'semanticaValida' => $semanticaValida,
        'ejecucionValida' => $ejecucionValida,
        'valido'          => $sintaxisValida && $semanticaValida,
        'tokens'          => $tokens,
        'seguimiento'     => $seguimiento,
        'tablaSimbolos'   => $tablaSimbolos,
        'errores'         => $errores,
        'ejecucion'       => $ejecucion
    ];
}

/* ============================================================
 * PUNTO DE ENTRADA DIRECTO (CLI O REDIRECCION AL IDE WEB)
 * ============================================================ */
if (
    isset($_SERVER['SCRIPT_FILENAME']) &&
    realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__
) {
    if (PHP_SAPI === 'cli') {
        if (isset($argv[1])) {
            if (!is_file($argv[1]) || !is_readable($argv[1])) {
                fwrite(STDERR, "No se puede leer el archivo indicado.\n");
                exit(2);
            }
            $fuente = file_get_contents($argv[1]);
            if ($fuente === false) {
                fwrite(STDERR, "Fallo la lectura del archivo.\n");
                exit(2);
            }
            $resultado = AnalizarPrograma($fuente);
            MostrarResultado($resultado);
            exit($resultado['valido'] ? 0 : 1);
        }
        EjecutarDemostracion();
        echo "\n\nDIEZ ERRORES DE LA TABLA DEL AUTOMATA ORIGINAL\n";
        echo EjemploSimulacion() . "\n\n";
        MostrarResultado(AnalizarPrograma(EjemploSimulacion()));
    } else {
        if (is_file(__DIR__ . '/index.html')) {
            header('Location: index.html');
            exit;
        }
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(
            AnalizarPrograma(EjemploSimulacion()),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        );
    }
}