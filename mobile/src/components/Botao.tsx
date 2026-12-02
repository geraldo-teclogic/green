/**
 * GREEN CONECTA - Botao
 */
import React from 'react';
import {
  ActivityIndicator,
  Pressable,
  StyleSheet,
  Text,
  ViewStyle,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { cores, raios, tipografia } from '../theme';

export type VarianteBotao = 'primario' | 'secundario' | 'contorno' | 'texto' | 'perigo';

interface BotaoProps {
  titulo: string;
  onPress: () => void;
  variante?: VarianteBotao;
  icone?: keyof typeof Ionicons.glyphMap;
  carregando?: boolean;
  desabilitado?: boolean;
  estilo?: ViewStyle;
  larguraTotal?: boolean;
}

export default function Botao({
  titulo,
  onPress,
  variante = 'primario',
  icone,
  carregando = false,
  desabilitado = false,
  estilo,
  larguraTotal = true,
}: BotaoProps) {
  const inativo = desabilitado || carregando;
  const cfg = ESTILOS_VARIANTE[variante];

  return (
    <Pressable
      onPress={onPress}
      disabled={inativo}
      accessibilityRole="button"
      accessibilityState={{ disabled: inativo, busy: carregando }}
      style={({ pressed }) => [
        estilos.base,
        larguraTotal && estilos.larguraTotal,
        { backgroundColor: cfg.fundo, borderColor: cfg.borda },
        cfg.borda ? estilos.comBorda : null,
        pressed && !inativo ? estilos.pressionado : null,
        inativo ? estilos.inativo : null,
        estilo,
      ]}
    >
      {carregando ? (
        <ActivityIndicator color={cfg.corTexto} />
      ) : (
        <>
          {icone ? <Ionicons name={icone} size={18} color={cfg.corTexto} /> : null}
          <Text style={[estilos.texto, { color: cfg.corTexto }]}>{titulo}</Text>
        </>
      )}
    </Pressable>
  );
}

interface EstiloVariante {
  fundo: string;
  corTexto: string;
  borda: string;
}

const ESTILOS_VARIANTE: Record<VarianteBotao, EstiloVariante> = {
  primario: { fundo: cores.primaria, corTexto: cores.branco, borda: cores.primaria },
  secundario: { fundo: cores.secundaria, corTexto: cores.primariaEscura, borda: cores.secundaria },
  contorno: { fundo: 'transparent', corTexto: cores.primaria, borda: cores.primaria },
  texto: { fundo: 'transparent', corTexto: cores.primaria, borda: 'transparent' },
  perigo: { fundo: cores.alerta, corTexto: cores.branco, borda: cores.alerta },
};

const estilos = StyleSheet.create({
  base: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    minHeight: 50,
    paddingHorizontal: 20,
    borderRadius: raios.lg,
  },
  larguraTotal: {
    alignSelf: 'stretch',
  },
  comBorda: {
    borderWidth: 1.5,
  },
  texto: {
    fontSize: tipografia.tamanhos.md,
    fontWeight: tipografia.pesos.semibold,
  },
  pressionado: {
    opacity: 0.85,
  },
  inativo: {
    opacity: 0.55,
  },
});
