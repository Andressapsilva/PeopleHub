<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Validação de contatos independente de HTTP e de banco de dados.
 * Normaliza o valor conforme o tipo: telefone vira só dígitos (DDD + número)
 * e e-mail vai para minúsculas, assim "(62) 99999-9999" e "62999999999" são
 * o mesmo contato.
 */
final class ContatoValidator implements ContatoValidatorInterface
{
    private const DESCRICAO_MAXIMA = 60;
    private const EMAIL_MAXIMO = 254;

    /**
     * @param array<string, mixed> $dados
     */
    public function validar(array $dados): ValidationResult
    {
        $tipo = TipoContato::tryFrom(mb_strtolower($this->texto($dados, 'tipo')));
        $valor = $this->texto($dados, 'valor');
        $pessoaId = $this->inteiro($dados['pessoa_id'] ?? null);

        $normalizados = [
            'pessoa_id' => $pessoaId ?? 0,
            'tipo' => $tipo?->value ?? '',
            'valor' => $this->normalizarValor($tipo, $valor),
            'descricao' => preg_replace('/\s+/u', ' ', $this->texto($dados, 'descricao')) ?? '',
            'principal' => ($dados['principal'] ?? false) === true,
        ];

        $erros = array_filter(
            [
                'pessoa_id' => $this->validarPessoa($dados, $pessoaId),
                'tipo' => $this->validarTipo($this->texto($dados, 'tipo'), $tipo),
                'valor' => $this->validarValor($tipo, $valor),
                'descricao' => $this->validarDescricao($normalizados['descricao']),
                'principal' => $this->validarPrincipal($dados),
            ],
            static fn (?string $erro): bool => $erro !== null,
        );

        return new ValidationResult($normalizados, $erros);
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function texto(array $dados, string $campo): string
    {
        $valor = $dados[$campo] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    /** Aceita inteiro ou texto só com dígitos; qualquer outra coisa é inválida. */
    private function inteiro(mixed $valor): ?int
    {
        if (is_int($valor)) {
            return $valor;
        }

        return is_string($valor) && preg_match('/^\d{1,18}$/', trim($valor)) === 1 ? (int) trim($valor) : null;
    }

    private function normalizarValor(?TipoContato $tipo, string $valor): string
    {
        return match ($tipo) {
            TipoContato::Telefone => preg_replace('/\D+/', '', $valor) ?? '',
            TipoContato::Email => mb_strtolower($valor),
            null => $valor,
        };
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function validarPessoa(array $dados, ?int $pessoaId): ?string
    {
        if (!isset($dados['pessoa_id']) || $dados['pessoa_id'] === '') {
            return 'A pessoa vinculada é obrigatória.';
        }

        return $pessoaId === null || $pessoaId < 1 ? 'A pessoa vinculada é inválida.' : null;
    }

    private function validarTipo(string $informado, ?TipoContato $tipo): ?string
    {
        if ($informado === '') {
            return 'O tipo de contato é obrigatório.';
        }

        return $tipo === null ? 'O tipo de contato deve ser telefone ou email.' : null;
    }

    private function validarValor(?TipoContato $tipo, string $valor): ?string
    {
        if ($valor === '') {
            return 'O valor do contato é obrigatório.';
        }

        return match ($tipo) {
            TipoContato::Telefone => $this->validarTelefone($valor),
            TipoContato::Email => $this->validarEmail($valor),
            null => null, // o erro já aparece no campo tipo
        };
    }

    private function validarTelefone(string $valor): ?string
    {
        if (preg_match('/^[\d\s().+-]+$/', $valor) !== 1) {
            return 'O telefone contém caracteres inválidos.';
        }

        $digitos = preg_replace('/\D+/', '', $valor) ?? '';

        if (strlen($digitos) < 10 || strlen($digitos) > 11) {
            return 'O telefone deve ter DDD e 10 ou 11 dígitos.';
        }

        // DDD começa de 11 a 99 e o celular (11 dígitos) começa com 9 após o DDD.
        if ($digitos[0] === '0' || (strlen($digitos) === 11 && $digitos[2] !== '9')) {
            return 'O telefone informado é inválido.';
        }

        return null;
    }

    private function validarEmail(string $valor): ?string
    {
        if (strlen($valor) > self::EMAIL_MAXIMO || filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
            return 'O e-mail informado é inválido.';
        }

        return null;
    }

    private function validarDescricao(string $descricao): ?string
    {
        if ($descricao === '') {
            return null; // a identificação é opcional
        }

        if (mb_strlen($descricao) > self::DESCRICAO_MAXIMA) {
            return sprintf('A identificação deve ter no máximo %d caracteres.', self::DESCRICAO_MAXIMA);
        }

        if (preg_match("/^[\p{L}\p{N}][\p{L}\p{N} '.,()\/-]*$/u", $descricao) !== 1) {
            return 'A identificação contém caracteres inválidos.';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $dados
     */
    private function validarPrincipal(array $dados): ?string
    {
        if (!array_key_exists('principal', $dados) || is_bool($dados['principal'])) {
            return null;
        }

        return 'O campo principal deve ser verdadeiro ou falso.';
    }
}
