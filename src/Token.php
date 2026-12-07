<?php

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