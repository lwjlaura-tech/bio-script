<?php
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
