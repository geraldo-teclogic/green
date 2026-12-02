/**
 * GREEN CONECTA - Avatar (foto do funcionario ou iniciais)
 */
import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { Image } from 'expo-image';
import { cores, tipografia } from '../theme';

interface AvatarProps {
  uri?: string | null;
  nome?: string | null;
  tamanho?: number;
  mostrarBorda?: boolean;
}

function iniciais(nome?: string | null): string {
  if (!nome) return '?';
  const partes = nome.trim().split(/\s+/).filter(Boolean);
  if (partes.length === 0) return '?';
  if (partes.length === 1) return partes[0].slice(0, 2).toUpperCase();
  return (partes[0][0] + partes[partes.length - 1][0]).toUpperCase();
}

export default function Avatar({
  uri,
  nome,
  tamanho = 44,
  mostrarBorda = false,
}: AvatarProps) {
  const raio = tamanho / 2;

  if (uri) {
    return (
      <Image
        source={{ uri }}
        style={[
          {
            width: tamanho,
            height: tamanho,
            borderRadius: raio,
            backgroundColor: cores.cinzaClaro,
          },
          mostrarBorda && {
            borderWidth: 2,
            borderColor: cores.branco,
          },
        ]}
        contentFit="cover"
        transition={200}
        cachePolicy="memory-disk"
      />
    );
  }

  return (
    <View
      style={[
        estilos.iniciais,
        { width: tamanho, height: tamanho, borderRadius: raio },
        mostrarBorda && { borderWidth: 2, borderColor: cores.branco },
      ]}
    >
      <Text style={[estilos.texto, { fontSize: tamanho * 0.38 }]}>
        {iniciais(nome)}
      </Text>
    </View>
  );
}

const estilos = StyleSheet.create({
  iniciais: {
    backgroundColor: cores.secundaria,
    alignItems: 'center',
    justifyContent: 'center',
  },
  texto: {
    color: cores.primariaEscura,
    fontWeight: tipografia.pesos.negrito,
  },
});
