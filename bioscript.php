<?php

/* ============================================================
 * BIOSCRIPT EDU
 * ANALISIS LEXICO, SINTACTICO, SEMANTICO Y EJECUCION
 *
 * Equipo: Sebastian, Wily, Alexys
 *
 * Lenguaje de Dominio Especifico en espanol para simular
 * experimentos de microbiologia en secundaria.
 *
 * Arquitectura basada en los manuales del docente:
 *
 *   TablaLexica          -> palabras reservadas y simbolos
 *   Token                -> unidad minima que entrega el lexico
 *   Tokenizador          -> getToken() devuelve UN token por llamada
 *   AnalizadorSintactico -> AFD con matriz de transiciones 24 x 17
 *   TablaSimbolos        -> registro de variables, entidades y estado
 *   SemanticaLaboratorio -> validacion semantica del modo laboratorio
 *   ParserSimulacion     -> analizador lexico/sintactico de SIMULACION
 *   SemanticaSimulacion  -> validacion semantica y ambitos de SIMULACION
 *   Ejecutor             -> Fase 1 de ejecucion (produce arreglo/JSON)
 *   AnalizarPrograma()   -> entrada completa de las 4 fases
 *
 * Requiere PHP 8.0 o superior.
 * Consola:
 *   php bioscript.php
 *   php bioscript.php archivo.bse
 * Navegador:
 *   Colocar la carpeta en htdocs y abrir http://localhost/bioscript_ide/
 * ============================================================
 */


/* ============================================================
 * TOKENS DEL LENGUAJE (MODO LABORATORIO)
 * ============================================================
 */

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

const CADENA      = 11;
const NUM         = 12;

const ALLAVE      = 13;
const CLLAVE      = 14;
const PCOMA       = 15;

const FIN         = 666;
const ERROR       = 999;

const COLUMNA_FIN    = 16;
const TOTAL_COLUMNAS = 17;


/* ============================================================
 * CLASE TABLA LEXICA
 * ============================================================
 */

class TablaLexica
{
    private array $porToken = [];
    private array $porLexema = [];

    public function __construct()
    {
        $this->Agregar(LABORATORIO, 'laboratorio', 'bloque');
        $this->Agregar(MICROSCOPIO, 'microscopio', 'bloque');
        $this->Agregar(CURAR,       'curar',       'bloque');

        $this->Agregar(AGREGAR,     'agregar',     'comando');
        $this->Agregar(OBSERVAR,    'observar',    'comando');

        $this->Agregar(BACTERIA,    'bacteria',    'entidad');
        $this->Agregar(ANTIBIOTICO, 'antibiotico', 'entidad');

        $this->Agregar(TEMPERATURA, 'temperatura', 'parametro');
        $this->Agregar(TIEMPO,      'tiempo',      'parametro');
        $this->Agregar(PODER,       'poder',       'parametro');
        $this->Agregar(HORA,        'hora',        'parametro');

        $this->Agregar(ALLAVE,      '{',           'agrupacion');
        $this->Agregar(CLLAVE,      '}',           'agrupacion');
        $this->Agregar(PCOMA,       ';',           'separador');
    }

    private function Agregar(
        int $token,
        string $lexema,
        string $tipo
    ): void {
        $dato = [
            'token'  => $token,
            'lexema' => $lexema,
            'tipo'   => $tipo
        ];

        $this->porToken[$token] = $dato;
        $this->porLexema[$lexema] = $dato;
    }

    public function BuscarPorToken(int $token): ?array
    {
        return $this->porToken[$token] ?? null;
    }

    public function BuscarPorLexema(string $lexema): ?array
    {
        return $this->porLexema[$lexema] ?? null;
    }

    public function ExisteLexema(string $lexema): bool
    {
        return isset($this->porLexema[$lexema]);
    }

