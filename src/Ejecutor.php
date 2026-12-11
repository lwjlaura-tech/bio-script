<?php
class Ejecutor
{
    private const PALETA = [
        '#10b981',
        '#f59e0b',
        '#8b5cf6',
        '#ec4899',
        '#06b6d4',
        '#ef4444'
    ];

    private TablaSimbolos $tablaSimbolos;
    private ?array $resultado = null;
    private ?array $error = null;
    private bool $usoMotorIA = false;

    public function __construct(?TablaSimbolos $tablaSimbolos = null)
    {
        $this->tablaSimbolos = $tablaSimbolos ?? new TablaSimbolos();
    }

    public function getResultado(): ?array
    {
        return $this->resultado;
    }

    public function getError(): ?array
    {
        return $this->error;
    }

    public function getTablaSimbolos(): TablaSimbolos
    {
        return $this->tablaSimbolos;
    }

    public function EjecutarLaboratorio(string $codigo, TablaLexica $tablaLexica): bool
    {
        $this->resultado = null;
        $this->error = null;
        $this->usoMotorIA = false;
        $this->tablaSimbolos = new TablaSimbolos();

        $tokenizador = new Tokenizador($codigo, $tablaLexica);
        $titulo = 'Experimento BioScript';
        $bacteriasIniciales = [];
        $temperatura = 37;
        $tiempo = 24;
        $nutrientes = 100.0;
        $antibiotico = null;
        $poder = 0;
        $horaCurar = null;

        while (true) {
            $token = $tokenizador->getToken();
            if ($token->token === FIN) {
                break;
            }
            if ($token->token === ERROR) {
                $this->error = Diagnostico(
                    'ejecucion',
                    'EJ_LEXICO',
                    $token->linea,
                    $token->columna,
                    (string) ($token->lexema ?? ''),
                    'Error lexico durante la ejecucion.'
                );
                return false;
            }

            if ($token->token === LABORATORIO) {
                $tNombre = $tokenizador->getToken();
                $titulo = (string) ($tNombre->lexema ?? $titulo);
                $this->tablaSimbolos->Insertar('experimento', $titulo, 'asignado', 'CADENA', LABORATORIO);
            } elseif ($token->token === AGREGAR) {
                $tokenizador->getToken();
                $tBac = $tokenizador->getToken();
                $tCant = $tokenizador->getToken();
                $tokenizador->getToken();
                $nombre = (string) $tBac->lexema;
                $cant = (int) round((float) $tCant->lexema);
                if (isset($bacteriasIniciales[$nombre])) {
                    $bacteriasIniciales[$nombre] += $cant;
                } else {
                    $bacteriasIniciales[$nombre] = $cant;
                }
                $this->tablaSimbolos->Insertar($nombre, $bacteriasIniciales[$nombre], 'asignado', 'bacteria', BACTERIA);
            } elseif ($token->token === TEMPERATURA) {
                $tVal = $tokenizador->getToken();
                $tokenizador->getToken();
                $temperatura = (float) $tVal->lexema;
                $this->tablaSimbolos->Insertar('temperatura', $temperatura, 'asignado', 'NUM', TEMPERATURA);
            } elseif ($token->token === TIEMPO) {
                $tVal = $tokenizador->getToken();
                $tokenizador->getToken();
                $tiempo = (int) round((float) $tVal->lexema);
                $this->tablaSimbolos->Insertar('tiempo', $tiempo, 'asignado', 'NUM', TIEMPO);
            } elseif ($token->token === ANTIBIOTICO) {
                $tVal = $tokenizador->getToken();
                $tokenizador->getToken();
                $antibiotico = (string) $tVal->lexema;
                $this->tablaSimbolos->Insertar('antibiotico', $antibiotico, 'asignado', 'CADENA', ANTIBIOTICO);
            } elseif ($token->token === PODER) {
                $tVal = $tokenizador->getToken();
                $tokenizador->getToken();
                $poder = (float) $tVal->lexema;
                $this->tablaSimbolos->Insertar('poder', $poder, 'asignado', 'NUM', PODER);
            } elseif ($token->token === NUTRIENTES) {
                $tVal = $tokenizador->getToken();
                $tokenizador->getToken();
                $nutrientes = (float) $tVal->lexema;
                $this->tablaSimbolos->Insertar('nutrientes', $nutrientes, 'asignado', 'NUM', NUTRIENTES);
            } elseif ($token->token === HORA) {
                $tVal = $tokenizador->getToken();
                $tokenizador->getToken();
                $horaCurar = (int) round((float) $tVal->lexema);
                $this->tablaSimbolos->Insertar('hora', $horaCurar, 'asignado', 'NUM', HORA);
            }
        }

        $poblaciones = [];
        $colores = [];
        $idxColor = 0;
        $totalInicial = 0;

        foreach ($bacteriasIniciales as $nombre => $cant) {
            $poblaciones[$nombre] = (float) $cant;
            $colores[$nombre] = self::PALETA[$idxColor % count(self::PALETA)];
            $idxColor++;
            $totalInicial += $cant;
        }

        $capacidadBase = max(4000, $totalInicial * 18);
        $factorNutrientes = $nutrientes / 100.0;
        $capacidad = max(500, (int) round($capacidadBase * $factorNutrientes));
        $factorTermico = max(0.06, exp(-pow(($temperatura - 37.0) / 14.0, 2)));
        $tasaCrecimiento = 0.36 * $factorTermico;

        $eventos = [];
        $lineaTiempo = [];
        $bitacora = [];

        $eventos[] = [
            'hora'    => 0,
            'tipo'    => 'inicio',
            'titulo'  => 'Inicio del laboratorio',
            'detalle' => sprintf("Experimento '%s' a %.1f C, nutrientes %.0f%% por %d h.", $titulo, $temperatura, $nutrientes, $tiempo)
        ];
        $bitacora[] = sprintf(
            "[00.0 h] INICIO: Experimento '%s' configurado a %.1f C, nutrientes %.0f%% durante %d horas (capacidad aprox. %d celulas).",
            $titulo,
            $temperatura,
            $nutrientes,
            $tiempo,
            $capacidad
        );

        foreach ($bacteriasIniciales as $nombre => $cant) {
            $eventos[] = [
                'hora'    => 0,
                'tipo'    => 'siembra',
                'titulo'  => "Siembra de $nombre",
                'detalle' => "Se agregaron $cant celulas iniciales de $nombre."
            ];
            $bitacora[] = sprintf("[00.0 h] SIEMBRA: Se inoculan %d celulas de '%s' en el microscopio.", $cant, $nombre);
        }

        $antibioticoActivo = null;
        $efectividadActual = 0.0;
        $picoPoblacion = $totalInicial;
        $horaPico = 0.0;

        if ($antibiotico !== null && $horaCurar === 0) {
            $antibioticoActivo = $antibiotico;
            $efectividadActual = $poder;
            $eventos[] = [
                'hora'    => 0,
                'tipo'    => 'antibiotico',
                'titulo'  => "Aplicacion de $antibiotico",
                'detalle' => "Tratamiento aplicado en hora 0 con poder $poder%."
            ];
            $bitacora[] = sprintf("[00.0 h] TRATAMIENTO: Se aplica '%s' (poder %d%%).", $antibiotico, (int) $poder);
        }

        $lineaTiempo[] = [
            'paso'              => 0,
            'hora'              => 0.0,
            'etiqueta'          => '0.0 h',
            'poblaciones'       => $this->RedondearMapa($poblaciones),
            'total'             => $totalInicial,
            'antibioticoActivo' => $antibioticoActivo,
            'efectividad'       => round($efectividadActual, 1),
            'nota'              => 'Estado inicial del cultivo.'
        ];

        for ($h = 1; $h <= $tiempo; $h++) {
            $nota = '';

            if ($antibiotico !== null && $horaCurar === $h) {
                $antibioticoActivo = $antibiotico;
                $efectividadActual = $poder;
                $eventos[] = [
                    'hora'    => $h,
                    'tipo'    => 'antibiotico',
                    'titulo'  => "Aplicacion de $antibiotico",
                    'detalle' => sprintf("Se administra '%s' con poder %d%% en la hora %d.", $antibiotico, (int) $poder, $h)
                ];
                $bitacora[] = sprintf(
                    "[%04.1f h] TRATAMIENTO: Se aplica antibiotico '%s' con poder %d%%.",
                    (float) $h,
                    $antibiotico,
                    (int) $poder
                );
                $nota = "Aplicacion de $antibiotico ($poder%).";
            }

            $totalPrevio = array_sum($poblaciones);
            $tasaMuerte = 0.0;

            if ($antibioticoActivo !== null) {
                $horasTranscurridas = max(0, $h - ($horaCurar ?? 0));
                $efectividadActual = $poder * exp(-0.025 * $horasTranscurridas);
                $tasaMuerte = ($efectividadActual / 100.0) * 0.58;
            }

            foreach ($poblaciones as $nombre => $valor) {
                if ($valor <= 0.0) {
                    continue;
                }
                $predIA = $this->ConsultarModeloIA(
                    (float) $temperatura,
                    $nutrientes,
                    $efectividadActual,
                    $valor,
                    (float) $capacidadBase
                );

                if ($predIA !== null) {
                    $nuevo = $predIA;
                } else {
                    $crecimiento = $tasaCrecimiento * $valor * max(0.0, 1.0 - ($totalPrevio / $capacidad));
                    $muerte = $tasaMuerte * $valor;
                    $nuevo = $valor + $crecimiento - $muerte;
                    if ($nuevo < 1.0 && $tasaMuerte > $tasaCrecimiento) {
                        $nuevo = 0.0;
                    }
                }
                $poblaciones[$nombre] = max(0.0, min($capacidad, $nuevo));
            }

            $redondeado = $this->RedondearMapa($poblaciones);
            $totalActual = array_sum($redondeado);

            if ($totalActual > $picoPoblacion) {
                $picoPoblacion = $totalActual;
                $horaPico = (float) $h;
            }

            if ($nota === '') {
                $nota = $antibioticoActivo !== null
                    ? sprintf("Bajo efecto de %s (eficacia %.0f%%): %d celulas.", $antibioticoActivo, $efectividadActual, $totalActual)
                    : sprintf("Crecimiento a %.0f C: %d celulas totales.", $temperatura, $totalActual);
            }

            $lineaTiempo[] = [
                'paso'              => $h,
                'hora'              => (float) $h,
                'etiqueta'          => sprintf('%.1f h', (float) $h),
                'poblaciones'       => $redondeado,
                'total'             => $totalActual,
                'antibioticoActivo' => $antibioticoActivo,
                'efectividad'       => round($efectividadActual, 1),
                'nota'              => $nota
            ];

            $detallePob = $this->FormatearPoblaciones($redondeado);
            $bitacora[] = sprintf("[%04.1f h] OBSERVACION: %s (Total: %d celulas).", (float) $h, $detallePob, $totalActual);
        }

        $totalFinal = $lineaTiempo[count($lineaTiempo) - 1]['total'];
        $estadoCultivo = $this->ClasificarResultado($totalInicial, $totalFinal, $capacidad);

        $eventos[] = [
            'hora'    => $tiempo,
            'tipo'    => 'fin',
            'titulo'  => 'Observacion final',
            'detalle' => sprintf("Resultado: %s. Poblacion final: %d celulas.", $estadoCultivo, $totalFinal)
        ];
        $bitacora[] = sprintf(
            "[%04.1f h] CONCLUSION: %s. Inicio: %d -> Pico: %d (%.1f h) -> Final: %d celulas.",
            (float) $tiempo,
            $estadoCultivo,
            $totalInicial,
            $picoPoblacion,
            $horaPico,
            $totalFinal
        );

        $entidadesBacterias = [];
        $ultimas = $lineaTiempo[count($lineaTiempo) - 1]['poblaciones'];
        foreach ($bacteriasIniciales as $nombre => $cant) {
            $finBac = $ultimas[$nombre] ?? 0;
            $entidadesBacterias[] = [
                'id'               => $nombre,
                'nombre'           => $nombre,
                'poblacionInicial' => $cant,
                'poblacionFinal'   => $finBac,
                'color'            => $colores[$nombre],
                'estadoFinal'      => $finBac === 0 ? 'Erradicada' : ($finBac < $cant ? 'Reducida' : 'Activa')
            ];
        }

        $entidadesAntibioticos = [];
        if ($antibiotico !== null) {
            $entidadesAntibioticos[] = [
                'id'             => $antibiotico,
                'nombre'         => $antibiotico,
                'concentracion'  => $poder,
                'unidad'         => '%',
                'aplicadoEnHora' => $horaCurar
            ];
        }

        $this->resultado = [
            'estado'     => 'COMPLETADO',
            'modo'       => 'laboratorio',
            'titulo'     => $titulo,
            'parametros' => [
                'temperatura'        => $temperatura,
                'duracionTotalHoras' => (float) $tiempo,
                'capacidadMaxima'    => $capacidad,
                'motorBiologico'     => $this->usoMotorIA ? 'IA RandomForest (Python)' : 'Modelo Matematico (PHP)'
            ],
            'entidades' => [
                'bacterias'    => $entidadesBacterias,
                'antibioticos' => $entidadesAntibioticos,
                'placas'       => [[
                    'id'        => 'microscopio',
                    'nombre'    => 'Placa del microscopio',
                    'capacidad' => $capacidad,
                    'unidad'    => 'celulas'
                ]]
            ],
            'eventos'       => $eventos,
            'lineaTiempo'   => $lineaTiempo,
            'bitacoraTexto' => $bitacora,
            'resumen'       => [
                'poblacionInicialTotal' => $totalInicial,
                'poblacionFinalTotal'   => $totalFinal,
                'picoPoblacion'         => $picoPoblacion,
                'horaPico'              => $horaPico,
                'eventosTotales'        => count($eventos),
                'estadoCultivo'         => $estadoCultivo
            ]
        ];

        return true;
    }

