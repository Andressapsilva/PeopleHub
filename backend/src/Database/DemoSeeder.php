<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

/**
 * Carga inicial de dados FICTÍCIOS para demonstração.
 *
 * Roda uma única vez por banco: o marcador é o `PRAGMA user_version` do próprio
 * SQLite (0 = nunca avaliado). Na primeira avaliação:
 *   - banco sem pessoas e sem contatos: insere os dados abaixo;
 *   - banco com qualquer registro: não toca em nada.
 * Nos dois casos o marcador sobe para 1, então apagar tudo depois pela interface
 * não faz os dados de demonstração voltarem no próximo reinício.
 *
 * Tudo acontece em uma transação: ou entra completo, ou não entra nada.
 * CPFs são válidos apenas matematicamente; e-mails usam domínios reservados
 * para exemplos (example.com/.org/.net); telefones e RGs são inventados.
 */
final class DemoSeeder
{
    public const VERSAO = 1;

    /** @var list<array{nome: string, cpf: string, rg: string, nome_genitora: string, contatos: list<array{tipo: string, valor: string, descricao: string, principal: bool}>}> */
    public const PESSOAS = [
        [
            'nome' => 'Helena Marques Duarte',
            'cpf' => '39053344705',
            'rg' => '1.000.001-SSP/GO',
            'nome_genitora' => 'Lúcia Marques Duarte',
            'contatos' => [
                ['tipo' => 'telefone', 'valor' => '62990000101', 'descricao' => 'Pessoal', 'principal' => true],
                ['tipo' => 'email', 'valor' => 'helena.duarte@example.com', 'descricao' => 'Pessoal', 'principal' => true],
            ],
        ],
        [
            'nome' => 'Rafael Lima Antunes',
            'cpf' => '93541134780',
            'rg' => '1.000.002-SSP/GO',
            'nome_genitora' => 'Marta Lima Antunes',
            'contatos' => [
                ['tipo' => 'telefone', 'valor' => '6230000102', 'descricao' => 'Comercial', 'principal' => true],
                ['tipo' => 'telefone', 'valor' => '62990000103', 'descricao' => 'Pessoal', 'principal' => false],
                ['tipo' => 'email', 'valor' => 'rafael.antunes@example.org', 'descricao' => 'Profissional', 'principal' => true],
            ],
        ],
        [
            'nome' => 'Beatriz Carvalho Nogueira',
            'cpf' => '16899535009',
            'rg' => '1.000.003-SSP/GO',
            'nome_genitora' => 'Sônia Carvalho Nogueira',
            'contatos' => [
                ['tipo' => 'email', 'valor' => 'beatriz.nogueira@example.net', 'descricao' => 'Pessoal', 'principal' => true],
            ],
        ],
        [
            'nome' => 'Tiago Moreira Bastos',
            'cpf' => '74825913032',
            'rg' => '1.000.004-SSP/GO',
            'nome_genitora' => 'Clara Moreira Bastos',
            'contatos' => [
                ['tipo' => 'telefone', 'valor' => '11990000104', 'descricao' => 'Pessoal', 'principal' => true],
                ['tipo' => 'email', 'valor' => 'tiago.bastos@example.com', 'descricao' => 'Profissional', 'principal' => true],
                ['tipo' => 'email', 'valor' => 'tiago.moreira@example.org', 'descricao' => 'Pessoal', 'principal' => false],
            ],
        ],
    ];

    /**
     * @return array{pessoas: int, contatos: int} registros inseridos (0 e 0 quando nada foi carregado)
     */
    public static function carregar(PDO $pdo): array
    {
        $inseridos = ['pessoas' => 0, 'contatos' => 0];

        // IMMEDIATE trava a escrita: dois processos iniciando juntos não semeiam duas vezes.
        $pdo->exec('BEGIN IMMEDIATE');

        try {
            if ((int) $pdo->query('PRAGMA user_version')->fetchColumn() === 0) {
                $existentes = (int) $pdo->query(
                    'SELECT (SELECT COUNT(*) FROM pessoas) + (SELECT COUNT(*) FROM contatos)',
                )->fetchColumn();

                if ($existentes === 0) {
                    $inseridos = self::inserir($pdo);
                }

                $pdo->exec('PRAGMA user_version = ' . self::VERSAO);
            }

            $pdo->exec('COMMIT');
        } catch (\Throwable $erro) {
            $pdo->exec('ROLLBACK');
            throw $erro;
        }

        return $inseridos;
    }

    /**
     * @return array{pessoas: int, contatos: int}
     */
    private static function inserir(PDO $pdo): array
    {
        $pessoa = $pdo->prepare(
            'INSERT INTO pessoas (nome, cpf, rg, nome_genitora) VALUES (:nome, :cpf, :rg, :nome_genitora)',
        );
        $contato = $pdo->prepare(
            'INSERT INTO contatos (pessoa_id, tipo, valor, descricao, principal)
             VALUES (:pessoa_id, :tipo, :valor, :descricao, :principal)',
        );

        $total = ['pessoas' => 0, 'contatos' => 0];

        foreach (self::PESSOAS as $dados) {
            $pessoa->execute([
                'nome' => $dados['nome'],
                'cpf' => $dados['cpf'],
                'rg' => $dados['rg'],
                'nome_genitora' => $dados['nome_genitora'],
            ]);
            $pessoaId = (int) $pdo->lastInsertId();
            $total['pessoas']++;

            foreach ($dados['contatos'] as $item) {
                $contato->execute([
                    'pessoa_id' => $pessoaId,
                    'tipo' => $item['tipo'],
                    'valor' => $item['valor'],
                    'descricao' => $item['descricao'],
                    'principal' => $item['principal'] ? 1 : 0,
                ]);
                $total['contatos']++;
            }
        }

        return $total;
    }
}
