import { ApiError, criarContatosApi } from '../../public/js/api.js';
import { filtrarContatos, formatarContato, nomeDaPessoa, validarContato } from '../../public/js/contatos.js';
import { afirmarIgual, capturar } from '../assertivas.js';

const BASE = 'http://api.teste';

function resposta(payload, status = 200) {
  return {
    ok: status >= 200 && status < 300,
    status,
    json: async () => payload,
  };
}

const valido = { pessoa_id: 1, tipo: 'telefone', valor: '(62) 99999-9999', descricao: 'Pessoal', principal: true };

/** Cliente de contatos, validação, formatação e filtros do módulo. */
export async function testeContatos() {
  let casos = 0;
  let pedido;
  const api = criarContatosApi({
    baseUrl: BASE,
    fetchImpl: async (url, opcoes) => {
      pedido = { url, opcoes };

      return opcoes.method === 'DELETE' ? resposta(undefined, 204) : resposta({ data: [{ id: 1 }] });
    },
  });

  afirmarIgual([{ id: 1 }], await api.listar(), 'listar devolve o array de data');
  afirmarIgual(`${BASE}/contatos`, pedido.url, 'listar chama GET /contatos');
  await api.listarPorPessoa(5);
  afirmarIgual(`${BASE}/pessoas/5/contatos`, pedido.url, 'listarPorPessoa chama GET /pessoas/{id}/contatos');
  await api.criar(valido);
  afirmarIgual(`POST ${BASE}/contatos`, `${pedido.opcoes.method} ${pedido.url}`, 'criar chama POST /contatos');
  afirmarIgual(valido, JSON.parse(pedido.opcoes.body), 'criar envia o JSON do contato');
  await api.atualizar(3, valido);
  afirmarIgual(`PUT ${BASE}/contatos/3`, `${pedido.opcoes.method} ${pedido.url}`, 'atualizar chama PUT /contatos/{id}');
  afirmarIgual(null, await api.remover(3), 'remover aceita 204 sem corpo');
  afirmarIgual(`DELETE ${BASE}/contatos/3`, `${pedido.opcoes.method} ${pedido.url}`, 'remover chama DELETE /contatos/{id}');
  casos += 9;

  const rejeitada = criarContatosApi({
    baseUrl: BASE,
    fetchImpl: async () => resposta({ error: { message: 'Dados inválidos.', fields: { valor: 'Obrigatório.' } } }, 422),
  });
  const erro = await capturar(() => rejeitada.criar({}));
  afirmarIgual(true, erro instanceof ApiError, '422 vira ApiError');
  afirmarIgual({ valor: 'Obrigatório.' }, erro.fields, 'ApiError preserva os erros por campo');
  casos += 2;

  afirmarIgual({}, validarContato(valido), 'contato válido não gera erros');
  afirmarIgual({}, validarContato({ ...valido, tipo: 'email', valor: 'maria@empresa.com', descricao: '' }), 'e-mail válido e identificação opcional');
  afirmarIgual(['pessoa_id'], Object.keys(validarContato({ ...valido, pessoa_id: '' })), 'pessoa é obrigatória');
  afirmarIgual(['tipo'], Object.keys(validarContato({ ...valido, tipo: 'fax' })), 'tipo fora da lista é rejeitado');
  afirmarIgual(['valor'], Object.keys(validarContato({ ...valido, valor: '   ' })), 'valor vazio é rejeitado');
  afirmarIgual(['valor'], Object.keys(validarContato({ ...valido, valor: '(62) 1234' })), 'telefone curto é rejeitado');
  afirmarIgual(['valor'], Object.keys(validarContato({ ...valido, valor: '(62) 89999-9999' })), 'celular sem 9 é rejeitado');
  afirmarIgual(['valor'], Object.keys(validarContato({ ...valido, tipo: 'email', valor: 'sem-arroba' })), 'e-mail inválido é rejeitado');
  afirmarIgual(['descricao'], Object.keys(validarContato({ ...valido, descricao: 'x'.repeat(61) })), 'identificação longa é rejeitada');
  casos += 9;

  afirmarIgual('(62) 99999-9999', formatarContato('telefone', '62999999999'), 'formata celular');
  afirmarIgual('(62) 3333-4444', formatarContato('telefone', '6233334444'), 'formata fixo');
  afirmarIgual('a@b.com', formatarContato('email', 'a@b.com'), 'e-mail não muda');
  afirmarIgual('Pessoa #9', nomeDaPessoa([{ id: 1, nome: 'Ana' }], 9), 'pessoa ausente tem rótulo de reserva');
  casos += 4;

  const pessoas = [{ id: 1, nome: 'Maria Silva' }, { id: 2, nome: 'João' }];
  const contatos = [
    { id: 1, pessoa_id: 1, tipo: 'telefone', valor: '62999999999', descricao: 'Pessoal', principal: true },
    { id: 2, pessoa_id: 1, tipo: 'email', valor: 'maria@empresa.com', descricao: 'Profissional', principal: false },
    { id: 3, pessoa_id: 2, tipo: 'email', valor: 'joao@email.com', descricao: '', principal: true },
  ];
  const ids = (lista) => lista.map((contato) => contato.id);

  afirmarIgual([1, 2, 3], ids(filtrarContatos(contatos, pessoas)), 'sem filtros mantém todos');
  afirmarIgual([1, 2], ids(filtrarContatos(contatos, pessoas, { termo: 'maria' })), 'busca pelo nome da pessoa');
  afirmarIgual([2], ids(filtrarContatos(contatos, pessoas, { termo: 'profissional' })), 'busca pela identificação');
  afirmarIgual([1], ids(filtrarContatos(contatos, pessoas, { termo: '(62) 99999' })), 'busca telefone com máscara');
  afirmarIgual([2, 3], ids(filtrarContatos(contatos, pessoas, { tipo: 'email' })), 'filtra por tipo');
  afirmarIgual([3], ids(filtrarContatos(contatos, pessoas, { tipo: 'email', termo: 'joao' })), 'combina tipo e texto');
  casos += 6;

  return casos;
}
