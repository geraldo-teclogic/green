/**
 * GREEN CONECTA - Paleta de cores institucional
 * As cores principais tambem sao expostas pela API (/app/config),
 * porem mantemos os valores aqui como fonte padrao da identidade visual.
 */
export const cores = {
  // Marcas
  primaria: '#5d7e62',
  secundaria: '#b3c67f',
  fundo: '#f8f8d6',
  texto: '#50595c',
  alerta: '#fa3e3e',

  // Variações da marca
  primariaEscura: '#41573f',
  primariaClara: '#7fa084',
  secundariaClara: '#d6e2b3',

  // Neutros
  branco: '#ffffff',
  preto: '#1c1c1c',
  cinzaClaro: '#f2f3f0',
  cinza: '#e3e6e0',
  cinzaMedio: '#9aa0a0',
  cinzaEscuro: '#50595c',
  borda: '#e3e6e0',
  overlay: 'rgba(0,0,0,0.55)',

  // Estados
  amareloClaro: '#fff3cd',
  amareloBorda: '#ffe08a',
  sucesso: '#2e7d4f',
  info: '#3a7bd5',
  aviso: '#d99a2b',
  erro: '#fa3e3e',

  // Fundos derivados
  fundoCard: '#ffffff',
  fundoSuave: '#fafbf7',
} as const;

export type Cores = typeof cores;
export default cores;