    public function BuscarLexemaMasLargo(
        string $codigo,
        int $posicion
    ): ?array {
        $encontrado = null;

        foreach ($this->porLexema as $lexema => $datos) {
            if (ctype_alpha($lexema[0])) {
                continue;
            }

            $longitud = strlen($lexema);
            $fragmento = substr($codigo, $posicion, $longitud);

            if ($fragmento === $lexema) {
                if (
                    $encontrado === null ||
                    $longitud > $encontrado['longitud']
                ) {
                    $encontrado = [
                        'token'    => $datos['token'],
                        'lexema'   => $lexema,
                        'tipo'     => $datos['tipo'],
                        'longitud' => $longitud
                    ];
                }
            }
        }

        return $encontrado;
    }

    public function PalabrasReservadas(): array
    {
        $palabras = [];

        foreach ($this->porLexema as $lexema => $datos) {
            if (ctype_alpha($lexema[0])) {
                $palabras[] = $lexema;
            }
        }

        return $palabras;
    }

    public function getTabla(): array
    {
        return $this->porToken;
    }
}


/* ============================================================
 * CLASE TABLA DE SIMBOLOS (Manual 1 - Analisis Semantico)
 *
 * Almacena identificadores, entidades y parametros del programa
 * junto con su token, tipo, valor actual y estado.
 * ============================================================
 */

class TablaSimbolos
{
    private array $simbolos = [];

    public function Insertar(
        string $lexema,
        mixed $valor = null,
        string $estado = 'no_asignado',
        string $tipo = 'NUM',
        int|string $token = 'ID'
    ): bool {
        if (isset($this->simbolos[$lexema])) {
            return false;
        }

        $this->simbolos[$lexema] = [
            'lexema' => $lexema,
            'token'  => $token,
            'tipo'   => $tipo,
            'valor'  => $valor,
            'estado' => $estado
        ];

        return true;
    }

    public function Buscar(string $lexema): ?array
    {
        return $this->simbolos[$lexema] ?? null;
    }

    public function ActualizarEstado(string $lexema, string $estado): bool
    {
        if (!isset($this->simbolos[$lexema])) {
            return false;
        }

        $this->simbolos[$lexema]['estado'] = $estado;
        return true;
    }

    public function ActualizarValor(string $lexema, mixed $valor): bool
    {
        if (!isset($this->simbolos[$lexema])) {
            return false;
        }

        $this->simbolos[$lexema]['valor'] = $valor;
        return true;
    }

    public function ObtenerTodos(): array
    {
        return $this->simbolos;
    }

    public function ObtenerLista(): array
    {
        return array_values($this->simbolos);
    }
}


/* ============================================================
 * CLASE TOKEN
 * ============================================================
 */

class Token
{
    public int $token;
    public ?string $lexema;
    public int $linea;
    public int $columna;
    public ?string $mensaje;

    public function __construct(
        int $token,
        ?string $lexema,
        int $linea,
        int $columna,
        ?string $mensaje = null
    ) {
        $this->token   = $token;
        $this->lexema  = $lexema;
        $this->linea   = $linea;
        $this->columna = $columna;
        $this->mensaje = $mensaje;
    }

    public function Mostrar(): void
    {
        echo "Token(" . $this->token . ") \t";
        echo "Lexema(" . ($this->lexema ?? 'null') . ") \t";
        echo "Linea(" . $this->linea . ") \t";
        echo "Columna(" . $this->columna . ")";
        echo PHP_EOL;
    }
}


/* ============================================================
 * CLASE TOKENIZADOR (MODO LABORATORIO)
 * ============================================================
 */

class Tokenizador
{
    private string $codigo;
    private int $indice = 0;
    private int $linea = 1;
    private int $columna = 1;
    private TablaLexica $tablaLexica;

    public function __construct(
        string $codigo,
        TablaLexica $tablaLexica
    ) {
        $this->codigo = $codigo;
        $this->tablaLexica = $tablaLexica;
    }

