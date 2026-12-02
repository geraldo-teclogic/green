/**
 * GREEN CONECTA - Animacao de confetes e baloes (tela de aniversario)
 * Implementado apenas com a API Animated do React Native (sem libs externas).
 */
import React, { useEffect, useRef } from 'react';
import {
  Animated,
  Easing,
  StyleSheet,
  useWindowDimensions,
  View,
} from 'react-native';
import { cores } from '../theme';

const CORES_CONFETE = [
  cores.primaria,
  cores.secundaria,
  cores.alerta,
  cores.fundo,
  cores.branco,
  cores.primariaClara,
];

const NUM_CONFETES = 38;
const NUM_BALOES = 6;

interface Confete {
  valor: Animated.Value;
  esquerda: number;
  cor: string;
  largura: number;
  altura: number;
  atraso: number;
  duracao: number;
  balanco: number;
  giro: string;
}

interface Balao {
  valor: Animated.Value;
  esquerda: number;
  cor: string;
  escala: number;
  atraso: number;
  duracao: number;
}

interface ConfetesProps {
  ativo?: boolean;
}

export default function Confetes({ ativo = true }: ConfetesProps) {
  const { width, height } = useWindowDimensions();

  const confetes = useRef<Confete[]>(
    Array.from({ length: NUM_CONFETES }).map((_, i) => ({
      valor: new Animated.Value(0),
      esquerda: Math.random(),
      cor: CORES_CONFETE[i % CORES_CONFETE.length],
      largura: 7 + Math.random() * 7,
      altura: 10 + Math.random() * 8,
      atraso: Math.random() * 2600,
      duracao: 2600 + Math.random() * 2400,
      balanco: (Math.random() - 0.5) * 90,
      giro: `${360 + Math.floor(Math.random() * 540)}deg`,
    }))
  ).current;

  const baloes = useRef<Balao[]>(
    Array.from({ length: NUM_BALOES }).map((_, i) => ({
      valor: new Animated.Value(0),
      esquerda: (i + 0.5) / NUM_BALOES + (Math.random() - 0.5) * 0.1,
      cor: CORES_CONFETE[(i + 1) % CORES_CONFETE.length],
      escala: 0.8 + Math.random() * 0.6,
      atraso: Math.random() * 1800,
      duracao: 5200 + Math.random() * 2600,
    }))
  ).current;

  useEffect(() => {
    if (!ativo) return;

    const animacoes: Animated.CompositeAnimation[] = [];

    confetes.forEach((c) => {
      animacoes.push(
        Animated.loop(
          Animated.sequence([
            Animated.delay(c.atraso),
            Animated.timing(c.valor, {
              toValue: 1,
              duration: c.duracao,
              easing: Easing.linear,
              useNativeDriver: true,
            }),
            Animated.timing(c.valor, {
              toValue: 0,
              duration: 0,
              useNativeDriver: true,
            }),
          ])
        )
      );
    });

    baloes.forEach((b) => {
      animacoes.push(
        Animated.loop(
          Animated.sequence([
            Animated.delay(b.atraso),
            Animated.timing(b.valor, {
              toValue: 1,
              duration: b.duracao,
              easing: Easing.inOut(Easing.quad),
              useNativeDriver: true,
            }),
            Animated.timing(b.valor, {
              toValue: 0,
              duration: 0,
              useNativeDriver: true,
            }),
          ])
        )
      );
    });

    animacoes.forEach((a) => a.start());
    return () => animacoes.forEach((a) => a.stop());
  }, [ativo, confetes, baloes]);

  return (
    <View style={StyleSheet.absoluteFill} pointerEvents="none">
      {confetes.map((c, i) => {
        const translateY = c.valor.interpolate({
          inputRange: [0, 1],
          outputRange: [-60, height + 60],
        });
        const translateX = c.valor.interpolate({
          inputRange: [0, 1],
          outputRange: [0, c.balanco],
        });
        const rotate = c.valor.interpolate({
          inputRange: [0, 1],
          outputRange: ['0deg', c.giro],
        });
        const opacity = c.valor.interpolate({
          inputRange: [0, 0.05, 0.9, 1],
          outputRange: [0, 1, 1, 0],
        });

        return (
          <Animated.View
            key={`confete-${i}`}
            style={{
              position: 'absolute',
              left: c.esquerda * width,
              width: c.largura,
              height: c.altura,
              backgroundColor: c.cor,
              borderRadius: 2,
              opacity,
              transform: [{ translateY }, { translateX }, { rotate }],
            }}
          />
        );
      })}

      {baloes.map((b, i) => {
        const translateY = b.valor.interpolate({
          inputRange: [0, 1],
          outputRange: [height + 120, -160],
        });
        const opacity = b.valor.interpolate({
          inputRange: [0, 0.1, 0.85, 1],
          outputRange: [0, 0.9, 0.9, 0],
        });

        return (
          <Animated.View
            key={`balao-${i}`}
            style={{
              position: 'absolute',
              left: b.esquerda * width,
              bottom: 0,
              opacity,
              transform: [{ translateY }],
            }}
          >
            <View
              style={[
                estilos.balao,
                { backgroundColor: b.cor, transform: [{ scale: b.escala }] },
              ]}
            />
            <View style={[estilos.balaoNo, { backgroundColor: b.cor }]} />
            <View style={estilos.balaoCorda} />
          </Animated.View>
        );
      })}
    </View>
  );
}

const estilos = StyleSheet.create({
  balao: {
    width: 34,
    height: 44,
    borderRadius: 17,
  },
  balaoNo: {
    width: 0,
    height: 0,
    borderLeftWidth: 5,
    borderRightWidth: 5,
    borderTopWidth: 8,
    borderLeftColor: 'transparent',
    borderRightColor: 'transparent',
    alignSelf: 'center',
    marginTop: -1,
  },
  balaoCorda: {
    width: 1,
    height: 26,
    backgroundColor: 'rgba(80,89,92,0.5)',
    alignSelf: 'center',
  },
});