    public function EjecutarSimulacion(array $nodos, string $titulo): bool
    {
        $this->resultado = null;
        $this->error = null;
        $this->usoMotorIA = false;
        $this->tablaSimbolos = new TablaSimbolos();

        $estado = [
            'ambitos'            => [[]],
            'bacteriasDef'       => [],
            'virusDef'           => [],
            'antibioticosDef'    => [],
            'placas'             => [],
            'poblacionInicial'   => [],
            'colores'            => [],
            'colorIdx'           => 0,
            'relojHoras'         => 0.0,
            'eventos'            => [],
            'lineaTiempo'        => [],
            'bitacora'           => [],
            'paso'               => 0,
            'picoPoblacion'      => 0,
            'horaPico'           => 0.0,
            'antibioticoActivo'  => null,
            'efectividadActual'  => 0.0,
            'antibioticosUsados' => []
        ];

        $estado['eventos'][] = [
            'hora'    => 0.0,
            'tipo'    => 'inicio',
            'titulo'  => 'Inicio de simulacion',
            'detalle' => "Se inicia la simulacion '$titulo'."
        ];
        $estado['bitacora'][] = "[00.0 h] INICIO: Simulacion '$titulo'.";

        $this->EjecutarBloqueSimulacion($nodos, $estado);

        if (empty($estado['lineaTiempo'])) {
            $this->RegistrarFrameSimulacion($estado, 'Estado inicial registrado sin intervalos de espera.');
        }

        $ultFrame = $estado['lineaTiempo'][count($estado['lineaTiempo']) - 1];
        $totalInicial = array_sum($estado['poblacionInicial']);
        $totalFinal = $ultFrame['total'];

        $capacidadTotal = 0;
        $entidadesPlacas = [];
        foreach ($estado['placas'] as $idPlaca => $p) {
            $capacidadTotal += $p['capacidad'];
            $entidadesPlacas[] = [
                'id'        => $idPlaca,
                'nombre'    => $idPlaca,
                'capacidad' => $p['capacidad'],
                'unidad'    => $p['unidad']
            ];
        }
        if ($capacidadTotal <= 0) {
            $capacidadTotal = max(4000, $totalInicial * 10);
        }

        $estadoCultivo = $totalInicial === 0
            ? 'Sin poblacion sembrada'
            : $this->ClasificarResultado($totalInicial, $totalFinal, $capacidadTotal);

        $estado['eventos'][] = [
            'hora'    => round($estado['relojHoras'], 2),
            'tipo'    => 'fin',
            'titulo'  => 'Fin de simulacion',
            'detalle' => sprintf("Resultado: %s. Poblacion final: %d celulas.", $estadoCultivo, $totalFinal)
        ];
        $estado['bitacora'][] = sprintf(
            "[%04.1f h] CONCLUSION: %s. Inicio: %d -> Pico: %d (%.1f h) -> Final: %d celulas.",
            $estado['relojHoras'],
            $estadoCultivo,
            $totalInicial,
            $estado['picoPoblacion'],
            $estado['horaPico'],
            $totalFinal
        );

        $entidadesBacterias = [];
        foreach ($estado['bacteriasDef'] as $idBac => $def) {
            $ini = $estado['poblacionInicial'][$idBac] ?? 0;
            $fin = $ultFrame['poblaciones'][$idBac] ?? 0;
            $entidadesBacterias[] = [
                'id'               => $idBac,
                'nombre'           => $idBac,
                'poblacionInicial' => $ini,
                'poblacionFinal'   => $fin,
                'color'            => $estado['colores'][$idBac] ?? self::PALETA[0],
                'estadoFinal'      => $ini === 0 ? 'Declarada' : ($fin === 0 ? 'Erradicada' : ($fin < $ini ? 'Reducida' : 'Activa'))
            ];
        }

        $entidadesAntibioticos = [];
        foreach ($estado['antibioticosDef'] as $idAb => $def) {
            $entidadesAntibioticos[] = [
                'id'             => $idAb,
                'nombre'         => $idAb,
                'concentracion'  => $def['valor'],
                'unidad'         => $def['unidad'],
                'aplicadoEnHora' => $estado['antibioticosUsados'][$idAb] ?? null
            ];
        }

        $this->resultado = [
            'estado'     => 'COMPLETADO',
            'modo'       => 'SIMULACION',
            'titulo'     => $titulo,
            'parametros' => [
                'temperatura'        => 37,
                'duracionTotalHoras' => round($estado['relojHoras'], 2),
                'capacidadMaxima'    => $capacidadTotal,
                'motorBiologico'     => $this->usoMotorIA ? 'IA RandomForest (Python)' : 'Modelo Matematico (PHP)'
            ],
            'entidades' => [
                'bacterias'    => $entidadesBacterias,
                'antibioticos' => $entidadesAntibioticos,
                'placas'       => $entidadesPlacas
            ],
            'eventos'       => $estado['eventos'],
            'lineaTiempo'   => $estado['lineaTiempo'],
            'bitacoraTexto' => $estado['bitacora'],
            'resumen'       => [
                'poblacionInicialTotal' => $totalInicial,
                'poblacionFinalTotal'   => $totalFinal,
                'picoPoblacion'         => $estado['picoPoblacion'],
                'horaPico'              => round($estado['horaPico'], 2),
                'eventosTotales'        => count($estado['eventos']),
                'estadoCultivo'         => $estadoCultivo
            ]
        ];

        return true;
    }

