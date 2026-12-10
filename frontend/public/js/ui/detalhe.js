import { formatarCpf } from '../cpf.js';

function elemento(seletor) {
  return document.querySelector(seletor);
}

export function exibirDetalhesPessoa(pessoa) {
  elemento('#detalhe-nome').textContent = pessoa.nome;
  elemento('#detalhe-cpf').textContent = formatarCpf(pessoa.cpf);
  elemento('#detalhe-rg').textContent = pessoa.rg;
  elemento('#detalhe-genitora').textContent = pessoa.nome_genitora;
  elemento('#dialog-detalhes').showModal();
}
