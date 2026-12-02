/**
 * GREEN CONECTA - Marca / logo placeholder
 * -----------------------------------------------------------
 * Nao ha arquivo PNG oficial no projeto; esta e uma representacao
 * elegante da marca (folha + nome). Para usar o PNG oficial, substitua
 * o conteudo deste componente por um <Image source={require('../../assets/logo.png')} />.
 */
import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { cores, raios, tipografia } from '../theme';

interface LogoProps {
  /** Tamanho do selo (quadrado) com a folha. */
  tamanho?: number;
  /** true => textos em cor da marca (para fundos claros). */
  escuro?: boolean;
  /** Exibe o nome GREEN CONECTA ao lado/abaixo do selo. */
  mostrarNome?: boolean;
  /** Empilha o nome abaixo do selo. */
  empilhado?: boolean;
}

export function LogoSelo({ tamanho = 96 }: { tamanho?: number }) {
  return (
    <View
      style={[
        estilos.selo,
        {
          width: tamanho,
          height: tamanho,
          borderRadius: tamanho * 0.28,
        },
      ]}
    >
      <Ionicons name="leaf" size={tamanho * 0.55} color={cores.secundaria} />
    </View>
  );
}

export function NomeMarca({ escuro = false }: { escuro?: boolean }) {
  const corPrincipal = escuro ? cores.primaria : cores.branco;
  const corSecundaria = escuro ? cores.primariaClara : cores.secundariaClara;
  return (
    <View style={estilos.nomeContainer}>
      <Text style={[estilos.nomeLinha, { color: corPrincipal }]}>GREEN</Text>
      <Text style={[estilos.nomeLinha, estilos.nomeDestaque, { color: corSecundaria }]}>
        CONECTA
      </Text>
    </View>
  );
}

export default function Logo({
  tamanho = 96,
  escuro = false,
  mostrarNome = true,
  empilhado = true,
}: LogoProps) {
  return (
    <View style={[estilos.container, empilhado ? estilos.empilhado : estilos.linha]}>
      <LogoSelo tamanho={tamanho} />
      {mostrarNome && <NomeMarca escuro={escuro} />}
    </View>
  );
}

const estilos = StyleSheet.create({
  container: {
    alignItems: 'center',
    justifyContent: 'center',
  },
  empilhado: {
    flexDirection: 'column',
  },
  linha: {
    flexDirection: 'row',
    gap: 12,
  },
  selo: {
    backgroundColor: cores.primaria,
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 2,
    borderColor: cores.secundaria,
  },
  nomeContainer: {
    alignItems: 'center',
    marginTop: 14,
  },
  nomeLinha: {
    fontSize: tipografia.tamanhos.xxl,
    fontWeight: tipografia.pesos.extraNegrito,
    letterSpacing: 4,
    lineHeight: 30,
  },
  nomeDestaque: {
    letterSpacing: 2,
  },
});