    private function EjecutarBloqueSimulacion(array $nodos, array &$estado): void
    {
        foreach ($nodos as $nodo) {
            $clase = $nodo['clase'];

            switch ($clase) {
                case 'virus':
                    $id = $nodo['nombre']['valor'];
                    $val = (float) $nodo['valor']['valor'];
                    $uni = $nodo['unidad']['valor'];
                    $estado['bacteriasDef'][$id] = ['valor' => $val, 'unidad' => $uni];
                    $estado['virusDef'][$id] = true;
                    if (!isset($estado['colores'][$id])) {
                        $estado['colores'][$id] = self::PALETA[$estado['colorIdx'] % count(self::PALETA)];
                        $estado['colorIdx']++;
                    }
                    $this->tablaSimbolos->Insertar($id, "$val $uni", 'declarado', 'virus', 101);
                    $estado['bitacora'][] = sprintf(
                        "[%04.1f h] ENTIDAD: Virus '%s' declarado (%s: %s %s).",
                        $estado['relojHoras'],
                        $id,
                        $nodo['atributo']['valor'],
                        $val,
                        $uni
                    );
                    break;

                case 'bacteria':
                    $id = $nodo['nombre']['valor'];
                    $val = (float) $nodo['valor']['valor'];
                    $uni = $nodo['unidad']['valor'];
                    $estado['bacteriasDef'][$id] = ['valor' => $val, 'unidad' => $uni];
                    if (!isset($estado['colores'][$id])) {
                        $estado['colores'][$id] = self::PALETA[$estado['colorIdx'] % count(self::PALETA)];
                        $estado['colorIdx']++;
                    }
                    $this->tablaSimbolos->Insertar($id, "$val $uni", 'declarado', 'bacteria', 101);
                    $estado['bitacora'][] = sprintf(
                        "[%04.1f h] ENTIDAD: Bacteria '%s' declarada (%s: %s %s).",
                        $estado['relojHoras'],
                        $id,
                        $nodo['atributo']['valor'],
                        $nodo['valor']['valor'],
                        $uni
                    );
                    break;

                case 'antibiotico':
                    $id = $nodo['nombre']['valor'];
                    $val = (float) $nodo['valor']['valor'];
                    $uni = $nodo['unidad']['valor'];
                    $estado['antibioticosDef'][$id] = ['valor' => $val, 'unidad' => $uni];
                    $this->tablaSimbolos->Insertar($id, "$val $uni", 'declarado', 'antibiotico', 102);
                    $estado['bitacora'][] = sprintf(
                        "[%04.1f h] ENTIDAD: Antibiotico '%s' declarado (%s: %s %s).",
                        $estado['relojHoras'],
                        $id,
                        $nodo['atributo']['valor'],
                        $nodo['valor']['valor'],
                        $uni
                    );
                    break;

                case 'placa':
                    $id = $nodo['nombre']['valor'];
                    $cap = max(100, (int) round((float) $nodo['valor']['valor']));
                    $uni = $nodo['unidad']['valor'];
                    $estado['placas'][$id] = [
                        'capacidad'   => $cap,
                        'unidad'      => $uni,
                        'nutrientes'  => 100.0,
                        'bacterias'   => [],
                        'antibiotico' => null,
                        'potencia'    => 0.0
                    ];
                    $this->tablaSimbolos->Insertar($id, "$cap $uni", 'declarado', 'placa', 103);
                    $estado['bitacora'][] = sprintf(
                        "[%04.1f h] ENTIDAD: Placa '%s' preparada (capacidad: %d %s).",
                        $estado['relojHoras'],
                        $id,
                        $cap,
                        $uni
                    );
                    break;

                case 'Variable':
                    $id = $nodo['nombre']['valor'];
                    $val = null;
                    $estadoVar = 'no_asignado';
                    $tipoVar = 'desconocido';
                    if ($nodo['valor'] !== null) {
                        $res = $this->ResolverValorSim($nodo['valor'], $estado);
                        $val = $res['valor'];
                        $tipoVar = $res['tipo'];
                        $estadoVar = 'asignado';
                    }
                    $nivel = count($estado['ambitos']) - 1;
                    $estado['ambitos'][$nivel][$id] = ['tipo' => $tipoVar, 'valor' => $val];
                    if ($this->tablaSimbolos->Buscar($id) !== null) {
                        $this->tablaSimbolos->ActualizarValor($id, $val);
                        $this->tablaSimbolos->ActualizarEstado($id, $estadoVar);
                    } else {
                        $this->tablaSimbolos->Insertar($id, $val, $estadoVar, $tipoVar, 120);
                    }
                    break;

                case 'sembrar':
                    $bac = $nodo['origen']['valor'];
                    $placa = $nodo['destino']['valor'];
                    $cant = (int) round((float) $this->ResolverValorSim($nodo['valor'], $estado)['valor']);
                    if (!isset($estado['placas'][$placa]['bacterias'][$bac])) {
                        $estado['placas'][$placa]['bacterias'][$bac] = 0.0;
                    }
                    $estado['placas'][$placa]['bacterias'][$bac] += $cant;
                    $estado['poblacionInicial'][$bac] = ($estado['poblacionInicial'][$bac] ?? 0) + $cant;

                    $estado['eventos'][] = [
                        'hora'    => round($estado['relojHoras'], 2),
                        'tipo'    => 'siembra',
                        'titulo'  => "Siembra de $bac",
                        'detalle' => "Se sembraron $cant celulas de '$bac' en la placa '$placa'."
                    ];
                    $estado['bitacora'][] = sprintf(
                        "[%04.1f h] SIEMBRA: +%d celulas de '%s' en placa '%s'.",
                        $estado['relojHoras'],
                        $cant,
                        $bac,
                        $placa
                    );
                    $this->RegistrarFrameSimulacion($estado, "Siembra de $cant celulas de $bac en $placa.");
                    break;

                case 'aplicar':
                    $ab = $nodo['origen']['valor'];
                    $placa = $nodo['destino']['valor'];
                    $dosis = (float) $this->ResolverValorSim($nodo['valor'], $estado)['valor'];

                    $potenciaNueva = min(95.0, $estado['placas'][$placa]['potencia'] + min(95.0, $dosis * 1.15));
                    $estado['placas'][$placa]['antibiotico'] = $ab;
                    $estado['placas'][$placa]['potencia'] = $potenciaNueva;
                    $estado['antibioticoActivo'] = $ab;
                    $estado['efectividadActual'] = $potenciaNueva;
                    if (!isset($estado['antibioticosUsados'][$ab])) {
                        $estado['antibioticosUsados'][$ab] = round($estado['relojHoras'], 2);
                    }

                    $estado['eventos'][] = [
                        'hora'    => round($estado['relojHoras'], 2),
                        'tipo'    => 'antibiotico',
                        'titulo'  => "Aplicacion de $ab",
                        'detalle' => sprintf("Se aplico '%s' (dosis %.1f) en '%s' (eficacia %.0f%%).", $ab, $dosis, $placa, $potenciaNueva)
                    ];
                    $estado['bitacora'][] = sprintf(
                        "[%04.1f h] TRATAMIENTO: Se aplica '%s' (dosis %.1f) en '%s' (eficacia aprox. %.0f%%).",
                        $estado['relojHoras'],
                        $ab,
                        $dosis,
                        $placa,
                        $potenciaNueva
                    );
                    $this->RegistrarFrameSimulacion($estado, sprintf("Aplicacion de %s en %s (dosis %.1f).", $ab, $placa, $dosis));
                    break;

                case 'esperar':
                case 'observar':
                    $durH = $this->ConvertirAHoras((float) $nodo['duracion']['valor'], $nodo['unidadDuracion']['valor']);
                    $intH = $this->ConvertirAHoras((float) $nodo['intervalo']['valor'], $nodo['unidadIntervalo']['valor']);
                    $pasos = max(1, (int) ceil($durH / max(0.0001, $intH)));
                    $pasos = min($pasos, 120);
                    $dtReal = $durH / $pasos;

                    $etiquetaCmd = $clase === 'observar' ? 'OBSERVACION' : 'ESPERA';
                    $estado['eventos'][] = [
                        'hora'    => round($estado['relojHoras'], 2),
                        'tipo'    => $clase,
                        'titulo'  => ucfirst($clase) . " {$nodo['duracion']['valor']} {$nodo['unidadDuracion']['valor']}",
                        'detalle' => sprintf(
                            "Intervalo cada %s %s (%d pasos).",
                            $nodo['intervalo']['valor'],
                            $nodo['unidadIntervalo']['valor'],
                            $pasos
                        )
                    ];

                    for ($k = 1; $k <= $pasos; $k++) {
                        $estado['relojHoras'] += $dtReal;
                        $this->AvanzarBiologia($estado, $dtReal);
                        $mapaTotales = $this->TotalesPorBacteria($estado);
                        $suma = array_sum($mapaTotales);

                        $nota = sprintf("%s: %s (Total: %d).", $etiquetaCmd, $this->FormatearPoblaciones($mapaTotales), $suma);
                        $this->RegistrarFrameSimulacion($estado, $nota);

                        if ($clase === 'observar' || $k === $pasos) {
                            $estado['bitacora'][] = sprintf(
                                "[%04.1f h] %s: %s (Total: %d celulas).",
                                $estado['relojHoras'],
                                $etiquetaCmd,
                                $this->FormatearPoblaciones($mapaTotales),
                                $suma
                            );
                        }
                    }
                    break;

                case 'repetir':
                    $veces = (int) round((float) $nodo['valor']['valor']);
                    $limite = min($veces, 100);
                    if ($veces > 100) {
                        $estado['bitacora'][] = sprintf(
                            "[%04.1f h] AVISO: repetir %d veces limitado a 100 ciclos para proteccion de memoria.",
                            $estado['relojHoras'],
                            $veces
                        );
                    }
                    for ($c = 1; $c <= $limite; $c++) {
                        $estado['bitacora'][] = sprintf(
                            "[%04.1f h] CICLO %d/%d: Ejecutando bloque repetir.",
                            $estado['relojHoras'],
                            $c,
                            $limite
                        );
                        $estado['ambitos'][] = [];
                        $this->EjecutarBloqueSimulacion($nodo['cuerpo'], $estado);
                        array_pop($estado['ambitos']);
                    }
                    break;

                case 'nutrientes':
                    $placa = $nodo['destino']['valor'];
                    $cant = (float) $this->ResolverValorSim($nodo['valor'], $estado)['valor'];
                    $estado['placas'][$placa]['nutrientes'] = $cant;

                    $estado['eventos'][] = [
                        'hora'    => round($estado['relojHoras'], 2),
                        'tipo'    => 'nutrientes',
                        'titulo'  => "Ajuste de nutrientes en $placa",
                        'detalle' => "Nivel de nutrientes fijado en $cant% para la placa '$placa'."
                    ];
                    $estado['bitacora'][] = sprintf(
                        "[%04.1f h] NUTRIENTES: Nivel ajustado a %.0f%% en placa '%s'.",
                        $estado['relojHoras'],
                        $cant,
                        $placa
                    );
                    $this->RegistrarFrameSimulacion($estado, "Nutrientes en $placa ajustados a $cant%.");
                    break;

                case 'mostrar':
                    $tok = $nodo['valor'];
                    if ($tok['tipo'] === 'ID' && isset($estado['placas'][$tok['valor']])) {
                        $p = $estado['placas'][$tok['valor']];
                        $tot = (int) round(array_sum($p['bacterias']));
                        $nut = (int) round($p['nutrientes'] ?? 100);
                        $msg = "Placa '{$tok['valor']}': $tot/{$p['capacidad']} celulas, nutrientes $nut%.";
                    } else {
                        $res = $this->ResolverValorSim($tok, $estado);
                        $msg = (string) ($res['valor'] ?? '');
                    }
                    $estado['bitacora'][] = sprintf("[%04.1f h] MOSTRAR: %s", $estado['relojHoras'], $msg);
                    break;

                case 'si':
                    $izq = $this->ObtenerMetricaOValor($nodo['izquierda'], $estado);
                    $der = $this->ObtenerMetricaOValor($nodo['derecha'], $estado);
                    $op  = $nodo['operador']['valor'];

                    $cumple = match ($op) {
                        '>'  => $izq > $der,
                        '<'  => $izq < $der,
                        '>=' => $izq >= $der,
                        '<=' => $izq <= $der,
                        '==' => abs($izq - $der) < 0.0001,
                        '!=' => abs($izq - $der) >= 0.0001,
                        default => false
                    };

                    if ($cumple) {
                        $estado['bitacora'][] = sprintf(
                            "[%04.1f h] CONDICION SI: Cumplida (%.0f %s %.0f). Ejecutando bloque.",
                            $estado['relojHoras'],
                            $izq,
                            $op,
                            $der
                        );
                        $estado['ambitos'][] = [];
                        $this->EjecutarBloqueSimulacion($nodo['cuerpo'], $estado);
                        array_pop($estado['ambitos']);
                    } else {
                        $estado['bitacora'][] = sprintf(
                            "[%04.1f h] CONDICION SI: Omitida (%.0f %s %.0f es falso).",
                            $estado['relojHoras'],
                            $izq,
                            $op,
                            $der
                        );
                    }
                    break;
            }
        }
    }

