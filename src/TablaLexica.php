<?php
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
        $this->Agregar(NUTRIENTES, 'nutrientes',   'reservada');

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