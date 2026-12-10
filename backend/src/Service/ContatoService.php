<?php

declare(strict_types=1);

namespace App\Service;

use App\Domain\Contato;
use App\Domain\ContatoValidatorInterface;
use App\Domain\TipoContato;
use App\Exception\NotFoundException;
use App\Exception\ValidationException;
use App\Repository\ContatoRepository;
use App\Repository\PessoaRepository;

/**
 * Regras de negócio dos contatos.
 * Não conhece HTTP (não lê $_POST, não monta JSON).
 */
final class ContatoService
{
    public const MENSAGEM_PESSOA_INEXISTENTE = 'A pessoa informada não existe.';
    public const MENSAGEM_CONTATO_DUPLICADO = 'Esta pessoa já possui este contato.';

    public function __construct(
        private readonly ContatoRepository $contatos,
        private readonly PessoaRepository $pessoas,
        private readonly ContatoValidatorInterface $validator,
    ) {
    }

    /**
     * @return Contato[]
     */
    public function listar(): array
    {
        return $this->contatos->todos();
    }

    /**
     * @return Contato[]
     */
    public function listarPorPessoa(int $pessoaId): array
    {
        if ($this->pessoas->buscar($pessoaId) === null) {
            throw new NotFoundException('Pessoa não encontrada.');
        }

        return $this->contatos->porPessoa($pessoaId);
    }

    public function buscar(int $id): Contato
    {
        $contato = $this->contatos->buscar($id);

        if ($contato === null) {
            throw new NotFoundException('Contato não encontrado.');
        }

        return $contato;
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function criar(array $dados): Contato
    {
        return $this->contatos->criar($this->montar(null, $this->validar($dados, null)));
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function atualizar(int $id, array $dados): Contato
    {
        // 404 antes de validar: recurso inexistente é o erro mais específico.
        $this->buscar($id);

        $contato = $this->montar($id, $this->validar($dados, $id));

        // O retorno bool cobre a corrida entre a leitura acima e a escrita.
        if (!$this->contatos->atualizar($contato)) {
            throw new NotFoundException('Contato não encontrado.');
        }

        return $contato;
    }

    public function remover(int $id): void
    {
        if (!$this->contatos->remover($id)) {
            throw new NotFoundException('Contato não encontrado.');
        }
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     */
    private function validar(array $dados, ?int $idIgnorado): array
    {
        $resultado = $this->validator->validar($dados);
        $erros = $resultado->erros();
        $validados = $resultado->dados();

        if (!isset($erros['pessoa_id']) && $this->pessoas->buscar($validados['pessoa_id']) === null) {
            $resultado = $resultado->comErro('pessoa_id', self::MENSAGEM_PESSOA_INEXISTENTE);
        }

        // A duplicidade só faz sentido quando pessoa, tipo e valor estão válidos.
        if (
            array_intersect_key($erros, array_flip(['pessoa_id', 'tipo', 'valor'])) === []
            && $this->contatoPertenceAOutro($validados, $idIgnorado)
        ) {
            $resultado = $resultado->comErro('valor', self::MENSAGEM_CONTATO_DUPLICADO);
        }

        if (!$resultado->valido()) {
            throw new ValidationException($resultado->erros());
        }

        return $resultado->dados();
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function contatoPertenceAOutro(array $dados, ?int $idIgnorado): bool
    {
        $encontrado = $this->contatos->buscarDuplicado(
            $dados['pessoa_id'],
            TipoContato::from($dados['tipo']),
            $dados['valor'],
        );

        return $encontrado !== null && $encontrado->id() !== $idIgnorado;
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function montar(?int $id, array $dados): Contato
    {
        return new Contato(
            $id,
            $dados['pessoa_id'],
            TipoContato::from($dados['tipo']),
            $dados['valor'],
            $dados['descricao'],
            $dados['principal'],
        );
    }
}
