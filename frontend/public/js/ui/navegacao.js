const PAGINAS = {
  dashboard: {
    titulo: 'Dashboard',
    descricao: 'Uma visão geral dos cadastros de pessoas.',
  },
  pessoas: {
    titulo: 'Pessoas',
    descricao: 'Pesquise e gerencie os registros da sua base.',
  },
  contatos: {
    titulo: 'Contatos',
    descricao: 'Telefones e e-mails vinculados às pessoas cadastradas.',
  },
  configuracoes: {
    titulo: 'Configurações',
    descricao: 'Preferências da sua área de trabalho.',
  },
};

function definirMenuMovel(aberto) {
  const sidebar = document.querySelector('#sidebar');
  const botaoMenu = document.querySelector('#abrir-menu');
  const overlay = document.querySelector('#fechar-menu');

  sidebar.classList.toggle('sidebar--aberta', aberto);
  botaoMenu.setAttribute('aria-expanded', String(aberto));
  overlay.hidden = !aberto;
}

export function mostrarPagina(pagina) {
  const configuracao = PAGINAS[pagina];

  if (!configuracao) {
    throw new Error(`Página desconhecida: ${pagina}`);
  }

  document.querySelectorAll('[data-pagina-view]').forEach((secao) => {
    secao.hidden = secao.dataset.paginaView !== pagina;
  });

  document.querySelectorAll('[data-nav-page]').forEach((botao) => {
    if (botao.dataset.navPage === pagina) {
      botao.setAttribute('aria-current', 'page');
    } else {
      botao.removeAttribute('aria-current');
    }
  });

  document.querySelector('#titulo-pagina').textContent = configuracao.titulo;
  document.querySelector('#descricao-pagina').textContent = configuracao.descricao;
  definirMenuMovel(false);
  document.querySelector('#titulo-pagina').focus();
}

export function configurarNavegacao(aoAbrirCadastro) {
  document.querySelectorAll('[data-nav-page]').forEach((botao) => {
    botao.addEventListener('click', () => mostrarPagina(botao.dataset.navPage));
  });

  document.querySelectorAll('[data-ir-pessoas]').forEach((botao) => {
    botao.addEventListener('click', () => mostrarPagina('pessoas'));
  });

  document.querySelectorAll('[data-ir-contatos]').forEach((botao) => {
    botao.addEventListener('click', () => mostrarPagina('contatos'));
  });

  document.querySelectorAll('[data-ir-dashboard]').forEach((link) => {
    link.addEventListener('click', (evento) => {
      evento.preventDefault();
      mostrarPagina('dashboard');
    });
  });

  document.querySelectorAll('[data-abrir-cadastro]').forEach((botao) => {
    botao.addEventListener('click', () => {
      mostrarPagina('pessoas');
      aoAbrirCadastro();
    });
  });
}

export function configurarMenuMovel() {
  const botaoMenu = document.querySelector('#abrir-menu');
  const overlay = document.querySelector('#fechar-menu');

  botaoMenu.addEventListener('click', () => {
    definirMenuMovel(botaoMenu.getAttribute('aria-expanded') !== 'true');
  });
  overlay.addEventListener('click', () => definirMenuMovel(false));
  document.addEventListener('keydown', (evento) => {
    if (evento.key === 'Escape') {
      definirMenuMovel(false);
    }
  });
}

function aplicarTema(tema, anunciar = false) {
  document.documentElement.dataset.tema = tema;
  localStorage.setItem('peoplehub-tema', tema);
  document.querySelector('meta[name="theme-color"]').content = tema === 'escuro' ? '#121116' : '#FFFFFF';

  document.querySelectorAll('[data-theme-toggle]').forEach((botao) => {
    botao.querySelector('[data-theme-label]').textContent = `Modo ${tema}`;
    botao.setAttribute('aria-label', `Ativar tema ${tema === 'escuro' ? 'claro' : 'escuro'}`);
  });

  document.querySelectorAll('[data-theme-value]').forEach((botao) => {
    botao.setAttribute('aria-pressed', String(botao.dataset.themeValue === tema));
  });

  if (anunciar) {
    document.querySelector('#mensagem-tema').textContent = `Tema ${tema} ativado.`;
  }
}

export function configurarTema() {
  const salvo = localStorage.getItem('peoplehub-tema');
  const temaInicial = salvo === 'claro' || salvo === 'escuro' ? salvo : 'escuro';

  aplicarTema(temaInicial);

  document.querySelectorAll('[data-theme-toggle]').forEach((botao) => {
    botao.addEventListener('click', () => {
      const temaAtual = document.documentElement.dataset.tema;
      aplicarTema(temaAtual === 'escuro' ? 'claro' : 'escuro', true);
    });
  });

  document.querySelectorAll('[data-theme-value]').forEach((botao) => {
    botao.addEventListener('click', () => aplicarTema(botao.dataset.themeValue, true));
  });
}
