<?php
declare(strict_types=1);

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
        $this->codigo = str_replace(
            ['≤', '≥', '“', '”', '‘', '’'],
            ['<=', '>=', '"', '"', "'", "'"],
            $codigo
        );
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

        if ($caracter === '.') {
            $this->Avanzar();
            return new Token(
                defined('PUNTO') ? PUNTO : '.',
                '.',
                $lineaInicial,
                $columnaInicial
            );
        }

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
- ANALIZADOR SINTACTICO (AFD 24 x 17 PARA MODO LABORATORIO)
- ============================================================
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