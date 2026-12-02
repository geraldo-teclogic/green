/**
 * GREEN CONECTA - Design tokens (espacamentos, tipografia, sombras, raios)
 */
import { Platform } from 'react-native';
import cores from './colors';

export const espacos = {
  xs: 4,
  sm: 8,
  md: 12,
  lg: 16,
  xl: 24,
  xxl: 32,
} as const;

export const raios = {
  sm: 8,
  md: 12,
  lg: 16,
  xl: 24,
  pilula: 999,
} as const;

export const tipografia = {
  familia: Platform.select({ ios: 'System', android: 'Roboto', default: 'System' }),
  tamanhos: {
    xs: 11,
    sm: 13,
    md: 15,
    lg: 18,
    xl: 22,
    xxl: 28,
    titulo: 34,
  },
  pesos: {
    regular: '400' as const,
    medio: '500' as const,
    semibold: '600' as const,
    negrito: '700' as const,
    extraNegrito: '800' as const,
  },
} as const;

export const sombras = {
  suave: {
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.08,
    shadowRadius: 6,
    elevation: 2,
  },
  media: {
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.12,
    shadowRadius: 10,
    elevation: 4,
  },
  forte: {
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 8 },
    shadowOpacity: 0.18,
    shadowRadius: 16,
    elevation: 8,
  },
} as const;

export { cores };
export type { Cores } from './colors';
