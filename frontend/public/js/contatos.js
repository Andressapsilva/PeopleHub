import { somenteDigitos } from './cpf.js';

/**
 * Regras puras do módulo de contatos (sem DOM): validação, formatação e filtros.
 * Espelha as regras do backend (ContatoValidator) para dar feedback imediato.
 */

const DESCRICAO_MAXIMA = 60;
const EMAIL_MAXIMO = 254;
const PADRAO_DESCRICAO = /^[\p{L}\p{N}][\p{L}\p{N} '.,()/-]*$/u;
const PADRAO_TELEFONE = /^[\d\s().+-]+$/;
const PADRAO_EMAIL = /^[^\s@]+@[^\s@.]+(\.[^\s@.]+)+$/;

export const TIPOS_CONTATO = {
  telefone: 'Telefone',
  email: 'E-mail',
};

function validarPessoaId(valor) {
  const texto = String(valor ?? '').trim();

  if (texto === '') {
    return 'A pessoa vinculada é obrigatória.';
  }

  if (!/^\d+$/.test(texto) || Number(texto) < 1) {
    return 'A pessoa vinculada é inválida.';
  }

  return null;
}

function validarTelefone(valor) {
  if (!PADRAO_TELEFONE.test(valor)) {
    return 'O telefone contém caracteres inválidos.';
  }

  const digitos = somenteDigitos(valor);

  if (digitos.length !== 10 && digitos.length !== 11) {
    return 'O telefone deve ter 10 ou 11 dígitos, com DDD.';
  }

  if (digitos.startsWith('0')) {
    return 'O DDD do telefone é inválido.';
  }

  if (digitos.length === 11 && digitos[2] !== '9') {
    return 'O celular deve começar com 9 após o DDD.';
  }

  return null;
}

function validarEmail(valor) {
  if (valor.length > EMAIL_MAXIMO || !PADRAO_EMAIL.test(valor)) {
    return 'O e-mail informado é inválido.';
  }

  return null;
}

function validarValor(tipo, valor) {
  if (valor === '') {
    return 'O valor do contato é obrigatório.';
  }

  if (tipo === 'telefone') {
    return validarTelefone(valor);
  }

  if (tipo === 'email') {
    return validarEmail(valor);
  }

  return null;
}

function validarDescricao(valor) {
  if (valor === '') {
    return null;
  }

  if (valor.length > DESCRICAO_MAXIMA) {
    return `A identificação deve ter no máximo ${DESCRICAO_MAXIMA} caracteres.`;
  }

  if (!PADRAO_DESCRICAO.test(valor)) {
    return 'A identificação contém caracteres inválidos.';
  }

  return null;
}

/** Devolve { campo: mensagem }, o mesmo formato usado pela API. */
export function validarContato(dados) {
  const tipo = String(dados.tipo ?? '').trim().toLowerCase();
  const erros = {};
  const validacoes = {
    pessoa_id: validarPessoaId(dados.pessoa_id),
    tipo: tipo === '' ? 'O tipo de contato é obrigatório.' : (tipo in TIPOS_CONTATO ? null : 'O tipo de contato deve ser telefone ou email.'),
    valor: validarValor(tipo, String(dados.valor ?? '').trim()),
    descricao: validarDescricao(String(dados.descricao ?? '').trim().replace(/\s+/g, ' ')),
  };

  Object.entries(validacoes).forEach(([campo, mensagem]) => {
    if (mensagem !== null) {
      erros[campo] = mensagem;
    }
  });

  return erros;
}

/** Exibe telefones como (62) 99999-9999 e mantém e-mails como estão. */
export function formatarContato(tipo, valor) {
  if (tipo !== 'telefone') {
    return valor;
  }

  const digitos = somenteDigitos(valor);

  if (digitos.length === 11) {
    return `(${digitos.slice(0, 2)}) ${digitos.slice(2, 7)}-${digitos.slice(7)}`;
  }

  if (digitos.length === 10) {
    return `(${digitos.slice(0, 2)}) ${digitos.slice(2, 6)}-${digitos.slice(6)}`;
  }

  return valor;
}

export function nomeDaPessoa(pessoas, pessoaId) {
  return pessoas.find((pessoa) => Number(pessoa.id) === Number(pessoaId))?.nome ?? `Pessoa #${pessoaId}`;
}

/** Filtra por tipo e por texto (pessoa, valor ou identificação). */
export function filtrarContatos(contatos, pessoas, { termo = '', tipo = '' } = {}) {
  const consulta = String(termo).trim().toLocaleLowerCase('pt-BR');
  const digitos = somenteDigitos(consulta);

  return contatos.filter((contato) => {
    if (tipo !== '' && contato.tipo !== tipo) {
      return false;
    }

    if (consulta === '') {
      return true;
    }

    return nomeDaPessoa(pessoas, contato.pessoa_id).toLocaleLowerCase('pt-BR').includes(consulta)
      || contato.valor.toLocaleLowerCase('pt-BR').includes(consulta)
      || contato.descricao.toLocaleLowerCase('pt-BR').includes(consulta)
      || (contato.tipo === 'telefone' && digitos !== '' && somenteDigitos(contato.valor).includes(digitos));
  });
}
