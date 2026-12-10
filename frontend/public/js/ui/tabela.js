import { formatarCpf, somenteDigitos } from '../cpf.js';

/**
 * Tabela de cadastros: estado de carregamento e renderização das linhas.
 * Consulta o DOM sob demanda (sem efeito colateral no import).
 */

const TOTAL_COLUNAS = 5;

function elemento(seletor) {
  return document.querySelector(seletor);
}

export function exibirCarregando() {
  const corpoTabela = elemento('#corpo-tabela');
  corpoTabela.replaceChildren();

  const linha = document.createElement('tr');
  const celula = document.createElement('td');
  celula.colSpan = TOTAL_COLUNAS;
  celula.className = 'tabela-carregando';
  celula.textContent = 'Carregando cadastros...';
  linha.append(celula);
  corpoTabela.append(linha);

  elemento('#estado-vazio').hidden = true;
  elemento('#contador').textContent = '';
}

export function exibirErroTabela() {
  const corpoTabela = elemento('#corpo-tabela');
  corpoTabela.replaceChildren();

  const linha = document.createElement('tr');
  const celula = document.createElement('td');
  celula.colSpan = TOTAL_COLUNAS;
  celula.className = 'tabela-erro';
  celula.textContent = 'Não foi possível carregar os cadastros. Verifique a conexão com a API.';
  linha.append(celula);
  corpoTabela.append(linha);

  elemento('#estado-vazio').hidden = true;
  elemento('#contador').textContent = '';
}

export function filtrarPessoas(pessoas, termo) {
  const consulta = String(termo ?? '').trim();

  if (consulta === '') {
    return pessoas;
  }

  const nomeBusca = consulta.toLocaleLowerCase('pt-BR');
  const cpfBusca = somenteDigitos(consulta);

  return pessoas.filter((pessoa) => (
    pessoa.nome.toLocaleLowerCase('pt-BR').includes(nomeBusca)
    || (cpfBusca !== '' && somenteDigitos(pessoa.cpf).includes(cpfBusca))
  ));
}

export function configurarBusca(handler) {
  elemento('#busca-pessoas').addEventListener('input', (evento) => handler(evento.target.value));
}

export function renderizarTabela(pessoas, acoes, opcoes = {}) {
  const { total = pessoas.length, termo = '' } = opcoes;
  const corpoTabela = elemento('#corpo-tabela');
  corpoTabela.replaceChildren();

  pessoas.forEach((pessoa) => {
    corpoTabela.append(criarLinha(pessoa, acoes));
  });

  const estadoVazio = elemento('#estado-vazio');
  estadoVazio.hidden = pessoas.length > 0;

  if (pessoas.length === 0) {
    estadoVazio.textContent = total === 0
      ? 'Nenhuma pessoa cadastrada ainda. Use o botão “Adicionar pessoa” para começar.'
      : `Nenhuma pessoa encontrada para “${termo.trim()}”.`;
  }

  elemento('#contador').textContent = termo.trim() !== ''
    ? `${pessoas.length} de ${total} pessoas encontradas.`
    : `${total} ${total === 1 ? 'pessoa cadastrada' : 'pessoas cadastradas'}.`;
}

function criarLinha(pessoa, acoes) {
  const linha = document.createElement('tr');
  linha.append(
    criarCelula(pessoa.nome),
    criarCelula(formatarCpf(pessoa.cpf)),
    criarCelula(pessoa.rg),
    criarCelula(pessoa.nome_genitora),
    criarCelulaAcoes(pessoa, acoes),
  );

  return linha;
}

function criarCelula(texto) {
  const celula = document.createElement('td');
  celula.textContent = texto;

  return celula;
}

function criarCelulaAcoes(pessoa, { aoVisualizar, aoEditar, aoRemover }) {
  const celula = document.createElement('td');
  const grupo = document.createElement('div');
  grupo.className = 'grupo-acoes';

  grupo.append(
    criarBotaoAcao('Ver', `Visualizar ${pessoa.nome}`, () => aoVisualizar(pessoa.id)),
    criarBotaoAcao('Editar', `Editar ${pessoa.nome}`, () => aoEditar(pessoa.id)),
    criarBotaoAcao('Excluir', `Excluir ${pessoa.nome}`, () => aoRemover(pessoa), true),
  );
  celula.append(grupo);

  return celula;
}

function criarBotaoAcao(texto, rotulo, handler, perigoso = false) {
  const botao = document.createElement('button');
  botao.type = 'button';
  botao.className = perigoso ? 'botao-acao botao-acao--perigo' : 'botao-acao';
  botao.textContent = texto;
  botao.setAttribute('aria-label', rotulo);
  botao.addEventListener('click', handler);

  return botao;
}
