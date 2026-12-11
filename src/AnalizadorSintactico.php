<?php
class AnalizadorSintactico
{
    private Tokenizador $tokenizador;
    private int $estadoActual = 0;
    private bool $seguimientoActivo;
    private array $seguimiento = [];
    private ?array $error = null;
    private array $matriz;

    public function __construct(
        Tokenizador $tokenizador,
        bool $seguimientoActivo = true
    ) {
        $this->tokenizador = $tokenizador;
        $this->seguimientoActivo = $seguimientoActivo;

        $this->matriz = [
            /*        lab mic cur agr obs bac ant tem tie pod hor nut CAD NUM   {   }   ; FIN */
            /*         0   1   2   3   4   5   6   7   8   9  10  11  12  13  14  15  16  17 */
            /*  0 */
            [1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1],
            /*  1 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1,  2, -1, -1, -1, -1, -1],
            /*  2 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1,  3, -1, -1, -1],
            /*  3 */
            [-1,  4, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1],
            /*  4 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 22, -1, -1, -1],
            /*  5 */
            [-1, -1, -1,  6, -1, -1, -1, 10, 10, -1, -1, 10, -1, -1, -1, 11, -1, -1],
            /*  6 */
            [-1, -1, -1, -1, -1,  7, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1],
            /*  7 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1,  8, -1, -1, -1, -1, -1],
            /*  8 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1,  9, -1, -1, -1, -1],
            /*  9 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1,  5, -1],
            /* 10 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1,  9, -1, -1, -1, -1],
            /* 11 */
            [-1, -1, 12, -1, 18, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1],
            /* 12 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 23, -1, -1, -1],
            /* 13 */
            [-1, -1, -1, -1, -1, -1, 14, -1, -1, 16, 16, -1, -1, -1, -1, 17, -1, -1],
            /* 14 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 15, -1, -1, -1, -1, -1],
            /* 15 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 13, -1],
            /* 16 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 15, -1, -1, -1, -1],
            /* 17 */
            [-1, -1, -1, -1, 18, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1],
            /* 18 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 19, -1],
            /* 19 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 20, -1, -1],
            /* 20 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 21],
            /* 21 */
            [-1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1],
            /* 22 */
            [-1, -1, -1,  6, -1, -1, -1, 10, 10, -1, -1, 10, -1, -1, -1, -1, -1, -1],
            /* 23 */
            [-1, -1, -1, -1, -1, -1, 14, -1, -1, 16, 16, -1, -1, -1, -1, -1, -1, -1],
        ];
    }

    public function Analizar(): bool
    {
        $this->estadoActual = 0;
        $this->seguimiento = [];
        $this->error = null;
        $paso = 1;

        while (true) {
            $token = $this->tokenizador->getToken();
            $estadoAnterior = $this->estadoActual;

            if ($token->token === ERROR) {
                $this->RegistrarPaso($paso, $estadoAnterior, $token, null);

                $this->error = $this->CrearError(
                    'lexico',
                    $token,
                    $token->mensaje ?? 'El analizador lexico encontro un lexema no valido.'
                );

                return false;
            }

            $estadoSiguiente = $this->Transicion($estadoAnterior, $token->token);
            $this->RegistrarPaso($paso, $estadoAnterior, $token, $estadoSiguiente);

            if ($estadoSiguiente === null) {
                $this->error = $this->CrearError(
                    'sintactico',
                    $token,
                    $this->DescribirError($estadoAnterior, $token)
                );

                return false;
            }

            $this->estadoActual = $estadoSiguiente;

            if ($token->token === FIN) {
                return $this->estadoActual === 21;
            }

            $paso++;
        }
    }

    public function getEstadoActual(): int
    {
        return $this->estadoActual;
    }

    public function getSeguimiento(): array
    {
        return $this->seguimiento;
    }

    public function getError(): ?array
    {
        return $this->error;
    }

    public function getMatriz(): array
    {
        return $this->matriz;
    }

    public static function Columna(int $token): int
    {
        if ($token === FIN) {
            return COLUMNA_FIN;
        }

        if ($token >= 0 && $token < COLUMNA_FIN) {
            return $token;
        }

        return -1;
    }

