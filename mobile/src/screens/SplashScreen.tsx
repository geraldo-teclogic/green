/**
 * GREEN CONECTA - Splash animada
 * -----------------------------------------------------------
 * Exibe a marca com animacao (escala + opacidade + elementos graficos)
 * enquanto o AuthContext restaura a sessao. Em seguida navega para
 * as Abas (se autenticado) ou para o Login.
 */
import React, { useEffect, useRef, useState } from 'react';
import { Animated, Easing, StyleSheet, Text, View } from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Ionicons } from '@expo/vector-icons';
import type { RootStackScreenProps } from '../navigation/types';
import { useAuth } from '../context/AuthContext';
import { cores, espacos, tipografia } from '../theme';

export default function SplashScreen({ navigation }: RootStackScreenProps<'Splash'>) {
  const { carregando, autenticado } = useAuth();

  const escala = useRef(new Animated.Value(0.5)).current;
  const opacidade = useRef(new Animated.Value(0)).current;
  const translaoTexto = useRef(new Animated.Value(20)).current;
  const giroAnel = useRef(new Animated.Value(0)).current;
  const [animacaoConcluida, setAnimacaoConcluida] = useState(false);

  useEffect(() => {
    Animated.parallel([
      Animated.spring(escala, {
        toValue: 1,
        useNativeDriver: true,
        tension: 70,
        friction: 8,
      }),
      Animated.timing(opacidade, {
        toValue: 1,
        duration: 900,
        easing: Easing.out(Easing.cubic),
        useNativeDriver: true,
      }),
      Animated.timing(translaoTexto, {
        toValue: 0,
        duration: 900,
        delay: 200,
        easing: Easing.out(Easing.cubic),
        useNativeDriver: true,
      }),
    ]).start();

    Animated.loop(
      Animated.timing(giroAnel, {
        toValue: 1,
        duration: 9000,
        easing: Easing.linear,
        useNativeDriver: true,
      })
    ).start();

    const timer = setTimeout(() => setAnimacaoConcluida(true), 2200);
    return () => clearTimeout(timer);
  }, [escala, opacidade, translaoTexto, giroAnel]);

  useEffect(() => {
    if (!carregando && animacaoConcluida) {
      navigation.replace(autenticado ? 'Main' : 'Login');
    }
  }, [carregando, animacaoConcluida, autenticado, navigation]);

  const rotacao = giroAnel.interpolate({
    inputRange: [0, 1],
    outputRange: ['0deg', '360deg'],
  });

  return (
    <View style={estilos.container}>
      <StatusBar style="light" />

      <Animated.View style={[estilos.anelExterno, { transform: [{ rotate: rotacao }] }]}>
        <Ionicons name="leaf" size={22} color={cores.secundaria} />
        <View style={estilos.anelPonto} />
        <View style={[estilos.anelPonto, estilos.anelPonto2]} />
      </Animated.View>

      <Animated.View
        style={[
          estilos.marca,
          { opacity: opacidade, transform: [{ scale: escala }] },
        ]}
      >
        <View style={estilos.selo}>
          <Ionicons name="leaf" size={54} color={cores.secundaria} />
        </View>

        <Animated.View style={{ transform: [{ translateY: translaoTexto }] }}>
          <Text style={estilos.nome}>GREEN</Text>
          <Text style={[estilos.nome, estilos.nomeDestaque]}>CONECTA</Text>
        </Animated.View>
      </Animated.View>

      <Animated.Text style={[estilos.slogan, { opacity: opacidade }]}>
        A rede interna que conecta a nossa gente
      </Animated.Text>

      <View style={estilos.rodape}>
        <View style={estilos.pontos}>
          {[0, 1, 2].map((i) => (
            <PontoPulsante key={i} atraso={i * 220} />
          ))}
        </View>
      </View>
    </View>
  );
}

function PontoPulsante({ atraso }: { atraso: number }) {
  const valor = useRef(new Animated.Value(0.3)).current;

  useEffect(() => {
    Animated.loop(
      Animated.sequence([
        Animated.delay(atraso),
        Animated.timing(valor, {
          toValue: 1,
          duration: 500,
          useNativeDriver: true,
        }),
        Animated.timing(valor, {
          toValue: 0.3,
          duration: 500,
          useNativeDriver: true,
        }),
      ])
    ).start();
  }, [valor, atraso]);

  return <Animated.View style={[estilos.ponto, { opacity: valor }]} />;
}

const estilos = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: cores.primaria,
    alignItems: 'center',
    justifyContent: 'center',
  },
  anelExterno: {
    position: 'absolute',
    width: 320,
    height: 320,
    borderRadius: 160,
    borderWidth: 1.5,
    borderColor: 'rgba(179,198,127,0.35)',
    alignItems: 'center',
    justifyContent: 'center',
  },
  anelPonto: {
    position: 'absolute',
    top: -6,
    width: 12,
    height: 12,
    borderRadius: 6,
    backgroundColor: cores.secundaria,
  },
  anelPonto2: {
    top: undefined,
    bottom: -6,
    backgroundColor: cores.branco,
  },
  marca: {
    alignItems: 'center',
  },
  selo: {
    width: 120,
    height: 120,
    borderRadius: 34,
    backgroundColor: cores.primariaEscura,
    borderWidth: 3,
    borderColor: cores.secundaria,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: espacos.xl,
  },
  nome: {
    color: cores.branco,
    fontSize: tipografia.tamanhos.titulo,
    fontWeight: tipografia.pesos.extraNegrito,
    letterSpacing: 8,
    textAlign: 'center',
  },
  nomeDestaque: {
    color: cores.secundariaClara,
    letterSpacing: 4,
  },
  slogan: {
    position: 'absolute',
    bottom: 120,
    color: cores.secundariaClara,
    fontSize: tipografia.tamanhos.sm,
    textAlign: 'center',
    paddingHorizontal: espacos.xl,
  },
  rodape: {
    position: 'absolute',
    bottom: 60,
  },
  pontos: {
    flexDirection: 'row',
    gap: 10,
  },
  ponto: {
    width: 9,
    height: 9,
    borderRadius: 5,
    backgroundColor: cores.secundaria,
  },
});
