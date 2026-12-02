/**
 * GREEN CONECTA - Cabecalho superior de tela
 */
import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { cores, espacos, sombras, tipografia } from '../theme';

interface HeaderTopoProps {
  titulo: string;
  subtitulo?: string;
  onVoltar?: () => void;
  acaoDireita?: React.ReactNode;
  /** Fundo verde (true) ou claro (false). */
  verde?: boolean;
}

export default function HeaderTopo({
  titulo,
  subtitulo,
  onVoltar,
  acaoDireita,
  verde = true,
}: HeaderTopoProps) {
  const insets = useSafeAreaInsets();
  const corTexto = verde ? cores.branco : cores.texto;
  const corSub = verde ? cores.secundariaClara : cores.cinzaMedio;

  return (
    <View
      style={[
        estilos.container,
        { paddingTop: insets.top + espacos.sm },
        verde ? estilos.verde : estilos.claro,
      ]}
    >
      <View style={estilos.linha}>
        {onVoltar ? (
          <Pressable
            onPress={onVoltar}
            hitSlop={12}
            style={estilos.botaoVoltar}
            accessibilityRole="button"
            accessibilityLabel="Voltar"
          >
            <Ionicons name="arrow-back" size={24} color={corTexto} />
          </Pressable>
        ) : null}

        <View style={estilos.titulos}>
          <Text style={[estilos.titulo, { color: corTexto }]} numberOfLines={1}>
            {titulo}
          </Text>
          {subtitulo ? (
            <Text style={[estilos.subtitulo, { color: corSub }]} numberOfLines={1}>
              {subtitulo}
            </Text>
          ) : null}
        </View>

        {acaoDireita ? <View style={estilos.acao}>{acaoDireita}</View> : null}
      </View>
    </View>
  );
}

const estilos = StyleSheet.create({
  container: {
    paddingBottom: espacos.md,
    paddingHorizontal: espacos.lg,
  },
  verde: {
    backgroundColor: cores.primaria,
    borderBottomLeftRadius: 20,
    borderBottomRightRadius: 20,
    ...sombras.suave,
  },
  claro: {
    backgroundColor: cores.branco,
    borderBottomWidth: 1,
    borderBottomColor: cores.borda,
  },
  linha: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: espacos.sm,
    minHeight: 44,
  },
  botaoVoltar: {
    width: 40,
    height: 40,
    alignItems: 'center',
    justifyContent: 'center',
    marginLeft: -8,
  },
  titulos: {
    flex: 1,
  },
  titulo: {
    fontSize: tipografia.tamanhos.xl,
    fontWeight: tipografia.pesos.negrito,
  },
  subtitulo: {
    fontSize: tipografia.tamanhos.xs,
    marginTop: 1,
  },
  acao: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: espacos.sm,
  },
});
