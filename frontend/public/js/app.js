import { ApiError, contatosApi, pessoasApi } from './api.js';
import { validarPessoa } from './validador.js';
import { validarContato, formatarContato, nomeDaPessoa } from './contatos.js';
import * as ui from './ui.js';

let enviando = false;
let pessoas = [];
let termoPesquisa = '';
let dadosDisponiveis = false;
let enviandoContato = false;
let contatos = [];
let filtrosContatos = { termo: '', tipo: '' };
let contatosDisponiveis = false;

const acoesTabela = {
  aoVisualizar: visualizarPessoa,
  aoEditar: iniciarEdicao,
  aoRemover: excluirPessoa,
};

function tratarErro(erro, mensagemPadrao) {
  if (erro instanceof ApiError) {
    ui.mostrarErros(erro.fields);
    ui.exibirMensagem(erro.message, 'erro');
    return;
  }

  console.error(erro);
  ui.exibirMensagem(mensagemPadrao, 'erro');
}

function atualizarTabela() {
  const filtradas = ui.filtrarPessoas(pessoas, termoPesquisa);
  ui.renderizarTabela(filtradas, acoesTabela, {
    total: pessoas.length,
    termo: termoPesquisa,
  });
}

async function carregarPessoas() {
  ui.exibirCarregando();
  ui.exibirDashboardCarregando();
  dadosDisponiveis = false;

  try {
    pessoas = await pessoasApi.listar();
    dadosDisponiveis = true;
    ui.renderizarDashboard(pessoas);
    ui.preencherSelectPessoas(pessoas);
    atualizarTabela();

    if (contatosDisponiveis) {
      atualizarTabelaContatos();
    }
  } catch (erro) {
    ui.exibirErroTabela();
    ui.renderizarDashboard(null);
    tratarErro(erro, 'Não foi possível carregar os cadastros.');
  }
}

async function visualizarPessoa(id) {
  try {
    const pessoa = await pessoasApi.buscar(id);
    ui.exibirDetalhesPessoa(pessoa);
  } catch (erro) {
    tratarErro(erro, 'Não foi possível carregar o cadastro.');
  }
}

async function iniciarEdicao(id) {
  try {
    const pessoa = await pessoasApi.buscar(id);
    ui.mostrarPagina('pessoas');
    ui.iniciarEdicao(pessoa);
    ui.exibirMensagem(`Editando o cadastro de ${pessoa.nome}.`, 'info');
  } catch (erro) {
    tratarErro(erro, 'Não foi possível carregar o cadastro.');
  }
}

async function salvar(evento) {
  evento.preventDefault();

  if (enviando) {
    return;
  }

  const dados = ui.obterDadosFormulario();
  const erros = validarPessoa(dados);

  if (Object.keys(erros).length > 0) {
    ui.mostrarErros(erros);
    ui.exibirMensagem('Revise os campos destacados antes de enviar.', 'erro');
    return;
  }

  ui.limparErros();
  const id = ui.obterIdEmEdicao();

  enviando = true;
  ui.definirEnvioEmAndamento(true);

  try {
    if (id === null) {
      await pessoasApi.criar(dados);
      ui.exibirMensagem('Pessoa cadastrada com sucesso.', 'sucesso');
    } else {
      await pessoasApi.atualizar(id, dados);
      ui.exibirMensagem('Cadastro atualizado com sucesso.', 'sucesso');
    }

    ui.limparFormulario();
    await carregarPessoas();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível salvar o cadastro.');
  } finally {
    enviando = false;
    ui.definirEnvioEmAndamento(false);
  }
}

async function excluirPessoa(pessoa) {
  const confirmado = window.confirm(
    `Excluir o cadastro de "${pessoa.nome}"? Os contatos vinculados a esta pessoa também serão excluídos.`,
  );

  if (!confirmado) {
    return;
  }

  try {
    await pessoasApi.remover(pessoa.id);

    if (ui.obterIdEmEdicao() === pessoa.id) {
      ui.limparFormulario();
    }

    ui.exibirMensagem('Cadastro excluído com sucesso.', 'sucesso');
    // A exclusão em cascata remove os contatos da pessoa no banco.
    await carregarTudo();
  } catch (erro) {
    tratarErro(erro, 'Não foi possível excluir o cadastro.');
  }
}

// ---------- Contatos ----------

const acoesContatos = {
  aoVisualizar: visualizarContato,
  aoEditar: iniciarEdicaoContato,
  aoRemover: excluirContato,
};