    public static function TokenDeColumna(int $columna): int
    {
        return $columna === COLUMNA_FIN ? FIN : $columna;
    }

    private function Transicion(int $estado, int $token): ?int
    {
        $columna = self::Columna($token);

        if ($columna === -1) {
            return null;
        }

        $siguiente = $this->matriz[$estado][$columna];
        return $siguiente === -1 ? null : $siguiente;
    }

    public static function NombreToken(int $token): string
    {
        return match ($token) {
            LABORATORIO => 'LABORATORIO',
            MICROSCOPIO => 'MICROSCOPIO',
            CURAR       => 'CURAR',
            AGREGAR     => 'AGREGAR',
            OBSERVAR    => 'OBSERVAR',
            BACTERIA    => 'bacteria',
        'virus',
            ANTIBIOTICO => 'ANTIBIOTICO',
            TEMPERATURA => 'TEMPERATURA',
            TIEMPO      => 'TIEMPO',
            PODER       => 'PODER',
            HORA        => 'HORA',
            NUTRIENTES  => 'NUTRIENTES',
            CADENA      => 'CADENA',
            NUM         => 'NUM',
            ALLAVE      => 'ALLAVE',
            CLLAVE      => 'CLLAVE',
            PCOMA       => 'PCOMA',
            FIN         => 'FIN',
            ERROR       => 'ERROR',
            default     => 'TOKEN_' . $token
        };
    }

    private function RegistrarPaso(
        int $paso,
        int $estadoActual,
        Token $token,
        ?int $estadoSiguiente
    ): void {
        if (!$this->seguimientoActivo) {
            return;
        }

        $this->seguimiento[] = [
            'paso'            => $paso,
            'estadoActual'    => $estadoActual,
            'token'           => $token->token,
            'nombreToken'     => self::NombreToken($token->token),
            'lexema'          => $token->lexema,
            'linea'           => $token->linea,
            'columna'         => $token->columna,
            'estadoSiguiente' => $estadoSiguiente
        ];
    }

    private function CrearError(
        string $tipo,
        Token $token,
        string $descripcion
    ): array {
        $esperados = $this->TokensEsperados($this->estadoActual);
        $nombre = self::NombreToken($token->token);
        $lexema = $token->lexema === null ? 'null' : "'{$token->lexema}'";
        $listaEsperados = empty($esperados) ? 'ninguno' : implode(', ', $esperados);

        return [
            'tipo'        => $tipo,
            'linea'       => $token->linea,
            'columna'     => $token->columna,
            'estado'      => $this->estadoActual,
            'token'       => $token->token,
            'nombreToken' => $nombre,
            'lexema'      => $token->lexema,
            'esperados'   => $esperados,
            'descripcion' => $descripcion,
            'mensaje'     => sprintf(
                'Error %s en linea %d, columna %d: recibido %s (%s) '
                    . 'en el estado %d; se esperaba: %s. %s',
                $tipo,
                $token->linea,
                $token->columna,
                $nombre,
                $lexema,
                $this->estadoActual,
                $listaEsperados,
                $descripcion
            )
        ];
    }

    private function TokensEsperados(int $estado): array
    {
        $esperados = [];

        foreach ($this->matriz[$estado] ?? [] as $columna => $destino) {
            if ($destino !== -1) {
                $esperados[] = self::NombreToken(self::TokenDeColumna($columna));
            }
        }

        return $esperados;
    }

