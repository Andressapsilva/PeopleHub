import { TIPOS_CONTATO, filtrarContatos, formatarContato, nomeDaPessoa } from '../contatos.js';

/**
 * Página de contatos: tabela, filtros, formulário e detalhes.
 * Consulta o DOM sob demanda (sem efeito colateral no import).
 */

const TOTAL_COLUNAS = 6;
const DICAS_VALOR = {
  telefone: { placeholder: '(62) 99999-9999', inputmode: 'tel', autocomplete: 'tel' },
  email: { placeholder: 'nome@exemplo.com', inputmode: 'email', autocomplete: 'email' },
};

let temporizadorMensagem = null;

function elemento(seletor) {
  return document.querySelector(seletor);
}

function entradas() {
  return {
    pessoa_id: elemento('#contato-pessoa'),
    tipo: elemento('#contato-tipo'),
    descricao: elemento('#contato-descricao'),
    valor: elemento('#contato-valor'),
  };
}

function criarElemento(tag, classe, texto) {
  const no = document.createElement(tag);

  if (classe) {
    no.className = classe;
  }

  if (texto !== undefined) {
    no.textContent = texto;
  }

  return no;
}

// ---------- Mensagens ----------

export function exibirMensagemContato(texto, tipo = 'info') {
  const area = elemento('#mensagem-contato');

  window.clearTimeout(temporizadorMensagem);
  area.textContent = texto;
  area.className = `mensagem mensagem--${tipo}`;
  area.hidden = false;

  if (tipo === 'sucesso') {
    temporizadorMensagem = window.setTimeout(() => {
      area.hidden = true;
    }, 5000);
  }
}

// ---------- Tabela ----------

function mensagemLinhaUnica(classe, texto) {
  const corpo = elemento('#corpo-contatos');
  const linha = document.createElement('tr');
  const celula = criarElemento('td', classe, texto);

  celula.colSpan = TOTAL_COLUNAS;
  linha.append(celula);
  corpo.replaceChildren(linha);
  elemento('#estado-vazio-contatos').hidden = true;
  elemento('#contador-contatos').textContent = '';
}

export function exibirCarregandoContatos() {
  mensagemLinhaUnica('tabela-carregando', 'Carregando contatos...');
}

export function exibirErroContatos() {
  mensagemLinhaUnica('tabela-erro', 'Não foi possível carregar os contatos. Verifique a conexão com a API.');
}

function criarBotaoAcao(texto, rotulo, handler, perigoso = false) {
  const botao = criarElemento('button', perigoso ? 'botao-acao botao-acao--perigo' : 'botao-acao', texto);

  botao.type = 'button';
  botao.setAttribute('aria-label', rotulo);
  botao.addEventListener('click', handler);

  return botao;
}

function criarLinha(contato, pessoas, { aoVisualizar, aoEditar, aoRemover }) {
  const linha = document.createElement('tr');
  const nome = nomeDaPessoa(pessoas, contato.pessoa_id);
  const valor = formatarContato(contato.tipo, contato.valor);
  const celulaPrincipal = document.createElement('td');
  const celulaAcoes = document.createElement('td');
  const grupo = criarElemento('div', 'grupo-acoes');

  celulaPrincipal.append(contato.principal ? criarElemento('span', 'selo-principal', 'Principal') : '—');
  grupo.append(
    criarBotaoAcao('Ver', `Visualizar contato ${valor} de ${nome}`, () => aoVisualizar(contato.id)),
    criarBotaoAcao('Editar', `Editar contato ${valor} de ${nome}`, () => aoEditar(contato.id)),
    criarBotaoAcao('Excluir', `Excluir contato ${valor} de ${nome}`, () => aoRemover(contato), true),
  );
  celulaAcoes.append(grupo);

  linha.append(
    criarElemento('td', '', nome),
    criarElemento('td', '', TIPOS_CONTATO[contato.tipo] ?? contato.tipo),
    criarElemento('td', 'celula-valor', valor),
    criarElemento('td', '', contato.descricao || '—'),
    celulaPrincipal,
    celulaAcoes,
  );

  return linha;
}

export function renderizarContatos(contatos, pessoas, acoes, filtros = {}) {
  const visiveis = filtrarContatos(contatos, pessoas, filtros);
  const filtrando = String(filtros.termo ?? '').trim() !== '' || (filtros.tipo ?? '') !== '';
  const corpo = elemento('#corpo-contatos');
  const vazio = elemento('#estado-vazio-contatos');

  corpo.replaceChildren(...visiveis.map((contato) => criarLinha(contato, pessoas, acoes)));
  vazio.hidden = visiveis.length > 0;

  if (visiveis.length === 0) {
    vazio.textContent = contatos.length === 0
      ? 'Nenhum contato cadastrado ainda. Use o botão “Adicionar contato” para começar.'
      : 'Nenhum contato encontrado para os filtros informados.';
  }

  const total = contatos.length;

  elemento('#contador-contatos').textContent = filtrando
    ? `${visiveis.length} de ${total} contatos encontrados.`
    : `${total} ${total === 1 ? 'contato cadastrado' : 'contatos cadastrados'}.`;
}

export function configurarFiltrosContatos(handler) {
  const leitura = () => handler({
    termo: elemento('#busca-contatos').value,
    tipo: elemento('#filtro-tipo-contato').value,
  });

  elemento('#busca-contatos').addEventListener('input', leitura);
  elemento('#filtro-tipo-contato').addEventListener('change', leitura);
}

// ---------- Detalhes ----------