function tratarErroContato(erro, mensagemPadrao) {
  if (erro instanceof ApiError) {
    ui.mostrarErrosContato(erro.fields);
    ui.exibirMensagemContato(erro.message, 'erro');
    return;
  }

  console.error(erro);
  ui.exibirMensagemContato(mensagemPadrao, 'erro');
}

function atualizarTabelaContatos() {
  ui.renderizarContatos(contatos, pessoas, acoesContatos, filtrosContatos);
}

async function carregarContatos() {
  ui.exibirCarregandoContatos();
  contatosDisponiveis = false;

  try {
    contatos = await contatosApi.listar();
    contatosDisponiveis = true;
    ui.renderizarTotalContatos(contatos);
    atualizarTabelaContatos();
  } catch (erro) {
    ui.exibirErroContatos();
    ui.renderizarTotalContatos(null);
    tratarErroContato(erro, 'Não foi possível carregar os contatos.');
  }
}

// Contatos dependem do nome das pessoas, por isso as pessoas carregam primeiro.
async function carregarTudo() {
  await carregarPessoas();
  await carregarContatos();
}

async function visualizarContato(id) {
  try {
    ui.exibirDetalhesContato(await contatosApi.buscar(id), pessoas);
  } catch (erro) {
    tratarErroContato(erro, 'Não foi possível carregar o contato.');
  }
}

async function iniciarEdicaoContato(id) {
  try {
    const contato = await contatosApi.buscar(id);

    ui.iniciarEdicaoContato(contato);
    ui.exibirMensagemContato(`Editando o contato de ${nomeDaPessoa(pessoas, contato.pessoa_id)}.`, 'info');
  } catch (erro) {
    tratarErroContato(erro, 'Não foi possível carregar o contato.');
  }
}

async function salvarContato(evento) {
  evento.preventDefault();

  if (enviandoContato) {
    return;
  }

  const dados = ui.obterDadosContato();
  const erros = validarContato(dados);

  if (Object.keys(erros).length > 0) {
    ui.mostrarErrosContato(erros);
    ui.exibirMensagemContato('Revise os campos destacados antes de enviar.', 'erro');
    return;
  }

  ui.limparErrosContato();
  const id = ui.obterIdContatoEmEdicao();

  enviandoContato = true;
  ui.definirEnvioContatoEmAndamento(true);

  try {
    if (id === null) {
      await contatosApi.criar(dados);
      ui.exibirMensagemContato('Contato cadastrado com sucesso.', 'sucesso');
    } else {
      await contatosApi.atualizar(id, dados);
      ui.exibirMensagemContato('Contato atualizado com sucesso.', 'sucesso');
    }

    ui.limparFormularioContato();
    await carregarContatos();
  } catch (erro) {
    tratarErroContato(erro, 'Não foi possível salvar o contato.');
  } finally {
    enviandoContato = false;
    ui.definirEnvioContatoEmAndamento(false);
  }
}

async function excluirContato(contato) {
  const descricao = `${formatarContato(contato.tipo, contato.valor)} de ${nomeDaPessoa(pessoas, contato.pessoa_id)}`;

  if (!window.confirm(`Excluir o contato "${descricao}"?`)) {
    return;
  }

  try {
    await contatosApi.remover(contato.id);

    if (ui.obterIdContatoEmEdicao() === contato.id) {
      ui.limparFormularioContato();
    }

    ui.exibirMensagemContato('Contato excluído com sucesso.', 'sucesso');
    await carregarContatos();
  } catch (erro) {
    tratarErroContato(erro, 'Não foi possível excluir o contato.');
  }
}

function abrirNovoContato() {
  ui.mostrarPagina('contatos');
  ui.abrirNovoContato();
}

function iniciar() {
  ui.configurarTema();
  ui.configurarMenuMovel();
  ui.configurarNavegacao(ui.abrirNovoCadastro);
  ui.configurarBusca((termo) => {
    termoPesquisa = termo;

    if (dadosDisponiveis) {
      atualizarTabela();
    }
  });
  ui.aoSubmeter(salvar);
  ui.aoCancelarEdicao(() => {
    ui.limparFormulario();
    ui.exibirMensagem('Cadastro cancelado.', 'info');
  });
  ui.configurarEventosDeFormulario();
  ui.configurarFormularioContato({
    aoSubmeter: salvarContato,
    aoCancelar: () => {
      ui.limparFormularioContato();
      ui.exibirMensagemContato('Cadastro de contato cancelado.', 'info');
    },
    aoAbrirNovo: abrirNovoContato,
  });
  ui.configurarFiltrosContatos((filtros) => {
    filtrosContatos = filtros;

    if (contatosDisponiveis) {
      atualizarTabelaContatos();
    }
  });
  carregarTudo();
}

iniciar();