    private function DescribirError(int $estado, Token $token): string
    {
        if ($token->token === FIN) {
            return match ($estado) {
                0  => 'El archivo esta vacio; todo experimento empieza con laboratorio.',
                1  => 'Falta el nombre del experimento entre comillas.',
                2  => 'Falta abrir el laboratorio con una llave.',
                3  => 'Falta el bloque microscopio, que es obligatorio.',
                4  => 'Falta abrir el microscopio con una llave.',
                5  => 'Falta cerrar el microscopio con una llave.',
                6, 7, 8, 10 => 'La instruccion del microscopio quedo incompleta.',
                9, 15, 18 => 'Falta el punto y coma al final de la instruccion.',
                11, 17 => 'Todo experimento debe terminar con la instruccion observar.',
                12 => 'Falta abrir el bloque curar con una llave.',
                13 => 'Falta cerrar el bloque curar con una llave.',
                14, 16 => 'La instruccion de curar quedo incompleta.',
                19 => 'Falta cerrar el laboratorio con una llave.',
                22 => 'Falta la primera instruccion del microscopio y completar el bloque.',
                23 => 'Falta la primera instruccion de curar y completar el bloque.',
                default => 'El experimento termino antes de completarse.'
            };
        }

        return match ($estado) {
            0  => 'Todo experimento debe iniciar con la palabra laboratorio.',
            1  => 'Despues de laboratorio va el nombre del experimento entre comillas.',
            2  => 'Despues del nombre se abre el laboratorio con una llave.',
            3  => $token->token === CURAR
                ? 'Antes de curar hay que cultivar: abre primero el bloque microscopio.'
                : 'Lo primero dentro del laboratorio es el bloque microscopio.',
            4  => 'Despues de microscopio se abre una llave.',
            5  => 'Dentro de microscopio solo va: agregar, temperatura, tiempo, nutrientes, o la llave de cierre.',
            6  => 'Despues de agregar se indica el organismo: bacteria.',
            7  => 'Falta el nombre de la bacteria entre comillas.',
            8  => 'Falta la cantidad de bacterias (un numero).',
            9  => 'Falta el punto y coma al final de la instruccion.',
            10 => 'Este parametro necesita un valor numerico.',
            11 => 'Despues del microscopio solo puede venir curar u observar.',
            12 => 'Despues de curar se abre una llave.',
            13 => 'Dentro de curar solo va: antibiotico, poder, hora, o la llave de cierre.',
            14 => 'Falta el nombre del antibiotico entre comillas.',
            15 => 'Falta el punto y coma al final de la instruccion.',
            16 => 'Este parametro necesita un valor numerico.',
            17 => 'Despues de curar, el experimento debe terminar con observar.',
            18 => 'Falta el punto y coma despues de observar.',
            19 => 'Despues de observar solo falta cerrar el laboratorio.',
            20 => 'No se permite codigo despues de cerrar el laboratorio.',
            22 => 'El bloque microscopio necesita al menos una instruccion.',
            23 => 'El bloque curar necesita al menos una instruccion.',
            default => 'El token recibido no tiene una transicion valida.'
        };
    }
}

function Diagnostico(
    string $fase,
    string $codigo,
    int $linea,
    int $columna,
    string $sentencia,
    string $explicacion
): array {
    return compact('fase', 'codigo', 'linea', 'columna', 'sentencia', 'explicacion');
}

class FalloSimulacion extends RuntimeException
{
    public array $diagnostico;

    public function __construct(array $diagnostico)
    {
        parent::__construct($diagnostico['explicacion']);
        $this->diagnostico = $diagnostico;
    }
}

class ParserSimulacion
{
    private string $fuente;
    private array $tokens = [];
    private array $seguimiento = [];
    private int $indice = 0;
    private int $profundidad = 0;
    private int $paso = 1;
    private string $titulo = 'Simulacion BioScript';

    private const RESERVADAS = [
        'SIMULACION',
        'bacteria',
        'virus',
        'antibiotico',
        'placa',
        'Variable',
        'sembrar',
        'aplicar',
        'en',
        'cantidad',
        'dosis',
        'esperar',
        'observar',
        'cada',
        'repetir',
        'veces',
        'vez',
        'mostrar',
        'si',
        'protocolo',
        'ejecutar',
        'nutrientes'
    ];