    private function ObtenerMetricaOValor(array $token, array $estado): float
    {
        if ($token['tipo'] === 'ID') {
            $nombre = $token['valor'];
            $totales = $this->TotalesPorBacteria($estado);
            if (isset($totales[$nombre])) {
                return (float) $totales[$nombre];
            }
            if (isset($estado['placas'][$nombre])) {
                return (float) ($estado['placas'][$nombre]['nutrientes'] ?? 100.0);
            }
        }
        return (float) $this->ResolverValorSim($token, $estado)['valor'];
    }

    private function ResolverValorSim(array $token, array $estado): array
    {
        if ($token['tipo'] === 'NUM') {
            return ['tipo' => 'numero', 'valor' => (float) $token['valor']];
        }
        if ($token['tipo'] === 'CADENA') {
            return ['tipo' => 'cadena', 'valor' => $token['valor']];
        }
        $nombre = $token['valor'];
        for ($i = count($estado['ambitos']) - 1; $i >= 0; $i--) {
            if (array_key_exists($nombre, $estado['ambitos'][$i])) {
                return $estado['ambitos'][$i][$nombre];
            }
        }
        return ['tipo' => 'numero', 'valor' => 0.0];
    }

    private function ConvertirAHoras(float $valor, string $unidad): float
    {
        return match ($unidad) {
            'h'     => $valor,
            'min'   => $valor / 60.0,
            's'     => $valor / 3600.0,
            default => $valor
        };
    }

