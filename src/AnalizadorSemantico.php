<?php
class SemanticaSimulacion
{
    private array $ambitos = [[]];
    private array $errores = [];
    private TablaSimbolos $tablaSimbolos;

    public function __construct(?TablaSimbolos $tablaSimbolos = null)
    {
        $this->tablaSimbolos = $tablaSimbolos ?? new TablaSimbolos();
    }

    public function getTablaSimbolos(): TablaSimbolos
    {
        return $this->tablaSimbolos;
    }

    public function Analizar(array $nodos): array
    {
        $this->ambitos = [[]];
        $this->errores = [];
        $this->tablaSimbolos = new TablaSimbolos();
        $this->RevisarBloque($nodos);
        return $this->errores;
    }

    private function Error(array $nodo, array $token, string $codigo, string $mensaje): void
    {
        $this->errores[] = Diagnostico(
            'semantico',
            $codigo,
            $token['linea'],
            $token['columna'],
            $nodo['sentencia'],
            $mensaje
        );
    }

    private function Buscar(string $nombre): ?array
    {
        for ($i = count($this->ambitos) - 1; $i >= 0; $i--) {
            if (array_key_exists($nombre, $this->ambitos[$i])) {
                return $this->ambitos[$i][$nombre];
            }
        }
        return null;
    }

    private function Resolver(array $nodo, array $token): ?array
    {
        if ($token['tipo'] === 'NUM') {
            $numero = (float) $token['valor'];
            if (!is_finite($numero)) {
                $this->Error($nodo, $token, 'E_NUMERO', 'El numero excede la capacidad de representacion.');
                return null;
            }
            return ['tipo' => 'numero', 'valor' => $numero, 'inicializado' => true];
        }
        if ($token['tipo'] === 'CADENA') {
            return ['tipo' => 'cadena', 'valor' => $token['valor'], 'inicializado' => true];
        }

        $nombre = (string) $token['valor'];
        if (str_contains($nombre, '.')) {
            [$entidadNombre, $atributoNombre] = explode('.', $nombre, 2);
            $entidad = $this->Buscar($entidadNombre);
            if ($entidad === null) {
                $this->Error($nodo, $token, 'E_NO_DECLARADO', "El identificador '$nombre' no fue declarado.");
                return null;
            }
            $atributos = $entidad['atributos'] ?? [];
            if (!array_key_exists($atributoNombre, $atributos)) {
                $this->Error(
                    $nodo,
                    $token,
                    'E_ATRIBUTO',
                    "El atributo '$atributoNombre' no existe en '$entidadNombre'."
                );
                return null;
            }
            return $atributos[$atributoNombre];
        }

        $simbolo = $this->Buscar($nombre);
        if ($simbolo === null) {
            $this->Error($nodo, $token, 'E_NO_DECLARADO', "El identificador '$nombre' no fue declarado.");
        } elseif (!$simbolo['inicializado']) {
            $this->Error($nodo, $token, 'E_SIN_VALOR', "La variable '$nombre' no tiene un valor inicial.");
            return null;
        }
        return $simbolo;
    }

    private function ExigirTipo(array $nodo, array $token, string $tipo): ?array
    {
        $simbolo = $this->Resolver($nodo, $token);
        if ($simbolo !== null && $simbolo['tipo'] !== $tipo) {
            $this->Error($nodo, $token, 'E_TIPO', "Se esperaba $tipo y '{$token['texto']}' tiene tipo {$simbolo['tipo']}.");
            return null;
        }
        return $simbolo;
    }

    private function Numero(
        array $nodo,
        array $token,
        bool $entero,
        float $minimo,
        bool $incluirMinimo = true
    ): ?float {
        $dato = $this->ExigirTipo($nodo, $token, 'numero');
        if ($dato === null) {
            return null;
        }
        $numero = $dato['valor'];
        if ($entero && fmod($numero, 1.0) !== 0.0) {
            $this->Error($nodo, $token, 'E_ENTERO', 'Se requiere un numero entero. Se recibio un valor fraccionario.');
        } elseif ($numero < $minimo || (!$incluirMinimo && $numero === $minimo)) {
            $limite = $incluirMinimo ? "mayor o igual que $minimo" : "mayor que $minimo";
            $this->Error($nodo, $token, 'E_RANGO', "El valor debe ser $limite.");
        }
        return $numero;
    }