export function exibirDetalhesContato(contato, pessoas) {
  elemento('#detalhe-contato-pessoa').textContent = nomeDaPessoa(pessoas, contato.pessoa_id);
  elemento('#detalhe-contato-tipo').textContent = TIPOS_CONTATO[contato.tipo] ?? contato.tipo;
  elemento('#detalhe-contato-valor').textContent = formatarContato(contato.tipo, contato.valor);
  elemento('#detalhe-contato-descricao').textContent = contato.descricao || 'Não informada';
  elemento('#detalhe-contato-principal').textContent = contato.principal ? 'Sim' : 'Não';
  elemento('#dialog-contato').showModal();
}

// ---------- Formulário ----------

export function preencherSelectPessoas(pessoas) {
  const select = elemento('#contato-pessoa');
  const atual = select.value;
  const opcaoInicial = criarElemento('option', '', pessoas.length === 0 ? 'Nenhuma pessoa cadastrada' : 'Selecione uma pessoa');

  opcaoInicial.value = '';

  const opcoes = [...pessoas]
    .sort((a, b) => a.nome.localeCompare(b.nome, 'pt-BR'))
    .map((pessoa) => {
      const opcao = criarElemento('option', '', pessoa.nome);

      opcao.value = String(pessoa.id);

      return opcao;
    });

  select.replaceChildren(opcaoInicial, ...opcoes);
  select.value = atual;
}

function atualizarDicaValor() {
  const { tipo, valor } = entradas();
  const dica = DICAS_VALOR[tipo.value] ?? { placeholder: '', inputmode: 'text', autocomplete: 'off' };

  valor.placeholder = dica.placeholder;
  valor.setAttribute('inputmode', dica.inputmode);
  valor.setAttribute('autocomplete', dica.autocomplete);
}

export function obterDadosContato() {
  const campos = entradas();

  return {
    pessoa_id: campos.pessoa_id.value === '' ? '' : Number(campos.pessoa_id.value),
    tipo: campos.tipo.value,
    descricao: campos.descricao.value.trim(),
    valor: campos.valor.value.trim(),
    principal: elemento('#contato-principal').checked,
  };
}

export function obterIdContatoEmEdicao() {
  const valor = elemento('#contato-id').value;

  return valor === '' ? null : Number(valor);
}

export function limparErrosContato() {
  Object.values(entradas()).forEach((entrada) => {
    entrada.classList.remove('campo-invalido');
    entrada.removeAttribute('aria-invalid');
  });

  document.querySelectorAll('[data-erro-contato]').forEach((texto) => {
    texto.textContent = '';
    texto.hidden = true;
  });
}

export function mostrarErrosContato(erros) {
  const campos = entradas();
  let primeiro = null;

  limparErrosContato();

  Object.entries(erros).forEach(([campo, mensagem]) => {
    const texto = document.querySelector(`[data-erro-contato="${campo}"]`);

    if (texto) {
      texto.textContent = mensagem;
      texto.hidden = false;
    }

    if (campos[campo]) {
      campos[campo].classList.add('campo-invalido');
      campos[campo].setAttribute('aria-invalid', 'true');
      primeiro ??= campos[campo];
    }
  });

  primeiro?.focus();
}

export function limparFormularioContato() {
  elemento('#form-contato').reset();
  elemento('#contato-id').value = '';
  limparErrosContato();
  atualizarDicaValor();
  elemento('[data-formulario-contato]').hidden = true;
  elemento('#titulo-form-contato').textContent = 'Novo contato';
  elemento('#botao-salvar-contato').textContent = 'Cadastrar contato';
}

export function abrirNovoContato() {
  limparFormularioContato();
  elemento('[data-formulario-contato]').hidden = false;
  elemento('#contato-pessoa').focus();
}

export function iniciarEdicaoContato(contato) {
  const campos = entradas();

  elemento('[data-formulario-contato]').hidden = false;
  elemento('#contato-id').value = String(contato.id);
  campos.pessoa_id.value = String(contato.pessoa_id);
  campos.tipo.value = contato.tipo;
  campos.descricao.value = contato.descricao;
  campos.valor.value = formatarContato(contato.tipo, contato.valor);
  elemento('#contato-principal').checked = Boolean(contato.principal);
  limparErrosContato();
  atualizarDicaValor();

  elemento('#titulo-form-contato').textContent = `Editar contato #${contato.id}`;
  elemento('#botao-salvar-contato').textContent = 'Salvar alterações';
  elemento('#form-contato').scrollIntoView({ behavior: 'smooth', block: 'start' });
  campos.pessoa_id.focus({ preventScroll: true });
}

export function definirEnvioContatoEmAndamento(emAndamento) {
  const botao = elemento('#botao-salvar-contato');

  botao.disabled = emAndamento;
  botao.setAttribute('aria-busy', String(emAndamento));
}

export function configurarFormularioContato({ aoSubmeter, aoCancelar, aoAbrirNovo }) {
  elemento('#form-contato').addEventListener('submit', aoSubmeter);
  elemento('#botao-cancelar-contato').addEventListener('click', aoCancelar);
  document.querySelectorAll('[data-abrir-contato]').forEach((botao) => {
    botao.addEventListener('click', aoAbrirNovo);
  });

  elemento('#contato-tipo').addEventListener('change', atualizarDicaValor);

  Object.entries(entradas()).forEach(([campo, entrada]) => {
    const evento = entrada.tagName === 'SELECT' ? 'change' : 'input';

    entrada.addEventListener(evento, () => {
      const texto = document.querySelector(`[data-erro-contato="${campo}"]`);

      entrada.classList.remove('campo-invalido');
      entrada.removeAttribute('aria-invalid');
      texto.textContent = '';
      texto.hidden = true;
    });
  });

  atualizarDicaValor();
}
