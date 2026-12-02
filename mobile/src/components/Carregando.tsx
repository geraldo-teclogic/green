/**
 * GREEN CONECTA - Indicador de carregamento
 */
import React from 'react';
import { ActivityIndicator, StyleSheet, Text, View } from 'react-native';
import { cores, espacos, tipografia } from '../theme';

interface CarregandoProps {
  texto?: string;
  /** Ocupa toda a tela (centralizado verticalmente). */
  telaCheia?: boolean;
  cor?: string;
}

export default function Carregando({
  texto,
  telaCheia = false,
  cor = cores.primaria,
}: CarregandoProps) {
  return (
    <View style={[estilos.container, telaCheia && estilos.telaCheia]}>
      <ActivityIndicator size="large" color={cor} />
      {texto ? <Text style={estilos.texto}>{texto}</Text> : null}
    </View>
  );
}

const estilos = StyleSheet.create({
  container: {
    alignItems: 'center',
    justifyContent: 'center',
    padding: espacos.xl,
  },
  telaCheia: {
    flex: 1,
  },
  texto: {
    marginTop: espacos.md,
    color: cores.cinzaEscuro,
    fontSize: tipografia.tamanhos.sm,
  },
});