    private function AvanzarBiologia(array &$estado, float $dtHoras): void
    {
        $maxEficacia = 0.0;
        $abActivo = null;

        foreach ($estado['placas'] as $idPlaca => &$placa) {
            $nutrientesPlaca = (float) ($placa['nutrientes'] ?? 100.0);
            $factorNutrientes = $nutrientesPlaca / 100.0;
            $capacidadEfectiva = max(10.0, (float) $placa['capacidad'] * $factorNutrientes);
            $totalPlaca = array_sum($placa['bacterias']);
            $tasaCrecimiento = isset($esVirus) && $esVirus ? ($hayHuespedes ? 0.48 : 0.06) : 0.34;
            $tasaMuerte = 0.0;
            $potenciaActual = (float) $placa['potencia'];

            if ($placa['antibiotico'] !== null && $potenciaActual > 0.0) {
                $tasaMuerteBase = ($potenciaActual / 100.0) * 0.56;
                $tasaMuerte = $tasaMuerteBase;
                $placa['potencia'] = max(0.0, $potenciaActual * exp(-0.025 * $dtHoras));
                if ($placa['potencia'] > $maxEficacia) {
                    $maxEficacia = $placa['potencia'];
                    $abActivo = $placa['antibiotico'];
                }
            }

            $hayHuespedes = false;
            $totalVirusPlaca = 0.0;
            foreach ($placa['bacterias'] as $org => $cantOrg) {
                if (isset($estado['virusDef'][$org])) {
                    $totalVirusPlaca += $cantOrg;
                } elseif ($cantOrg > 0.0) {
                    $hayHuespedes = true;
                }
            }
            $tasaLisis = $totalVirusPlaca > 0.0 ? min(0.45, ($totalVirusPlaca / $capacidadEfectiva) * 1.4) : 0.0;

            foreach ($placa['bacterias'] as $bac => $pob) {
                $esVirus = isset($estado['virusDef'][$bac]);
                if ($esVirus) {
                    $tasaMuerte = 0.0;
                } else {
                    $tasaMuerte = (isset($tasaMuerteBase) ? $tasaMuerteBase : 0.0) + $tasaLisis;
                }
                if ($pob <= 0.0) {
                    continue;
                }
                $predIA = $this->ConsultarModeloIA(
                    37.0,
                    $nutrientesPlaca,
                    $potenciaActual,
                    $pob,
                    (float) $placa['capacidad']
                );

                if ($predIA !== null) {
                    $delta1h = $predIA - $pob;
                    $nuevo = $pob + ($delta1h * $dtHoras);
                } else {
                    $crec = $tasaCrecimiento * $pob * max(0.0, 1.0 - ($totalPlaca / $capacidadEfectiva)) * $dtHoras;
                    $muerte = $tasaMuerte * $pob * $dtHoras;
                    $nuevo = $pob + $crec - $muerte;
                    if ($nuevo < 1.0 && $tasaMuerte > $tasaCrecimiento) {
                        $nuevo = 0.0;
                    }
                }
                $placa['bacterias'][$bac] = max(0.0, min($capacidadEfectiva, $nuevo));
            }
        }
        unset($placa);

        $estado['antibioticoActivo'] = $abActivo;
        $estado['efectividadActual'] = $maxEficacia;
    }

