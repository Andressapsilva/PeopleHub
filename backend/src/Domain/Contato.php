<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Entidade de domínio: um meio de contato de uma pessoa.
 * Não conhece HTTP nem banco de dados.
 */
final class Contato
{
    public function __construct(
        private readonly ?int $id,
        private readonly int $pessoaId,
        private readonly TipoContato $tipo,
        private readonly string $valor,
        private readonly string $descricao,
        private readonly bool $principal,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function pessoaId(): int
    {
        return $this->pessoaId;
    }

    public function tipo(): TipoContato
    {
        return $this->tipo;
    }

    public function valor(): string
    {
        return $this->valor;
    }

    public function descricao(): string
    {
        return $this->descricao;
    }

    public function principal(): bool
    {
        return $this->principal;
    }

    /**
     * Devolve uma cópia com o identificador atribuído pela persistência.
     * Mantém a entidade imutável, sem expor setter.
     */
    public function comId(int $id): self
    {
        return new self($id, $this->pessoaId, $this->tipo, $this->valor, $this->descricao, $this->principal);
    }
}
