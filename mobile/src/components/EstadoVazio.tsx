/**
 * GREEN CONECTA - Estado vazio / sem resultados
 */
import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { cores, espacos, tipografia } from '../theme';
import Botao from './Botao';

interface EstadoVazioProps {
  icone?: keyof typeof Ionicons.glyphMap;
  titulo: string;
  subtitulo?: string;
  textoAcao?: string;
  onAcao?: () => void;
}

export default function EstadoVazio({
  icone = 'leaf-outline',
  titulo,
  subtitulo,
  textoAcao,
  onAcao,
}: EstadoVazioProps) {
  return (
    <View style={estilos.container}>
      <View style={estilos.circulo}>
        <Ionicons name={icone} size={40} color={cores.primariaClara} />
      </View>
      <Text style={estilos.titulo}>{titulo}</Text>
      {subtitulo ? <Text style={estilos.subtitulo}>{subtitulo}</Text> : null}
      {textoAcao && onAcao ? (
        <Botao
          titulo={textoAcao}
          onPress={onAcao}
          variante="contorno"
          larguraTotal={false}
          estilo={estilos.botao}
        />
      ) : null}
    </View>
  );
}

const estilos = StyleSheet.create({
  container: {
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: espacos.xxl,
    paddingHorizontal: espacos.xl,
  },
  circulo: {
    width: 88,
    height: 88,
    borderRadius: 44,
    backgroundColor: cores.fundoSuave,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: espacos.lg,
  },
  titulo: {
    fontSize: tipografia.tamanhos.lg,
    fontWeight: tipografia.pesos.semibold,
    color: cores.texto,
    textAlign: 'center',
  },
  subtitulo: {
    marginTop: 6,
    fontSize: tipografia.tamanhos.sm,
    color: cores.cinzaMedio,
    textAlign: 'center',
    lineHeight: 20,
  },
  botao: {
    marginTop: espacos.lg,
    paddingHorizontal: espacos.xl,
  },
});