    private const CODIGOS_TOKEN = [
        'SIMULACION'  => 100,
        'bacteria'    => 101,
        'virus'       => 101,
        'antibiotico' => 102,
        'placa'       => 103,
        'Variable'    => 104,
        'sembrar'     => 105,
        'aplicar'     => 106,
        'en'          => 107,
        'cantidad'    => 108,
        'dosis'       => 109,
        'esperar'     => 110,
        'observar'    => 111,
        'cada'        => 112,
        'repetir'     => 113,
        'veces'       => 114,
        'vez'         => 115,
        'mostrar'     => 116,
        'si'          => 117,
        'protocolo'   => 118,
        'ejecutar'    => 119,
        'nutrientes'  => 130,
        'ID'          => 120,
        'NUM'         => 121,
        'CADENA'      => 122,
        '{'           => 123,
        '}'           => 124,
        '('           => 125,
        ')'           => 126,
        ':'           => 127,
        ','           => 128,
        ';'           => 129,
        'OP_REL'      => 131,
        'FIN'         => 666,
        'ERROR'       => 999
    ];

    public function __construct(string $fuente)
    {
        $this->fuente = str_replace(
            ['≤', '≥', '“', '”', '‘', '’'],
            ['<=', '>=', '"', '"', "'", "'"],
            $fuente
        );
    }

    public static function CodigoToken(string $tipo): int
    {
        return self::CODIGOS_TOKEN[$tipo] ?? 199;
    }

    public function getTitulo(): string
    {
        return $this->titulo;
    }

    public function getTokens(): array
    {
        $lista = [];
        foreach ($this->tokens as $t) {
            $lista[] = [
                'token'       => self::CodigoToken($t['tipo']),
                'nombreToken' => $t['tipo'],
                'lexema'      => $t['tipo'] === 'FIN' ? null : $t['texto'],
                'linea'       => $t['linea'],
                'columna'     => $t['columna']
            ];
        }
        return $lista;
    }

    public function getSeguimiento(): array
    {
        return $this->seguimiento;
    }

    public function Analizar(): array
    {
        $this->tokens = [];
        $this->seguimiento = [];
        $this->indice = 0;
        $this->profundidad = 0;
        $this->paso = 1;

        $this->Tokenizar();
        $this->ConsumirConEstado('INICIO', 'TITULO', 'SIMULACION');
        $tituloToken = $this->ConsumirConEstado('TITULO', 'ABRIR_SIM', 'CADENA');
        $this->titulo = $tituloToken['valor'];
        $this->ConsumirConEstado('ABRIR_SIM', 'BLOQUE', '{');
        $nodos = $this->Bloque();
        $this->ConsumirConEstado('CIERRE_SIM', 'ACEPTADO', 'FIN');
        return $nodos;
    }

    private function RegistrarPaso(
        string $estadoActual,
        array $token,
        ?string $estadoSiguiente
    ): void {
        $this->seguimiento[] = [
            'paso'            => $this->paso++,
            'estadoActual'    => $estadoActual,
            'token'           => self::CodigoToken($token['tipo']),
            'nombreToken'     => $token['tipo'],
            'lexema'          => $token['tipo'] === 'FIN' ? null : $token['texto'],
            'linea'           => $token['linea'],
            'columna'         => $token['columna'],
            'estadoSiguiente' => $estadoSiguiente
        ];
    }