    public function getToken(): Token
    {
        $this->OmitirEspaciosYComentarios();

        if ($this->FinCodigo()) {
            return new Token(FIN, null, $this->linea, $this->columna);
        }

        $lineaInicial = $this->linea;
        $columnaInicial = $this->columna;
        $caracter = $this->codigo[$this->indice];

        if (ctype_alpha($caracter)) {
            $lexema = $this->LeerIdentificador();
            $elemento = $this->tablaLexica->BuscarPorLexema($lexema);

            if ($elemento !== null) {
                return new Token(
                    $elemento['token'],
                    $lexema,
                    $lineaInicial,
                    $columnaInicial
                );
            }

            return new Token(
                ERROR,
                $lexema,
                $lineaInicial,
                $columnaInicial,
                "La palabra '" . $lexema .
                "' no pertenece a BioScript." .
                $this->Sugerencia($lexema)
            );
        }

        if (ctype_digit($caracter)) {
            $lexema = $this->LeerNumero();

            if ($lexema === null) {
                return new Token(
                    ERROR,
                    null,
                    $lineaInicial,
                    $columnaInicial,
                    'Numero mal escrito: usa un solo punto decimal, por ejemplo 37 o 37.5'
                );
            }

            return new Token(NUM, $lexema, $lineaInicial, $columnaInicial);
        }

        if ($caracter === "'" || $caracter === '"') {
            $lexema = $this->LeerCadena($caracter);

            if ($lexema === null) {
                return new Token(
                    ERROR,
                    null,
                    $lineaInicial,
                    $columnaInicial,
                    'Falta cerrar la comilla ' . $caracter . ' del nombre.'
                );
            }

            return new Token(CADENA, $lexema, $lineaInicial, $columnaInicial);
        }

        if ($caracter === '-') {
            $this->Avanzar();

            return new Token(
                ERROR,
                '-',
                $lineaInicial,
                $columnaInicial,
                'El signo menos no pertenece al patron numerico de esta version.'
            );
        }

        $elemento = $this->LeerLexemaFijo();

        if ($elemento !== null) {
            return new Token(
                $elemento['token'],
                $elemento['lexema'],
                $lineaInicial,
                $columnaInicial
            );
        }

        $lexema = $caracter;
        $this->Avanzar();

        return new Token(
            ERROR,
            $lexema,
            $lineaInicial,
            $columnaInicial,
            "El caracter '" . $lexema . "' no se puede usar en BioScript."
        );
    }

    private function Sugerencia(string $lexema): string
    {
        $mejor = null;
        $menor = PHP_INT_MAX;

        foreach ($this->tablaLexica->PalabrasReservadas() as $palabra) {
            $distancia = levenshtein($lexema, $palabra);

            if ($distancia < $menor) {
                $menor = $distancia;
                $mejor = $palabra;
            }
        }

        if ($mejor !== null && $menor <= 3) {
            return " Quisiste decir '" . $mejor . "'?";
        }

        return '';
    }

    private function OmitirEspaciosYComentarios(): void
    {
        while (!$this->FinCodigo()) {
            $caracter = $this->codigo[$this->indice];

            if (ctype_space($caracter)) {
                $this->Avanzar();
                continue;
            }

            if ($caracter === '#') {
                while (
                    !$this->FinCodigo() &&
                    $this->codigo[$this->indice] !== "\n"
                ) {
                    $this->Avanzar();
                }

                continue;
            }

            break;
        }
    }

    private function LeerIdentificador(): string
    {
        $lexema = '';

        while (!$this->FinCodigo()) {
            $caracter = $this->codigo[$this->indice];

            if (
                !ctype_alpha($caracter) &&
                !ctype_digit($caracter) &&
                $caracter !== '_'
            ) {
                break;
            }

            $lexema .= $caracter;
            $this->Avanzar();
        }

        return $lexema;
    }

    private function LeerNumero(): ?string
    {
        $lexema = '';
        $cantidadPuntos = 0;

        while (!$this->FinCodigo()) {
            $caracter = $this->codigo[$this->indice];

            if (ctype_digit($caracter)) {
                $lexema .= $caracter;
                $this->Avanzar();
                continue;
            }

            if ($caracter === '.') {
                $cantidadPuntos++;

                if ($cantidadPuntos > 1) {
                    $this->Avanzar();
                    return null;
                }

                $lexema .= $caracter;
                $this->Avanzar();
                continue;
            }

            break;
        }

        if (str_ends_with($lexema, '.')) {
            return null;
        }

        return $lexema;
    }

