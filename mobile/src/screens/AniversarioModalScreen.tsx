/**
 * GREEN CONECTA - Tela especial de aniversario
 * -----------------------------------------------------------
 * Exibida como modal (transparentModal). Ao abrir, registra a
 * exibicao (POST /aniversarios/registrar-exibicao) garantindo que
 * apareca no maximo uma vez por ano.
 */
import React, { useEffect, useRef, useState } from 'react';
import { Animated, Easing, Pressable, StyleSheet, Text, View } from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Ionicons } from '@expo/vector-icons';
import type { RootStackScreenProps } from '../navigation/types';
import { aniversariosApi } from '../api/endpoints';
import { useAuth } from '../context/AuthContext';
import Confetes from '../components/Confetes';
import Avatar from '../components/Avatar';
import { LogoSelo } from '../components/Logo';
import { cores, espacos, raios, sombras, tipografia } from '../theme';

const MENSAGEM =
  'Em nome de toda a familia Green, desejamos um feliz aniversario! ' +
  'Que este novo ciclo seja repleto de saude, conquistas e momentos especiais. ' +
  'Obrigado por fazer parte da nossa historia.';

export default function AniversarioModalScreen({
  navigation,
  route,
}: RootStackScreenProps<'AniversarioModal'>) {
  const { usuario } = useAuth();
  const nome = route.params?.nome ?? usuario?.nome ?? 'Colega';
  const avatar = route.params?.avatar ?? usuario?.avatar ?? null;
  const primeiroNome = nome.split(' ')[0];

  const escala = useRef(new Animated.Value(0.85)).current;
  const opacidade = useRef(new Animated.Value(0)).current;
  const pulso = useRef(new Animated.Value(1)).current;
  const [registrado, setRegistrado] = useState(false);

  useEffect(() => {
    Animated.parallel([
      Animated.spring(escala, {
        toValue: 1,
        useNativeDriver: true,
        tension: 60,
        friction: 9,
      }),
      Animated.timing(opacidade, {
        toValue: 1,
        duration: 500,
        useNativeDriver: true,
      }),
    ]).start();

    Animated.loop(
      Animated.sequence([
        Animated.timing(pulso, {
          toValue: 1.06,
          duration: 900,
          easing: Easing.inOut(Easing.quad),
          useNativeDriver: true,
        }),
        Animated.timing(pulso, {
          toValue: 1,
          duration: 900,
          easing: Easing.inOut(Easing.quad),
          useNativeDriver: true,
        }),
      ])
    ).start();

    aniversariosApi
      .registrarExibicao()
      .then(() => setRegistrado(true))
      .catch(() => undefined);
  }, [escala, opacidade, pulso]);

  return (
    <View style={estilos.fundo}>
      <StatusBar style="light" />
      <View style={estilos.sobreposicao} />
      <Confetes ativo />

      <Animated.View
        style={[estilos.cartao, { opacity: opacidade, transform: [{ scale: escala }] }]}
      >
        <View style={estilos.marcaContainer}>
          <LogoSelo tamanho={64} />
        </View>

        <Animated.View style={{ transform: [{ scale: pulso }] }}>
          <Ionicons name="gift" size={40} color={cores.alerta} />
        </Animated.View>

        <Text style={estilos.titulo}>Hoje e um dia especial!</Text>
        <Text style={estilos.subtitulo}>Feliz aniversario!</Text>

        <View style={estilos.avatarContainer}>
          <Avatar uri={avatar} nome={nome} tamanho={84} mostrarBorda />
        </View>

        <Text style={estilos.nome}>{primeiroNome}</Text>
        <Text style={estilos.nomeCompleto} numberOfLines={2}>
          {nome}
        </Text>

        <Text style={estilos.mensagem}>{MENSAGEM}</Text>

        <View style={estilos.confetesEmoji}>
          <Text style={estilos.emoji}>🎉</Text>
          <Text style={estilos.emoji}>🎂</Text>
          <Text style={estilos.emoji}>🎈</Text>
          <Text style={estilos.emoji}>🥳</Text>
          <Text style={estilos.emoji}>🎁</Text>
        </View>

        <Pressable
          style={({ pressed }) => [estilos.botao, pressed ? estilos.botaoPressionado : null]}
          onPress={() => navigation.goBack()}
          accessibilityRole="button"
        >
          <Ionicons name="heart" size={18} color={cores.branco} />
          <Text style={estilos.botaoTexto}>Obrigado!</Text>
        </Pressable>

        <Text style={estilos.rodape}>
          {registrado
            ? 'Equipe Green deseja a voce um otimo aniversario.'
            : 'Green Conecta • Recursos Humanos'}
        </Text>
      </Animated.View>
    </View>
  );
}

const estilos = StyleSheet.create({
  fundo: {
    flex: 1,
    backgroundColor: cores.primaria,
    alignItems: 'center',
    justifyContent: 'center',
    padding: espacos.lg,
  },
  sobreposicao: {
    ...StyleSheet.absoluteFillObject,
    backgroundColor: cores.primariaEscura,
    opacity: 0.35,
  },
  cartao: {
    width: '100%',
    maxWidth: 420,
    backgroundColor: cores.branco,
    borderRadius: raios.xl,
    padding: espacos.xl,
    alignItems: 'center',
    ...sombras.forte,
  },
  marcaContainer: {
    marginBottom: espacos.md,
  },
  titulo: {
    marginTop: espacos.md,
    fontSize: tipografia.tamanhos.xxl,
    fontWeight: tipografia.pesos.extraNegrito,
    color: cores.texto,
    textAlign: 'center',
  },
  subtitulo: {
    fontSize: tipografia.tamanhos.xl,
    fontWeight: tipografia.pesos.negrito,
    color: cores.alerta,
    textAlign: 'center',
    marginTop: 2,
  },
  avatarContainer: {
    marginTop: espacos.lg,
    padding: 4,
    borderRadius: 50,
    backgroundColor: cores.fundo,
  },
  nome: {
    marginTop: espacos.md,
    fontSize: tipografia.tamanhos.xl,
    fontWeight: tipografia.pesos.extraNegrito,
    color: cores.primaria,
    textAlign: 'center',
  },
  nomeCompleto: {
    fontSize: tipografia.tamanhos.sm,
    color: cores.cinzaMedio,
    textAlign: 'center',
    marginTop: 2,
  },
  mensagem: {
    marginTop: espacos.lg,
    fontSize: tipografia.tamanhos.sm,
    lineHeight: 21,
    color: cores.cinzaEscuro,
    textAlign: 'center',
  },
  confetesEmoji: {
    flexDirection: 'row',
    gap: 6,
    marginTop: espacos.lg,
  },
  emoji: {
    fontSize: 22,
  },
  botao: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 8,
    alignSelf: 'stretch',
    marginTop: espacos.xl,
    paddingVertical: 15,
    borderRadius: raios.lg,
    backgroundColor: cores.primaria,
  },
  botaoPressionado: {
    opacity: 0.88,
  },
  botaoTexto: {
    color: cores.branco,
    fontSize: tipografia.tamanhos.md,
    fontWeight: tipografia.pesos.negrito,
  },
  rodape: {
    marginTop: espacos.lg,
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
    textAlign: 'center',
  },
});