    private function Tokenizar(): void
    {
        $posicion = 0;
        $linea = 1;
        $columna = 1;
        $longitud = strlen($this->fuente);

        while ($posicion < $longitud) {
            if (preg_match('/\G(?:[ \t\r\n]+|#[^\r\n]*)/', $this->fuente, $m, 0, $posicion)) {
                $fragmento = $m[0];
                $saltos = substr_count($fragmento, "\n");
                $linea += $saltos;
                $columna = $saltos > 0
                    ? strlen($fragmento) - strrpos($fragmento, "\n")
                    : $columna + strlen($fragmento);
                $posicion += strlen($fragmento);
                continue;
            }

            if (substr($this->fuente, $posicion, 3) === "\xE2\x89\xA4") {
                $this->tokens[] = [
                    'tipo'     => 'OP_REL',
                    'texto'    => '<=',
                    'valor'    => '<=',
                    'linea'    => $linea,
                    'columna'  => $columna,
                    'posicion' => $posicion
                ];
                $posicion += 3;
                $columna += 1;
                continue;
            }

            if (substr($this->fuente, $posicion, 3) === "\xE2\x89\xA5") {
                $this->tokens[] = [
                    'tipo'     => 'OP_REL',
                    'texto'    => '>=',
                    'valor'    => '>=',
                    'linea'    => $linea,
                    'columna'  => $columna,
                    'posicion' => $posicion
                ];
                $posicion += 3;
                $columna += 1;
                continue;
            }

            $dosChars = substr($this->fuente, $posicion, 2);
            if (in_array($dosChars, ['>=', '<=', '==', '!='], true)) {
                $this->tokens[] = [
                    'tipo'     => 'OP_REL',
                    'texto'    => $dosChars,
                    'valor'    => $dosChars,
                    'linea'    => $linea,
                    'columna'  => $columna,
                    'posicion' => $posicion
                ];
                $posicion += 2;
                $columna += 2;
                continue;
            }

            $caracter = $this->fuente[$posicion];
            $tipo = '';

            if ($caracter === '>' || $caracter === '<') {
                $m = [$caracter];
                $tipo = 'OP_REL';
            } elseif ($caracter === '"' || $caracter === "'") {
                $patron = $caracter === '"' ? '/\G"[^"\r\n]*"/' : "/\G'[^'\r\n]*'/";
                if (!preg_match($patron, $this->fuente, $m, 0, $posicion)) {
                    $errToken = [
                        'tipo'     => 'ERROR',
                        'texto'    => $caracter,
                        'valor'    => $caracter,
                        'linea'    => $linea,
                        'columna'  => $columna,
                        'posicion' => $posicion
                    ];
                    $this->tokens[] = $errToken;
                    $this->RegistrarPaso('LEXICO', $errToken, null);
                    throw new FalloSimulacion(Diagnostico(
                        'lexico',
                        'L_CADENA',
                        $linea,
                        $columna,
                        $caracter,
                        'La cadena necesita una comilla de cierre en la misma linea.'
                    ));
                }
                $tipo = 'CADENA';
            } elseif (preg_match('/\G-?[0-9]+(?:\.[0-9]+)?/', $this->fuente, $m, 0, $posicion)) {
                $tipo = 'NUM';
            } elseif (preg_match('/\G[A-Za-z_][A-Za-z_0-9]*(?:\.[A-Za-z_][A-Za-z_0-9]*)*/', $this->fuente, $m, 0, $posicion)) {
                $tipo = in_array($m[0], self::RESERVADAS, true) ? $m[0] : 'ID';
            } elseif (str_contains('{}():,;', $caracter)) {
                $m = [$caracter];
                $tipo = $caracter;
            } else {
                $errToken = [
                    'tipo'     => 'ERROR',
                    'texto'    => $caracter,
                    'valor'    => $caracter,
                    'linea'    => $linea,
                    'columna'  => $columna,
                    'posicion' => $posicion
                ];
                $this->tokens[] = $errToken;
                $this->RegistrarPaso('LEXICO', $errToken, null);
                throw new FalloSimulacion(Diagnostico(
                    'lexico',
                    'L_CARACTER',
                    $linea,
                    $columna,
                    $caracter,
                    'Caracter no reconocido en SIMULACION.'
                ));
            }

            $texto = $m[0];
            $valor = $tipo === 'CADENA' ? substr($texto, 1, -1) : $texto;
            $this->tokens[] = compact('tipo', 'texto', 'valor', 'linea', 'columna', 'posicion');
            $posicion += strlen($texto);
            $columna += strlen($texto);
        }

        $this->tokens[] = [
            'tipo'     => 'FIN',
            'texto'    => '',
            'valor'    => '',
            'linea'    => $linea,
            'columna'  => $columna,
            'posicion' => $posicion
        ];
    }

    private function Actual(): array
    {
        return $this->tokens[$this->indice];
    }

    private function ConsumirConEstado(
        string $estadoActual,
        string $estadoSiguiente,
        string ...$tipos
    ): array {
        $token = $this->Actual();
        if (!in_array($token['tipo'], $tipos, true)) {
            $this->RegistrarPaso($estadoActual, $token, null);
            throw new FalloSimulacion(Diagnostico(
                'sintactico',
                'S_TOKEN',
                $token['linea'],
                $token['columna'],
                $token['texto'],
                'Se esperaba ' . implode(' o ', $tipos) . '. Se encontro ' . $token['tipo'] . '.'
            ));
        }
        $this->RegistrarPaso($estadoActual, $token, $estadoSiguiente);
        $this->indice++;
        return $token;
    }

