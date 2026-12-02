/**
 * GREEN CONECTA - Badge de categoria
 */
import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { cores, raios, tipografia } from '../theme';

interface BadgeCategoriaProps {
  nome?: string | null;
  cor?: string | null;
  icone?: string | null;
  pequeno?: boolean;
}

export default function BadgeCategoria({
  nome,
  cor,
  icone,
  pequeno = false,
}: BadgeCategoriaProps) {
  if (!nome) return null;

  const corFinal = cor ?? cores.primaria;
  const iconeFinal = (icone ?? 'pricetag-outline') as keyof typeof Ionicons.glyphMap;

  return (
    <View
      style={[
        estilos.badge,
        { backgroundColor: `${corFinal}22`, borderColor: `${corFinal}55` },
        pequeno && estilos.pequeno,
      ]}
    >
      <Ionicons name={iconeFinal} size={pequeno ? 11 : 13} color={corFinal} />
      <Text
        style={[estilos.texto, { color: corFinal }, pequeno && estilos.textoPequeno]}
        numberOfLines={1}
      >
        {nome}
      </Text>
    </View>
  );
}

const estilos = StyleSheet.create({
  badge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: raios.pilula,
    borderWidth: 1,
    alignSelf: 'flex-start',
  },
  pequeno: {
    paddingHorizontal: 8,
    paddingVertical: 2,
  },
  texto: {
    fontSize: tipografia.tamanhos.sm,
    fontWeight: tipografia.pesos.semibold,
  },
  textoPequeno: {
    fontSize: tipografia.tamanhos.xs,
  },
});