    private function ConsultarModeloIA(
        float $temperatura,
        float $nutrientes,
        float $dosis,
        float $poblacionActual,
        float $capacidad
    ): ?float {
        $payload = json_encode([
            'temperatura'      => $temperatura,
            'nutrientes'       => $nutrientes,
            'dosis'            => $dosis,
            'poblacion_actual' => $poblacionActual,
            'capacidad'        => $capacidad
        ]);

        $contexto = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/json\r\n",
                'content'       => $payload,
                'timeout'       => 0.25,
                'ignore_errors' => true
            ]
        ]);

        $respuesta = @file_get_contents('http://127.0.0.1:5000/predecir', false, $contexto);
        if (!is_string($respuesta) || $respuesta === '') {
            return null;
        }

        $datos = json_decode($respuesta, true);
        if (is_array($datos) && ($datos['ok'] ?? false) === true && isset($datos['poblacion_siguiente'])) {
            $this->usoMotorIA = true;
            return (float) $datos['poblacion_siguiente'];
        }
        return null;
    }

    private function TotalesPorBacteria(array $estado): array
    {
        $totales = [];
        foreach (array_keys($estado['bacteriasDef']) as $bac) {
            $totales[$bac] = 0.0;
        }
        foreach ($estado['placas'] as $placa) {
            foreach ($placa['bacterias'] as $bac => $pob) {
                $totales[$bac] = ($totales[$bac] ?? 0.0) + $pob;
            }
        }
        return $this->RedondearMapa($totales);
    }

    private function RegistrarFrameSimulacion(array &$estado, string $nota): void
    {
        $mapa = $this->TotalesPorBacteria($estado);
        $total = array_sum($mapa);
        if ($total > $estado['picoPoblacion']) {
            $estado['picoPoblacion'] = $total;
            $estado['horaPico'] = $estado['relojHoras'];
        }

        $estado['lineaTiempo'][] = [
            'paso'              => $estado['paso']++,
            'hora'              => round($estado['relojHoras'], 2),
            'etiqueta'          => sprintf('%.1f h', $estado['relojHoras']),
            'poblaciones'       => $mapa,
            'total'             => $total,
            'antibioticoActivo' => $estado['antibioticoActivo'],
            'efectividad'       => round($estado['efectividadActual'], 1),
            'nota'              => $nota
        ];
    }

    private function RedondearMapa(array $mapa): array
    {
        $salida = [];
        foreach ($mapa as $k => $v) {
            $salida[$k] = (int) round($v);
        }
        return $salida;
    }

    private function FormatearPoblaciones(array $mapa): string
    {
        if (empty($mapa)) {
            return 'Sin bacterias sembradas';
        }
        $partes = [];
        foreach ($mapa as $nombre => $cant) {
            $partes[] = "$nombre: $cant";
        }
        return implode(' | ', $partes);
    }

    private function ClasificarResultado(int $inicial, int $final, int $capacidad): string
    {
        if ($final === 0) {
            return 'Erradicacion total';
        }
        if ($final < $inicial * 0.35) {
            return 'Reduccion fuerte por tratamiento';
        }
        if ($final < $inicial) {
            return 'Controlado parcialmente';
        }
        if ($final >= $capacidad * 0.85) {
            return 'Saturacion de la placa';
        }
        return 'Crecimiento bacteriano activo';
    }
}