    private function Declarar(array $nodo): void
    {
        $token = $nodo['nombre'];
        $nombre = $token['valor'];
        $indice = count($this->ambitos) - 1;

        if (array_key_exists($nombre, $this->ambitos[$indice])) {
            $this->Error($nodo, $token, 'E_DUPLICADO', "El nombre '$nombre' ya esta declarado en este bloque.");
            return;
        }

        $claveTabla = $this->tablaSimbolos->Buscar($nombre) === null
            ? $nombre
            : $nombre . ' (ambito ' . $indice . ')';

        if ($nodo['clase'] === 'Variable') {
            $dato = ['tipo' => 'desconocido', 'valor' => null, 'inicializado' => false];
            if ($nodo['valor'] !== null) {
                $dato = $this->Resolver($nodo, $nodo['valor']) ?? $dato;
            }
            $this->tablaSimbolos->Insertar(
                $claveTabla,
                $dato['valor'],
                $dato['inicializado'] ? 'asignado' : 'no_asignado',
                $dato['tipo'],
                ParserSimulacion::CodigoToken('ID')
            );
        } else {
            $this->Resolver($nodo, $nodo['valor']);
            $atributoNombre = (string) $nodo['atributo']['valor'];
            $atributoValor = (float) $nodo['valor']['valor'];
            $atributoUnidad = (string) $nodo['unidad']['valor'];

            $dato = [
                'tipo' => $nodo['clase'],
                'valor' => null,
                'inicializado' => true,
                'atributos' => [
                    $atributoNombre => [
                        'tipo' => 'numero',
                        'valor' => $atributoValor,
                        'unidad' => $atributoUnidad,
                        'inicializado' => true,
                    ],
                ],
            ];
            $valorDescriptivo = $atributoNombre . ': '
                . $nodo['valor']['valor'] . ' ' . $atributoUnidad;
            $this->tablaSimbolos->Insertar(
                $claveTabla,
                $valorDescriptivo,
                'declarado',
                $nodo['clase'],
                ParserSimulacion::CodigoToken($nodo['clase'])
            );
        }

        $this->ambitos[$indice][$nombre] = $dato;
    }

    private function RevisarBloque(array $nodos): void
    {
        foreach ($nodos as $nodo) {
            $clase = $nodo['clase'];
            switch ($clase) {
                case 'bacteria':
                case 'virus':
                case 'antibiotico':
                case 'placa':
                case 'Variable':
                    $this->Declarar($nodo);
                    break;

                case 'sembrar':
                case 'aplicar':
                    $tipo = $clase === 'sembrar' ? 'bacteria' : 'antibiotico';
                    if ($clase === 'sembrar' && isset($nodo['origen']['valor'])) {
                        $simOrigen = $this->tablaSimbolos->Buscar($nodo['origen']['valor']);
                        if ($simOrigen !== null && ($simOrigen['tipo'] ?? '') === 'virus') {
                            $tipo = 'virus';
                        }
                    }
                    $parametro = $clase === 'sembrar' ? 'cantidad' : 'dosis';
                    $this->ExigirTipo($nodo, $nodo['origen'], $tipo);
                    $this->ExigirTipo($nodo, $nodo['destino'], 'placa');
                    if ($nodo['parametro']['tipo'] !== $parametro) {
                        $this->Error($nodo, $nodo['parametro'], 'E_PARAMETRO', "La operacion $clase requiere $parametro.");
                    }
                    $this->Numero($nodo, $nodo['valor'], $clase === 'sembrar', 0.0, false);
                    break;

                case 'esperar':
                case 'observar':
                    foreach (['duracion' => 'unidadDuracion', 'intervalo' => 'unidadIntervalo'] as $valor => $unidad) {
                        $this->Numero($nodo, $nodo[$valor], false, 0.0, false);
                        if (!in_array($nodo[$unidad]['valor'], ['h', 'min', 's'], true)) {
                            $this->Error(
                                $nodo,
                                $nodo[$unidad],
                                'E_UNIDAD',
                                "La unidad '{$nodo[$unidad]['valor']}' es incompatible con tiempo. Usa h, min o s."
                            );
                        }
                    }
                    break;

                case 'repetir':
                    $this->Numero($nodo, $nodo['valor'], true, 0.0);
                    $this->ambitos[] = [];
                    $this->RevisarBloque($nodo['cuerpo']);
                    array_pop($this->ambitos);
                    break;

                case 'nutrientes':
                    $this->ExigirTipo($nodo, $nodo['destino'], 'placa');
                    $this->Numero($nodo, $nodo['valor'], false, 0.0, false);
                    break;

                case 'mostrar':
                    $this->Resolver($nodo, $nodo['valor']);
                    break;

                case 'si':
                    $this->Resolver($nodo, $nodo['izquierda']);
                    $this->Resolver($nodo, $nodo['derecha']);
                    $this->ambitos[] = [];
                    $this->RevisarBloque($nodo['cuerpo']);
                    array_pop($this->ambitos);
                    break;
            }
        }
    }
}


/* ============================================================
- ANALISIS SEMANTICO (MODO LABORATORIO)
- ============================================================
 */

