<?php
function MostrarTablaLexica(TablaLexica $tabla): void
{
    echo "TABLA LEXICA\n";
    echo "============================================================\n\n";
    printf("%-7s %-14s %-12s %s\n", 'Token', 'Nombre', 'Lexema', 'Tipo');
    echo str_repeat('-', 50) . "\n";

    foreach ($tabla->getTabla() as $dato) {
        printf(
            "%-7d %-14s %-12s %s\n",
            $dato['token'],
            AnalizadorSintactico::NombreToken($dato['token']),
            $dato['lexema'],
            $dato['tipo']
        );
    }

    printf("%-7d %-14s %-12s %s\n", CADENA, 'CADENA', "'texto'", 'literal');
    printf("%-7d %-14s %-12s %s\n", NUM,    'NUM',    '0-9',     'literal');
    printf("%-7d %-14s %-12s %s\n", FIN,    'FIN',    '-',       'control');
    printf("%-7d %-14s %-12s %s\n", ERROR,  'ERROR',  '-',       'control');
}

function MostrarMatriz(AnalizadorSintactico $parser): void
{
    echo "MATRIZ DE TRANSICIONES\n";
    echo "============================================================\n\n";
    $encabezados = ['lab','mic','cur','agr','obs','bac','ant','tem',
                'tie','pod','hor','nut','CAD','NUM','{','}',';','FIN'];
    printf("%-5s", 'Edo');
    foreach ($encabezados as $e) {
        printf("%4s", $e);
    }
    echo "\n" . str_repeat('-', 5 + 4 * TOTAL_COLUMNAS) . "\n";

    foreach ($parser->getMatriz() as $estado => $fila) {
        $marca = $estado === 0 ? '>' : ($estado === 21 ? '*' : ' ');
        printf("%-5s", $marca . $estado);
        foreach ($fila as $destino) {
            printf("%4s", $destino === -1 ? '.' : $destino);
        }
        echo "\n";
    }
    echo "\n>  estado inicial    *  estado de aceptacion    .  error\n";
}

function MostrarSeguimiento(AnalizadorSintactico $parser, bool $valido): void
{
    printf("%-5s %-15s %-14s %-30s %s\n", 'Paso', 'Estado actual', 'Token', 'Lexema', 'Estado siguiente');
    echo str_repeat('-', 82) . "\n";

    foreach ($parser->getSeguimiento() as $paso) {
        printf(
            "%-5d %-15d %-14s %-30s %s\n",
            $paso['paso'],
            $paso['estadoActual'],
            $paso['nombreToken'],
            $paso['lexema'] ?? 'null',
            $paso['estadoSiguiente'] ?? 'ERROR'
        );
    }

    echo "\nResultado lexico y sintactico: ", $valido ? 'ACEPTADO' : 'RECHAZADO', "\n";
    if (!$valido) {
        echo $parser->getError()['mensaje'], "\n";
    }
}

function MostrarResultado(array $resultado): void
{
    echo 'Lenguaje: ' . $resultado['modo'] . PHP_EOL;
    echo 'Analisis lexico y sintactico: ' . ($resultado['sintaxisValida'] ? 'ACEPTADO' : 'RECHAZADO') . PHP_EOL;
    if ($resultado['sintaxisValida']) {
        echo 'Analisis semantico: ' . ($resultado['semanticaValida'] ? 'SIN ERRORES' : 'CON ERRORES') . PHP_EOL;
    }
    if ($resultado['ejecucionValida'] && $resultado['ejecucion'] !== null) {
        echo 'Ejecucion: COMPLETADA (' . $resultado['ejecucion']['resumen']['estadoCultivo'] . ')' . PHP_EOL;
        echo "\nBITACORA DE SIMULACION:\n";
        foreach ($resultado['ejecucion']['bitacoraTexto'] as $linea) {
            echo "  $linea\n";
        }
    }
    foreach ($resultado['errores'] as $error) {
        echo "\nError {$error['fase']} [{$error['codigo']}] en linea {$error['linea']}, columna {$error['columna']}\n";
        echo 'Sentencia: ' . $error['sentencia'] . PHP_EOL;
        echo 'Explicacion: ' . $error['explicacion'] . PHP_EOL;
    }
    echo "\nTotal de errores: " . count($resultado['errores']) . PHP_EOL;
}

function EjemploSimulacion(): string
{
    return <<<'BIO'
SIMULACION "Errores semanticos de la tabla" {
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
}
BIO;
}

function EjecutarDemostracion(): void
{
    $codigo = "
# Practica 04 - Resistencia bacteriana
laboratorio 'Resistencia a la Penicilina' {

    microscopio {
        agregar bacteria 'E.coli' 500;
        temperatura 37;
        tiempo 12;
    }

    curar {
        antibiotico 'Penicilina';
        poder 80;
        hora 5;
    }

    observar;
}
";

    $tablaLexica = new TablaLexica();

    echo "BIOSCRIPT - ANALISIS LEXICO, SINTACTICO, SEMANTICO Y EJECUCION\n\n";
    MostrarTablaLexica($tablaLexica);
    echo "\n\n";
    MostrarMatriz(new AnalizadorSintactico(new Tokenizador('', $tablaLexica), false));

    echo "\n\nCOMPROBACION Y EJECUCION COMPLETA\n";
    echo "============================================================\n";
    MostrarResultado(AnalizarPrograma($codigo));
}


/* ============================================================
 * PUNTO DE ENTRADA DIRECTO (CLI O REDIRECCION AL IDE WEB)
 * ============================================================
 */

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
