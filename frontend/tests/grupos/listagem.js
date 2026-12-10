import { filtrarPessoas } from '../../public/js/ui/tabela.js';
import { afirmarIgual } from '../assertivas.js';

export function testeListagem() {
  const pessoas = [
    { id: 1, nome: 'João Silva', cpf: '52998224725' },
    { id: 2, nome: 'Ana Lima', cpf: '11144477735' },
  ];
  let casos = 0;

  afirmarIgual(pessoas, filtrarPessoas(pessoas, ''), 'busca vazia mantém todos os registros');
  casos += 1;
  afirmarIgual([pessoas[0]], filtrarPessoas(pessoas, 'JOÃO'), 'busca por nome ignora maiúsculas');
  casos += 1;
  afirmarIgual([pessoas[0]], filtrarPessoas(pessoas, '529.982.247-25'), 'busca CPF com máscara');
  casos += 1;
  afirmarIgual([pessoas[1]], filtrarPessoas(pessoas, '111444'), 'busca por parte dos dígitos do CPF');
  casos += 1;
  afirmarIgual([], filtrarPessoas(pessoas, 'Pessoa ausente'), 'busca sem correspondência retorna lista vazia');
  casos += 1;

  return casos;
}