    private function LeerCadena(string $comilla): ?string
    {
        $this->Avanzar();
        $lexema = '';

        while (!$this->FinCodigo()) {
            $caracter = $this->codigo[$this->indice];

            if ($caracter === "\n") {
                return null;
            }

            if ($caracter === $comilla) {
                $this->Avanzar();
                return $lexema;
            }

            $lexema .= $caracter;
            $this->Avanzar();
        }

        return null;
    }

    private function LeerLexemaFijo(): ?array
    {
        $elemento = $this->tablaLexica->BuscarLexemaMasLargo(
            $this->codigo,
            $this->indice
        );

        if ($elemento === null) {
            return null;
        }

        for ($i = 0; $i < $elemento['longitud']; $i++) {
            $this->Avanzar();
        }

        return $elemento;
    }

    private function Avanzar(): void
    {
        if ($this->FinCodigo()) {
            return;
        }

        if ($this->codigo[$this->indice] === "\n") {
            $this->linea++;
            $this->columna = 1;
        } else {
            $this->columna++;
        }

        $this->indice++;
    }

    private function FinCodigo(): bool
    {
        return $this->indice >= strlen($this->codigo);
    }
}


/* ============================================================
 * ANALIZADOR SINTACTICO (AFD 24 x 17 PARA MODO LABORATORIO)
 * ============================================================
 */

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
            /*        lab mic cur agr obs bac ant tem tie pod hor CAD NUM   {   }   ; FIN */
            /*         0   1   2   3   4   5   6   7   8   9  10  11  12  13  14  15  16 */
            /*  0 */ [  1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1 ],
            /*  1 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1,  2, -1, -1, -1, -1, -1 ],
            /*  2 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1,  3, -1, -1, -1 ],
            /*  3 */ [ -1,  4, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1 ],
            /*  4 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 22, -1, -1, -1 ],
            /*  5 */ [ -1, -1, -1,  6, -1, -1, -1, 10, 10, -1, -1, -1, -1, -1, 11, -1, -1 ],
            /*  6 */ [ -1, -1, -1, -1, -1,  7, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1 ],
            /*  7 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1,  8, -1, -1, -1, -1, -1 ],
            /*  8 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1,  9, -1, -1, -1, -1 ],
            /*  9 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1,  5, -1 ],
            /* 10 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1,  9, -1, -1, -1, -1 ],
            /* 11 */ [ -1, -1, 12, -1, 18, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1 ],
            /* 12 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 23, -1, -1, -1 ],
            /* 13 */ [ -1, -1, -1, -1, -1, -1, 14, -1, -1, 16, 16, -1, -1, -1, 17, -1, -1 ],
            /* 14 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 15, -1, -1, -1, -1, -1 ],
            /* 15 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 13, -1 ],
            /* 16 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 15, -1, -1, -1, -1 ],
            /* 17 */ [ -1, -1, -1, -1, 18, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1 ],
            /* 18 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 19, -1 ],
            /* 19 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 20, -1, -1 ],
            /* 20 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, 21 ],
            /* 21 */ [ -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1, -1 ],
            /* 22 */ [ -1, -1, -1,  6, -1, -1, -1, 10, 10, -1, -1, -1, -1, -1, -1, -1, -1 ],
            /* 23 */ [ -1, -1, -1, -1, -1, -1, 14, -1, -1, 16, 16, -1, -1, -1, -1, -1, -1 ],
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
            BACTERIA    => 'BACTERIA',
            ANTIBIOTICO => 'ANTIBIOTICO',
            TEMPERATURA => 'TEMPERATURA',
            TIEMPO      => 'TIEMPO',
            PODER       => 'PODER',
            HORA        => 'HORA',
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
            5  => 'Dentro de microscopio solo va: agregar, temperatura, tiempo, o la llave de cierre.',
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


