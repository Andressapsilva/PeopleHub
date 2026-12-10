<?php

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Contato;
use App\Domain\TipoContato;
use PDO;
use Throwable;

final class PdoContatoRepository implements ContatoRepository
{
    private const COLUMNS = 'id, pessoa_id, tipo, valor, descricao, principal';

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function todos(): array
    {
        $statement = $this->pdo->query(
            'SELECT ' . self::COLUMNS . ' FROM contatos ORDER BY pessoa_id, tipo, principal DESC, id',
        );

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function porPessoa(int $pessoaId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM contatos WHERE pessoa_id = :pessoa_id ORDER BY tipo, principal DESC, id',
        );
        $statement->execute(['pessoa_id' => $pessoaId]);

        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function buscar(int $id): ?Contato
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM contatos WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarDuplicado(int $pessoaId, TipoContato $tipo, string $valor): ?Contato
    {
        $statement = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM contatos WHERE pessoa_id = :pessoa_id AND tipo = :tipo AND valor = :valor',
        );
        $statement->execute(['pessoa_id' => $pessoaId, 'tipo' => $tipo->value, 'valor' => $valor]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function criar(Contato $contato): Contato
    {
        return $this->emTransacao(function () use ($contato): Contato {
            $this->desmarcarPrincipais($contato, 0);

            $statement = $this->pdo->prepare(
                'INSERT INTO contatos (pessoa_id, tipo, valor, descricao, principal)
                 VALUES (:pessoa_id, :tipo, :valor, :descricao, :principal)',
            );
            $statement->execute($this->toParameters($contato));

            return $contato->comId((int) $this->pdo->lastInsertId());
        });
    }

    public function atualizar(Contato $contato): bool
    {
        return $this->emTransacao(function () use ($contato): bool {
            $this->desmarcarPrincipais($contato, (int) $contato->id());

            $statement = $this->pdo->prepare(
                'UPDATE contatos
                    SET pessoa_id = :pessoa_id,
                        tipo = :tipo,
                        valor = :valor,
                        descricao = :descricao,
                        principal = :principal,
                        atualizado_em = strftime(\'%Y-%m-%dT%H:%M:%SZ\', \'now\')
                  WHERE id = :id',
            );
            $statement->execute($this->toParameters($contato) + ['id' => $contato->id()]);

            return $statement->rowCount() > 0;
        });
    }

    public function remover(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM contatos WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }

    /**
     * Garante um único principal por pessoa e tipo: o novo principal desmarca
     * os demais antes da gravação (o índice parcial do esquema é a rede de segurança).
     */
    private function desmarcarPrincipais(Contato $contato, int $ignorarId): void
    {
        if (!$contato->principal()) {
            return;
        }

        $statement = $this->pdo->prepare(
            'UPDATE contatos SET principal = 0
              WHERE pessoa_id = :pessoa_id AND tipo = :tipo AND principal = 1 AND id <> :id',
        );
        $statement->execute([
            'pessoa_id' => $contato->pessoaId(),
            'tipo' => $contato->tipo()->value,
            'id' => $ignorarId,
        ]);
    }

    /**
     * @template T
     * @param callable(): T $operacao
     * @return T
     */
    private function emTransacao(callable $operacao): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $resultado = $operacao();
            $this->pdo->commit();

            return $resultado;
        } catch (Throwable $erro) {
            $this->pdo->rollBack();

            throw $erro;
        }
    }

    /**
     * @return array<string, int|string>
     */
    private function toParameters(Contato $contato): array
    {
        return [
            'pessoa_id' => $contato->pessoaId(),
            'tipo' => $contato->tipo()->value,
            'valor' => $contato->valor(),
            'descricao' => $contato->descricao(),
            'principal' => $contato->principal() ? 1 : 0,
        ];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Contato
    {
        return new Contato(
            (int) $row['id'],
            (int) $row['pessoa_id'],
            TipoContato::from((string) $row['tipo']),
            (string) $row['valor'],
            (string) $row['descricao'],
            (int) $row['principal'] === 1,
        );
    }
}
