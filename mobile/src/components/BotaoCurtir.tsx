/**
 * GREEN CONECTA - Botao de curtir
 */
import React from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { cores, raios, tipografia } from '../theme';

interface BotaoCurtirProps {
  curtido: boolean;
  total: number;
  onPress: () => void;
  desabilitado?: boolean;
}

export default function BotaoCurtir({
  curtido,
  total,
  onPress,
  desabilitado = false,
}: BotaoCurtirProps) {
  const corIcone = desabilitado
    ? cores.cinza
    : curtido
      ? cores.alerta
      : cores.cinzaEscuro;

  return (
    <Pressable onPress={onPress} disabled={desabilitado} style={estilos.container}>
      <View style={[estilos.fundo, curtido ? estilos.fundoCurtido : null]}>
        <Ionicons
          name={curtido ? 'heart' : 'heart-outline'}
          size={22}
          color={corIcone}
        />
        <Text
          style={[
            estilos.contagem,
            { color: curtido ? cores.alerta : cores.cinzaEscuro },
          ]}
        >
          {total}
        </Text>
      </View>
    </Pressable>
  );
}

const estilos = StyleSheet.create({
  container: {
    alignSelf: 'flex-start',
  },
  fundo: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: raios.pilula,
  },
  fundoCurtido: {
    backgroundColor: 'rgba(250,62,62,0.14)',
  },
  contagem: {
    fontSize: tipografia.tamanhos.sm,
    fontWeight: tipografia.pesos.semibold,
    minWidth: 12,
  },
});