/* ============================================================
 * DIAGNOSTICOS Y PARSER MODO SIMULACION
 * ============================================================
 */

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
        'SIMULACION', 'bacteria', 'antibiotico', 'placa', 'Variable',
        'sembrar', 'aplicar', 'en', 'cantidad', 'dosis', 'esperar',
        'observar', 'cada', 'repetir', 'veces', 'vez', 'mostrar',
        'si', 'protocolo', 'ejecutar'
    ];

    private const CODIGOS_TOKEN = [
        'SIMULACION'  => 100,
        'bacteria'    => 101,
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
        'FIN'         => 666,
        'ERROR'       => 999
    ];

    public function __construct(string $fuente)
    {
        $this->fuente = $fuente;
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

            $caracter = $this->fuente[$posicion];
            $tipo = '';

            if ($caracter === '"' || $caracter === "'") {
                $patron = $caracter === '"' ? '/\G"[^"\r\n]*"/' : "/\G'[^'\r\n]*'/";
                if (!preg_match($patron, $this->fuente, $m, 0, $posicion)) {
                    $errToken = [
                        'tipo' => 'ERROR', 'texto' => $caracter, 'valor' => $caracter,
                        'linea' => $linea, 'columna' => $columna, 'posicion' => $posicion
                    ];
                    $this->tokens[] = $errToken;
                    $this->RegistrarPaso('LEXICO', $errToken, null);
                    throw new FalloSimulacion(Diagnostico(
                        'lexico', 'L_CADENA', $linea, $columna, $caracter,
                        'La cadena necesita una comilla de cierre en la misma linea.'
                    ));
                }
                $tipo = 'CADENA';
            } elseif (preg_match('/\G-?[0-9]+(?:\.[0-9]+)?/', $this->fuente, $m, 0, $posicion)) {
                $tipo = 'NUM';
            } elseif (preg_match('/\G[A-Za-z_][A-Za-z_0-9]*/', $this->fuente, $m, 0, $posicion)) {
                $tipo = in_array($m[0], self::RESERVADAS, true) ? $m[0] : 'ID';
            } elseif (str_contains('{}():,;', $caracter)) {
                $m = [$caracter];
                $tipo = $caracter;
            } else {
                $errToken = [
                    'tipo' => 'ERROR', 'texto' => $caracter, 'valor' => $caracter,
                    'linea' => $linea, 'columna' => $columna, 'posicion' => $posicion
                ];
                $this->tokens[] = $errToken;
                $this->RegistrarPaso('LEXICO', $errToken, null);
                throw new FalloSimulacion(Diagnostico(
                    'lexico', 'L_CARACTER', $linea, $columna, $caracter,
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
            'tipo' => 'FIN', 'texto' => '', 'valor' => '',
            'linea' => $linea, 'columna' => $columna, 'posicion' => $posicion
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
                'sintactico', 'S_TOKEN',
                $token['linea'], $token['columna'], $token['texto'],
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
                'sintactico', 'S_PROFUNDIDAD',
                $t['linea'], $t['columna'], $t['texto'],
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

            default:
                $this->RegistrarPaso('BLOQUE', $inicio, null);
                throw new FalloSimulacion(Diagnostico(
                    'sintactico', 'S_INSTRUCCION',
                    $inicio['linea'], $inicio['columna'], $inicio['texto'],
                    'Instruccion fuera de las ramas implementadas. Se admiten entidades, Variable, '
                    . 'sembrar, aplicar, esperar, observar y repetir.'
                ));
        }

        $ultimo = $this->tokens[$this->indice - 1];
        $fin = $ultimo['posicion'] + strlen($ultimo['texto']);
        $nodo['sentencia'] = substr($this->fuente, $inicio['posicion'], $fin - $inicio['posicion']);
        return $nodo;
    }
}


/* ============================================================
 * ANALISIS SEMANTICO (MODO SIMULACION)
 * ============================================================
 */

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
            'semantico', $codigo, $token['linea'],
            $token['columna'], $nodo['sentencia'], $mensaje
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
        $simbolo = $this->Buscar($token['valor']);
        if ($simbolo === null) {
            $this->Error($nodo, $token, 'E_NO_DECLARADO', "El identificador '{$token['valor']}' no fue declarado.");
        } elseif (!$simbolo['inicializado']) {
            $this->Error($nodo, $token, 'E_SIN_VALOR', "La variable '{$token['valor']}' no tiene un valor inicial.");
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
            $dato = ['tipo' => $nodo['clase'], 'valor' => null, 'inicializado' => true];
            $valorDescriptivo = $nodo['atributo']['valor'] . ': '
                . $nodo['valor']['valor'] . ' ' . $nodo['unidad']['valor'];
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
                case 'antibiotico':
                case 'placa':
                case 'Variable':
                    $this->Declarar($nodo);
                    break;

                case 'sembrar':
                case 'aplicar':
                    $tipo = $clase === 'sembrar' ? 'bacteria' : 'antibiotico';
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
                                $nodo, $nodo[$unidad], 'E_UNIDAD',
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
            }
        }
    }
}