function SemanticaLaboratorio(AnalizadorSintactico $parser): array
{
    $pasos = $parser->getSeguimiento();
    $errores = [];
    $atributos = [];
    $bloques = [];
    $poblacionValida = false;
    $tablaSimbolos = new TablaSimbolos();

    if (isset($pasos[1]) && $pasos[1]['token'] === CADENA) {
        $tablaSimbolos->Insertar(
            'experimento',
            $pasos[1]['lexema'],
            'asignado',
            'CADENA',
            LABORATORIO
        );
    }

    $agregarError = function (array $paso, string $codigo, string $mensaje, string $sentencia)
    use (&$errores): void {
        $errores[] = Diagnostico(
            'semantico',
            $codigo,
            $paso['linea'],
            $paso['columna'],
            $sentencia,
            $mensaje
        );
    };

    $contadorBacterias = 0;

    foreach ($pasos as $i => $paso) {
        if (in_array($paso['token'], [MICROSCOPIO, CURAR], true)) {
            $bloques[$paso['token']] = $paso;
        }

        if ($paso['token'] === AGREGAR) {
            $nombreBac = (string) $pasos[$i + 2]['lexema'];
            $cantidad = $pasos[$i + 3];
            $numero = (float) $cantidad['lexema'];
            $sentencia = "agregar bacteria '" . $nombreBac . "' " . $cantidad['lexema'] . ';';

            $contadorBacterias++;
            $claveBac = $tablaSimbolos->Buscar($nombreBac) === null
                ? $nombreBac
                : $nombreBac . ' #' . $contadorBacterias;

            if (!is_finite($numero) || $numero <= 0 || fmod($numero, 1.0) !== 0.0) {
                $agregarError($cantidad, 'E_CANTIDAD', 'La cantidad de bacterias debe ser un entero positivo representable.', $sentencia);
                $tablaSimbolos->Insertar($claveBac, $cantidad['lexema'], 'invalido', 'bacteria', BACTERIA);
            } else {
                $poblacionValida = true;
                $tablaSimbolos->Insertar($claveBac, (int) $numero, 'asignado', 'bacteria', BACTERIA);
            }
        }

        if (!in_array($paso['token'], [TEMPERATURA, TIEMPO, ANTIBIOTICO, PODER, HORA, NUTRIENTES], true)) {
            continue;
        }

        $clave = $paso['token'];
        $valor = $pasos[$i + 1];
        $sentencia = $paso['lexema'] . ' ' . $valor['lexema'] . ';';

        if (isset($atributos[$clave])) {
            $agregarError($paso, 'E_DUPLICADO', "El parametro '{$paso['lexema']}' esta repetido.", $sentencia);
        } else {
            $atributos[$clave] = [
                'paso'      => $valor,
                'numero'    => (float) $valor['lexema'],
                'sentencia' => $sentencia
            ];
            $tablaSimbolos->Insertar(
                (string) $paso['lexema'],
                $clave === ANTIBIOTICO ? $valor['lexema'] : (float) $valor['lexema'],
                'asignado',
                $clave === ANTIBIOTICO ? 'CADENA' : 'NUM',
                $clave
            );
        }

        if ($clave === ANTIBIOTICO) {
            continue;
        }

        $numero = (float) $valor['lexema'];
        if (!is_finite($numero) || fmod($numero, 1.0) !== 0.0) {
            $agregarError($valor, 'E_ENTERO', 'La especificacion v1.0 requiere un numero entero representable.', $sentencia);
            continue;
        }

        $rangos = [TEMPERATURA => [0, 60], TIEMPO => [1, 72], PODER => [0, 100], NUTRIENTES => [1, 500]];
        if (isset($rangos[$clave])) {
            [$minimo, $maximo] = $rangos[$clave];
            if ($numero < $minimo || $numero > $maximo) {
                $agregarError($valor, 'E_RANGO', "El parametro '{$paso['lexema']}' debe estar entre $minimo y $maximo.", $sentencia);
            }
        }
    }

    $obligatorios = [
        MICROSCOPIO => [TEMPERATURA, TIEMPO],
        CURAR       => [ANTIBIOTICO, PODER, HORA]
    ];

    foreach ($bloques as $tipo => $paso) {
        foreach ($obligatorios[$tipo] as $clave) {
            if (!isset($atributos[$clave])) {
                $nombre = strtolower(AnalizadorSintactico::NombreToken($clave));
                $agregarError($paso, 'E_FALTANTE', "Falta declarar '$nombre' en '{$paso['lexema']}'.", $paso['lexema'] . ' { ... }');
            }
        }
    }

    if (!$poblacionValida) {
        $paso = $bloques[CURAR] ?? $bloques[MICROSCOPIO];
        $agregarError($paso, 'E_POBLACION', 'Se requiere al menos una poblacion inicial con cantidad valida.', $paso['lexema'] . ' { ... }');
    }

    if (isset($atributos[HORA], $atributos[TIEMPO])) {
        $hora = $atributos[HORA];
        $tiempo = $atributos[TIEMPO]['numero'];
        if ($hora['numero'] < 0 || $hora['numero'] > $tiempo) {
            $agregarError($hora['paso'], 'E_HORA', "La hora debe estar entre 0 y la duracion del experimento ($tiempo).", $hora['sentencia']);
        }
    }

    return [
        'errores'       => $errores,
        'tablaSimbolos' => $tablaSimbolos
    ];
}