    private function Bloque(): array
    {
        $this->profundidad++;
        if ($this->profundidad > 128) {
            $t = $this->Actual();
            $this->RegistrarPaso('BLOQUE', $t, null);
            throw new FalloSimulacion(Diagnostico(
                'sintactico',
                'S_PROFUNDIDAD',
                $t['linea'],
                $t['columna'],
                $t['texto'],
                'Se excedieron 128 bloques anidados.'
            ));
        }

        $nodos = [];
        while (!in_array($this->Actual()['tipo'], ['}', 'FIN'], true)) {
            $nodos[] = $this->Sentencia();
        }

        $estadoSalida = $this->profundidad === 1 ? 'CIERRE_SIM' : 'BLOQUE';
        $this->ConsumirConEstado('BLOQUE', $estadoSalida, '}');
        $this->profundidad--;
        return $nodos;
    }

    private function Sentencia(): array
    {
        $inicio = $this->Actual();
        $clase = $inicio['tipo'];
        $nodo = ['clase' => $clase, 'token' => $inicio];

        switch ($clase) {
            case 'bacteria':
            case 'virus':
            case 'antibiotico':
            case 'placa':
                $this->ConsumirConEstado('BLOQUE', 'ENTIDAD_ID', $clase);
                $nodo['nombre']   = $this->ConsumirConEstado('ENTIDAD_ID', 'ENTIDAD_LLAVE', 'ID');
                $this->ConsumirConEstado('ENTIDAD_LLAVE', 'ENTIDAD_ATR', '{');
                $nodo['atributo'] = $this->ConsumirConEstado('ENTIDAD_ATR', 'ENTIDAD_DOSP', 'ID');
                $this->ConsumirConEstado('ENTIDAD_DOSP', 'ENTIDAD_VAL', ':');
                $nodo['valor']    = $this->ConsumirConEstado('ENTIDAD_VAL', 'ENTIDAD_UNI', 'NUM');
                $nodo['unidad']   = $this->ConsumirConEstado('ENTIDAD_UNI', 'ENTIDAD_FIN', 'ID');
                $this->ConsumirConEstado('ENTIDAD_FIN', 'BLOQUE', '}');
                break;

            case 'Variable':
                $this->ConsumirConEstado('BLOQUE', 'VAR_APAR', 'Variable');
                $this->ConsumirConEstado('VAR_APAR', 'VAR_ID', '(');
                $nodo['nombre'] = $this->ConsumirConEstado('VAR_ID', 'VAR_OPT', 'ID');
                $nodo['valor'] = null;
                if ($this->Actual()['tipo'] === ',') {
                    $this->ConsumirConEstado('VAR_OPT', 'VAR_VAL', ',');
                    $nodo['valor'] = $this->ConsumirConEstado('VAR_VAL', 'VAR_CPAR', 'NUM', 'CADENA', 'ID');
                }
                $this->ConsumirConEstado('VAR_CPAR', 'VAR_PCOMA', ')');
                $this->ConsumirConEstado('VAR_PCOMA', 'BLOQUE', ';');
                break;

            case 'sembrar':
            case 'aplicar':
                $this->ConsumirConEstado('BLOQUE', 'ACCION_ORIG', $clase);
                $nodo['origen']    = $this->ConsumirConEstado('ACCION_ORIG', 'ACCION_EN', 'ID');
                $this->ConsumirConEstado('ACCION_EN', 'ACCION_DEST', 'en');
                $nodo['destino']   = $this->ConsumirConEstado('ACCION_DEST', 'ACCION_PAR', 'ID');
                $nodo['parametro'] = $this->ConsumirConEstado('ACCION_PAR', 'ACCION_VAL', 'cantidad', 'dosis');
                $nodo['valor']     = $this->ConsumirConEstado('ACCION_VAL', 'ACCION_FIN', 'ID', 'NUM');
                $this->ConsumirConEstado('ACCION_FIN', 'BLOQUE', ';');
                break;

            case 'esperar':
            case 'observar':
                $this->ConsumirConEstado('BLOQUE', 'TIEMPO_DUR', $clase);
                $nodo['duracion']        = $this->ConsumirConEstado('TIEMPO_DUR', 'TIEMPO_UDUR', 'NUM');
                $nodo['unidadDuracion']  = $this->ConsumirConEstado('TIEMPO_UDUR', 'TIEMPO_CADA', 'ID');
                $this->ConsumirConEstado('TIEMPO_CADA', 'TIEMPO_INT', 'cada');
                $nodo['intervalo']       = $this->ConsumirConEstado('TIEMPO_INT', 'TIEMPO_UINT', 'NUM');
                $nodo['unidadIntervalo'] = $this->ConsumirConEstado('TIEMPO_UINT', 'TIEMPO_FIN', 'ID');
                $this->ConsumirConEstado('TIEMPO_FIN', 'BLOQUE', ';');
                break;

            case 'repetir':
                $this->ConsumirConEstado('BLOQUE', 'REP_NUM', 'repetir');
                $nodo['valor'] = $this->ConsumirConEstado('REP_NUM', 'REP_VECES', 'NUM');
                $this->ConsumirConEstado('REP_VECES', 'REP_LLAVE', 'veces', 'vez');
                $this->ConsumirConEstado('REP_LLAVE', 'BLOQUE', '{');
                $nodo['cuerpo'] = $this->Bloque();
                break;

            case 'nutrientes':
                $this->ConsumirConEstado('BLOQUE', 'NUT_VAL', 'nutrientes');
                $nodo['valor']   = $this->ConsumirConEstado('NUT_VAL', 'NUT_EN', 'ID', 'NUM');
                $this->ConsumirConEstado('NUT_EN', 'NUT_DEST', 'en');
                $nodo['destino'] = $this->ConsumirConEstado('NUT_DEST', 'NUT_FIN', 'ID');
                $this->ConsumirConEstado('NUT_FIN', 'BLOQUE', ';');
                break;

            case 'mostrar':
                $this->ConsumirConEstado('BLOQUE', 'MOS_VAL', 'mostrar');
                $nodo['valor'] = $this->ConsumirConEstado('MOS_VAL', 'MOS_FIN', 'CADENA', 'ID', 'NUM');
                $this->ConsumirConEstado('MOS_FIN', 'BLOQUE', ';');
                break;

            case 'si':
                $this->ConsumirConEstado('BLOQUE', 'SI_PAR_A', 'si');
                $this->ConsumirConEstado('SI_PAR_A', 'SI_IZQ', '(');
                $nodo['izquierda'] = $this->ConsumirConEstado('SI_IZQ', 'SI_OP', 'ID', 'NUM');
                $nodo['operador']  = $this->ConsumirConEstado('SI_OP', 'SI_DER', 'OP_REL');
                $nodo['derecha']   = $this->ConsumirConEstado('SI_DER', 'SI_PAR_C', 'ID', 'NUM');
                $this->ConsumirConEstado('SI_PAR_C', 'SI_LLAVE_A', ')');
                $this->ConsumirConEstado('SI_LLAVE_A', 'BLOQUE', '{');
                $nodo['cuerpo'] = $this->Bloque();
                break;

            default:
                $this->RegistrarPaso('BLOQUE', $inicio, null);
                throw new FalloSimulacion(Diagnostico(
                    'sintactico',
                    'S_INSTRUCCION',
                    $inicio['linea'],
                    $inicio['columna'],
                    $inicio['texto'],
                    'Instruccion no reconocida en SIMULACION. Se admiten entidades, Variable, '
                        . 'sembrar, aplicar, esperar, observar, repetir, nutrientes, mostrar y si.'
                ));
        }

        $ultimo = $this->tokens[$this->indice - 1];
        $fin = $ultimo['posicion'] + strlen($ultimo['texto']);
        $nodo['sentencia'] = substr($this->fuente, $inicio['posicion'], $fin - $inicio['posicion']);
        return $nodo;
    }
}