/* ============================================================
 * ANALISIS SEMANTICO (MODO LABORATORIO)
 * ============================================================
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
            'semantico', $codigo, $paso['linea'],
            $paso['columna'], $sentencia, $mensaje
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

        if (!in_array($paso['token'], [TEMPERATURA, TIEMPO, ANTIBIOTICO, PODER, HORA], true)) {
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

        $rangos = [TEMPERATURA => [0, 60], TIEMPO => [1, 72], PODER => [0, 100]];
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


/* ============================================================
 * CLASE EJECUTOR (Manual 2 - Fase 1 de Ejecucion)
 *
 * Recorre el programa ya validado (tanto en modo SIMULACION
 * como en modo laboratorio) y produce un arreglo estructurado
 * listo para ser consumido en texto y visualizado en Canvas.
 * ============================================================
 */

class Ejecutor
{
    private const PALETA = [
        '#10b981', // verde esmeralda
        '#f59e0b', // ambar
        '#8b5cf6', // violeta
        '#ec4899', // rosa
        '#06b6d4', // cian
        '#ef4444'  // rojo coral
    ];

    private TablaSimbolos $tablaSimbolos;
    private ?array $resultado = null;
    private ?array $error = null;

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

    /* --------------------------------------------------------
     * EJECUCION MODO LABORATORIO
     * Reutiliza Tokenizador fresco, siguiendo el Manual 2.
     * --------------------------------------------------------
     */
    public function EjecutarLaboratorio(string $codigo, TablaLexica $tablaLexica): bool
    {
        $this->resultado = null;
        $this->error = null;
        $this->tablaSimbolos = new TablaSimbolos();

        $tokenizador = new Tokenizador($codigo, $tablaLexica);
        $titulo = 'Experimento BioScript';
        $bacteriasIniciales = [];
        $temperatura = 37;
        $tiempo = 24;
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
                    'ejecucion', 'EJ_LEXICO', $token->linea, $token->columna,
                    (string) ($token->lexema ?? ''), 'Error lexico durante la ejecucion.'
                );
                return false;
            }

            if ($token->token === LABORATORIO) {
                $tNombre = $tokenizador->getToken();
                $titulo = (string) ($tNombre->lexema ?? $titulo);
                $this->tablaSimbolos->Insertar('experimento', $titulo, 'asignado', 'CADENA', LABORATORIO);
            } elseif ($token->token === AGREGAR) {
                $tokenizador->getToken(); // bacteria
                $tBac = $tokenizador->getToken(); // CADENA
                $tCant = $tokenizador->getToken(); // NUM
                $tokenizador->getToken(); // ;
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
                $tokenizador->getToken(); // ;
                $temperatura = (float) $tVal->lexema;
                $this->tablaSimbolos->Insertar('temperatura', $temperatura, 'asignado', 'NUM', TEMPERATURA);
            } elseif ($token->token === TIEMPO) {
                $tVal = $tokenizador->getToken();
                $tokenizador->getToken(); // ;
                $tiempo = (int) round((float) $tVal->lexema);
                $this->tablaSimbolos->Insertar('tiempo', $tiempo, 'asignado', 'NUM', TIEMPO);
            } elseif ($token->token === ANTIBIOTICO) {
                $tVal = $tokenizador->getToken();
                $tokenizador->getToken(); // ;
                $antibiotico = (string) $tVal->lexema;
                $this->tablaSimbolos->Insertar('antibiotico', $antibiotico, 'asignado', 'CADENA', ANTIBIOTICO);
            } elseif ($token->token === PODER) {
                $tVal = $tokenizador->getToken();
                $tokenizador->getToken(); // ;
                $poder = (float) $tVal->lexema;
                $this->tablaSimbolos->Insertar('poder', $poder, 'asignado', 'NUM', PODER);
            } elseif ($token->token === HORA) {
                $tVal = $tokenizador->getToken();
                $tokenizador->getToken(); // ;
                $horaCurar = (int) round((float) $tVal->lexema);
                $this->tablaSimbolos->Insertar('hora', $horaCurar, 'asignado', 'NUM', HORA);
            }
        }

        // Modelo biologico didactico (logistico + factor termico + accion antibiotica)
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

        $capacidad = max(4000, $totalInicial * 18);
        $factorTermico = max(0.06, exp(-pow(($temperatura - 37.0) / 14.0, 2)));
        $tasaCrecimiento = 0.36 * $factorTermico;

        $eventos = [];
        $lineaTiempo = [];
        $bitacora = [];

        $eventos[] = [
            'hora'    => 0,
            'tipo'    => 'inicio',
            'titulo'  => 'Inicio del laboratorio',
            'detalle' => sprintf("Experimento '%s' a %.1f C por %d h.", $titulo, $temperatura, $tiempo)
        ];
        $bitacora[] = sprintf(
            "[00.0 h] INICIO: Experimento '%s' configurado a %.1f C durante %d horas (capacidad aprox. %d celulas).",
            $titulo, $temperatura, $tiempo, $capacidad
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
                    (float) $h, $antibiotico, (int) $poder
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
                $crecimiento = $tasaCrecimiento * $valor * max(0.0, 1.0 - ($totalPrevio / $capacidad));
                $muerte = $tasaMuerte * $valor;
                $nuevo = $valor + $crecimiento - $muerte;
                if ($nuevo < 1.0 && $tasaMuerte > $tasaCrecimiento) {
                    $nuevo = 0.0;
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
            (float) $tiempo, $estadoCultivo, $totalInicial, $picoPoblacion, $horaPico, $totalFinal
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
                'capacidadMaxima'    => $capacidad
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

    /* --------------------------------------------------------
     * EJECUCION MODO SIMULACION
     * Recorre los nodos validados secuencialmente, resolviendo
     * variables en tiempo de ejecucion y ejecutando repetir.
     * --------------------------------------------------------
     */
    public function EjecutarSimulacion(array $nodos, string $titulo): bool
    {
        $this->resultado = null;
        $this->error = null;
        $this->tablaSimbolos = new TablaSimbolos();

        $estado = [
            'ambitos'           => [[]],
            'bacteriasDef'      => [],
            'antibioticosDef'   => [],
            'placas'            => [],
            'poblacionInicial'  => [],
            'colores'           => [],
            'colorIdx'          => 0,
            'relojHoras'        => 0.0,
            'eventos'           => [],
            'lineaTiempo'       => [],
            'bitacora'          => [],
            'paso'              => 0,
            'picoPoblacion'     => 0,
            'horaPico'          => 0.0,
            'antibioticoActivo' => null,
            'efectividadActual' => 0.0,
            'antibioticosUsados'=> []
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
            $estado['relojHoras'], $estadoCultivo, $totalInicial,
            $estado['picoPoblacion'], $estado['horaPico'], $totalFinal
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
                'capacidadMaxima'    => $capacidadTotal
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
                        $estado['relojHoras'], $id, $nodo['atributo']['valor'], $nodo['valor']['valor'], $uni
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
                        $estado['relojHoras'], $id, $nodo['atributo']['valor'], $nodo['valor']['valor'], $uni
                    );
                    break;

                case 'placa':
                    $id = $nodo['nombre']['valor'];
                    $cap = max(100, (int) round((float) $nodo['valor']['valor']));
                    $uni = $nodo['unidad']['valor'];
                    $estado['placas'][$id] = [
                        'capacidad'   => $cap,
                        'unidad'      => $uni,
                        'bacterias'   => [],
                        'antibiotico' => null,
                        'potencia'    => 0.0
                    ];
                    $this->tablaSimbolos->Insertar($id, "$cap $uni", 'declarado', 'placa', 103);
                    $estado['bitacora'][] = sprintf(
                        "[%04.1f h] ENTIDAD: Placa '%s' preparada (capacidad: %d %s).",
                        $estado['relojHoras'], $id, $cap, $uni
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
                        $estado['relojHoras'], $cant, $bac, $placa
                    );
                    $this->RegistrarFrameSimulacion($estado, "Siembra de $cant celulas de $bac en $placa.");
                    break;

                case 'aplicar':
                    $ab = $nodo['origen']['valor'];
                    $placa = $nodo['destino']['valor'];
                    $dosis = (float) $this->ResolverValorSim($nodo['valor'], $estado)['valor'];

                    // Convierte dosis a potencia porcentual didactica (0 - 95%)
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
                        $estado['relojHoras'], $ab, $dosis, $placa, $potenciaNueva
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
                            $nodo['intervalo']['valor'], $nodo['unidadIntervalo']['valor'], $pasos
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
                                $estado['relojHoras'], $etiquetaCmd, $this->FormatearPoblaciones($mapaTotales), $suma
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
                            $estado['relojHoras'], $veces
                        );
                    }
                    for ($c = 1; $c <= $limite; $c++) {
                        $estado['bitacora'][] = sprintf(
                            "[%04.1f h] CICLO %d/%d: Ejecutando bloque repetir.",
                            $estado['relojHoras'], $c, $limite
                        );
                        $estado['ambitos'][] = [];
                        $this->EjecutarBloqueSimulacion($nodo['cuerpo'], $estado);
                        array_pop($estado['ambitos']);
                    }
                    break;
            }
        }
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
            $capacidad = max(100, $placa['capacidad']);
            $totalPlaca = array_sum($placa['bacterias']);
            $tasaCrecimiento = 0.34;
            $tasaMuerte = 0.0;

            if ($placa['antibiotico'] !== null && $placa['potencia'] > 0.0) {
                $tasaMuerte = ($placa['potencia'] / 100.0) * 0.56;
                $placa['potencia'] = max(0.0, $placa['potencia'] * exp(-0.025 * $dtHoras));
                if ($placa['potencia'] > $maxEficacia) {
                    $maxEficacia = $placa['potencia'];
                    $abActivo = $placa['antibiotico'];
                }
            }

            foreach ($placa['bacterias'] as $bac => $pob) {
                if ($pob <= 0.0) {
                    continue;
                }
                $crec = $tasaCrecimiento * $pob * max(0.0, 1.0 - ($totalPlaca / $capacidad)) * $dtHoras;
                $muerte = $tasaMuerte * $pob * $dtHoras;
                $nuevo = $pob + $crec - $muerte;
                if ($nuevo < 1.0 && $tasaMuerte > $tasaCrecimiento) {
                    $nuevo = 0.0;
                }
                $placa['bacterias'][$bac] = max(0.0, min($capacidad, $nuevo));
            }
        }
        unset($placa);

        $estado['antibioticoActivo'] = $abActivo;
        $estado['efectividadActual'] = $maxEficacia;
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


/* ============================================================
 * FUNCION INTEGRADA: ANALIZAR Y EJECUTAR PROGRAMA (4 FASES)
 * ============================================================
 */

function TokenizarLaboratorio(string $fuente, TablaLexica $tablaLexica): array
{
    $tok = new Tokenizador($fuente, $tablaLexica);
    $lista = [];
    while (true) {
        $t = $tok->getToken();
        $lista[] = [
            'token'       => $t->token,
            'nombreToken' => AnalizadorSintactico::NombreToken($t->token),
            'lexema'      => $t->lexema,
            'linea'       => $t->linea,
            'columna'     => $t->columna
        ];
        if ($t->token === FIN || $t->token === ERROR) {
            break;
        }
    }
    return $lista;
}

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
 * FUNCIONES DE DEMOSTRACION Y SALIDA POR CONSOLA (CLI)
 * ============================================================
 */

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
                    'tie','pod','hor','CAD','NUM','{','}',';','FIN'];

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
