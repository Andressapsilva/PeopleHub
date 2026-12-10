<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/autoload.php';

use App\Domain\Contato;
use App\Domain\TipoContato;
use App\Repository\ContatoRepository;

/**
 * A segunda implementação de ContatoRepository: a mesma coleção, sem SQL.
 *
 * Copia do SQLite as promessas da interface: um único principal por pessoa e
 * tipo (o novo desmarca o anterior), trinca pessoa + tipo + valor única e a
 * mesma ordem de listagem. A chave estrangeira e o CASCADE dependem do banco
 * e são testados só contra o SQLite (grupo "integridade").
 */
final class ContatoRepositoryEmMemoria implements ContatoRepository
{
    /** @var array<int, Contato> */
    private array $contatos = [];

    private int $proximoId = 1;

    public function todos(): array
    {
        return $this->ordenar(array_values($this->contatos), true);
    }

    public function porPessoa(int $pessoaId): array
    {
        return $this->ordenar(
            array_values(array_filter(
                $this->contatos,
                static fn (Contato $contato): bool => $contato->pessoaId() === $pessoaId,
            )),
            false,
        );
    }

    public function buscar(int $id): ?Contato
    {
        return $this->contatos[$id] ?? null;
    }

    public function buscarDuplicado(int $pessoaId, TipoContato $tipo, string $valor): ?Contato
    {
        foreach ($this->contatos as $contato) {
            if ($contato->pessoaId() === $pessoaId && $contato->tipo() === $tipo && $contato->valor() === $valor) {
                return $contato;
            }
        }

        return null;
    }

    public function criar(Contato $contato): Contato
    {
        $this->recusarDuplicado($contato, 0);
        $this->desmarcarPrincipais($contato, 0);

        $gravado = $contato->comId($this->proximoId++);
        $this->contatos[(int) $gravado->id()] = $gravado;

        return $gravado;
    }

    public function atualizar(Contato $contato): bool
    {
        $id = (int) $contato->id();

        if (!isset($this->contatos[$id])) {
            return false;
        }

        $this->recusarDuplicado($contato, $id);
        $this->desmarcarPrincipais($contato, $id);
        $this->contatos[$id] = $contato;

        return true;
    }

    public function remover(int $id): bool
    {
        if (!isset($this->contatos[$id])) {
            return false;
        }

        unset($this->contatos[$id]);

        return true;
    }

    private function recusarDuplicado(Contato $contato, int $ignorarId): void
    {
        $existente = $this->buscarDuplicado($contato->pessoaId(), $contato->tipo(), $contato->valor());

        if ($existente !== null && (int) $existente->id() !== $ignorarId) {
            throw new PDOException('UNIQUE constraint failed: contatos.pessoa_id, contatos.tipo, contatos.valor', 23000);
        }
    }

    private function desmarcarPrincipais(Contato $contato, int $ignorarId): void
    {
        if (!$contato->principal()) {
            return;
        }

        foreach ($this->contatos as $id => $existente) {
            if (
                $id !== $ignorarId
                && $existente->principal()
                && $existente->pessoaId() === $contato->pessoaId()
                && $existente->tipo() === $contato->tipo()
            ) {
                $this->contatos[$id] = new Contato(
                    $id,
                    $existente->pessoaId(),
                    $existente->tipo(),
                    $existente->valor(),
                    $existente->descricao(),
                    false,
                );
            }
        }
    }

    /**
     * @param Contato[] $contatos
     * @return Contato[]
     */
    private function ordenar(array $contatos, bool $porPessoa): array
    {
        usort($contatos, static function (Contato $a, Contato $b) use ($porPessoa): int {
            return [$porPessoa ? $a->pessoaId() : 0, $a->tipo()->value, $b->principal(), (int) $a->id()]
                <=> [$porPessoa ? $b->pessoaId() : 0, $b->tipo()->value, $a->principal(), (int) $b->id()];
        });

        return $contatos;
    }
}
