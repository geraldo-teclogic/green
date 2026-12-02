import React, { useState } from 'react';
import { Modal, Pressable, SafeAreaView, ScrollView, StyleSheet, Text, View } from 'react-native';
import { Image } from 'expo-image';

interface Props {
  uri: string;
  titulo: string;
  proporcao: number;
  onFechar: () => void;
}

export default function ImagemAmpliada({ uri, titulo, proporcao, onFechar }: Props) {
  const [zoom, setZoom] = useState(false);
  const [area, setArea] = useState({ width: 0, height: 0 });
  const largura = Math.min(area.width, area.height * proporcao) * (zoom ? 2 : 1);
  const altura = largura / proporcao;

  return (
    <Modal visible animationType="fade" onRequestClose={onFechar}>
      <SafeAreaView style={estilos.fundo}>
        <View style={estilos.barra}>
          <Pressable accessibilityRole="button" onPress={() => setZoom(!zoom)} style={estilos.botao}>
            <Text style={estilos.texto}>{zoom ? 'Ajustar à tela' : 'Ampliar 2×'}</Text>
          </Pressable>
          <Pressable accessibilityRole="button" onPress={onFechar} style={estilos.botao}>
            <Text style={estilos.texto}>Fechar</Text>
          </Pressable>
        </View>
        <View style={estilos.area} onLayout={({ nativeEvent: { layout } }) =>
          setArea({ width: layout.width, height: layout.height })
        }>
          {largura > 0 && (
            <ScrollView horizontal contentContainerStyle={estilos.centro}>
              <ScrollView
                nestedScrollEnabled
                style={{ width: Math.max(area.width, largura), height: area.height }}
                contentContainerStyle={estilos.centro}
              >
                <Image
                  source={{ uri }}
                  accessibilityLabel={titulo}
                  contentFit="contain"
                  style={{ width: largura, height: altura }}
                />
              </ScrollView>
            </ScrollView>
          )}
        </View>
      </SafeAreaView>
    </Modal>
  );
}

const estilos = StyleSheet.create({
  fundo: { flex: 1, backgroundColor: '#101010' },
  barra: { flexDirection: 'row', justifyContent: 'flex-end', paddingHorizontal: 8 },
  botao: { padding: 14 },
  texto: { color: '#fff', fontWeight: '600' },
  area: { flex: 1 },
  centro: { flexGrow: 1, justifyContent: 'center', alignItems: 'center' },
});
