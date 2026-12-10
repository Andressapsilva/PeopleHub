function elemento(seletor) {
  return document.querySelector(seletor);
}

export function exibirDashboardCarregando() {
  elemento('#dashboard-total').textContent = 'Carregando...';
  elemento('#dashboard-total-contatos').textContent = 'Carregando...';
  elemento('#dashboard-recentes').replaceChildren();
  elemento('#dashboard-vazio').hidden = true;
  elemento('#dashboard-erro').hidden = true;
}

export function renderizarDashboard(pessoas) {
  const total = elemento('#dashboard-total');
  const lista = elemento('#dashboard-recentes');
  const vazio = elemento('#dashboard-vazio');
  const erro = elemento('#dashboard-erro');

  lista.replaceChildren();
  vazio.hidden = true;
  erro.hidden = true;

  if (!Array.isArray(pessoas)) {
    total.textContent = '—';
    erro.hidden = false;
    return;
  }

  total.textContent = new Intl.NumberFormat('pt-BR').format(pessoas.length);

  const recentes = [...pessoas]
    .sort((a, b) => Number(b.id) - Number(a.id))
    .slice(0, 4);

  if (recentes.length === 0) {
    vazio.hidden = false;
    return;
  }

  recentes.forEach((pessoa) => lista.append(criarItemRecente(pessoa)));
}

/** Total real de contatos; null indica que a API não respondeu. */
export function renderizarTotalContatos(contatos) {
  elemento('#dashboard-total-contatos').textContent = Array.isArray(contatos)
    ? new Intl.NumberFormat('pt-BR').format(contatos.length)
    : '—';
}

function criarItemRecente(pessoa) {
  const item = document.createElement('li');
  const avatar = document.createElement('span');
  const dados = document.createElement('span');
  const nome = document.createElement('strong');
  const descricao = document.createElement('span');
  const identificador = document.createElement('span');
  const partesNome = pessoa.nome.trim().split(/\s+/);

  item.className = 'recente-item';
  avatar.className = 'avatar-recente';
  avatar.setAttribute('aria-hidden', 'true');
  avatar.textContent = `${partesNome[0]?.[0] ?? ''}${partesNome.length > 1 ? partesNome[partesNome.length - 1][0] : ''}`.toLocaleUpperCase('pt-BR');
  dados.className = 'recente-dados';
  nome.textContent = pessoa.nome;
  descricao.textContent = 'Cadastro de pessoa';
  identificador.className = 'recente-id';
  identificador.textContent = `#${pessoa.id}`;

  dados.append(nome, descricao);
  item.append(avatar, dados, identificador);

  return item;
}
