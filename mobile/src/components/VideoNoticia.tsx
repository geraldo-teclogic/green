import React, { useState } from 'react';
import { Platform, Pressable, StyleSheet, Text, useWindowDimensions } from 'react-native';
import { ResizeMode, Video } from 'expo-av';
import { useIsFocused } from '@react-navigation/native';
import { Ionicons } from '@expo/vector-icons';

export default function VideoNoticia({ uri, titulo }: { uri: string; titulo: string }) {
  const [erro, setErro] = useState(false);
  const [proporcao, setProporcao] = useState(16 / 9);
  const { height } = useWindowDimensions();
  const focado = useIsFocused();

  React.useEffect(() => {
    setErro(false);
    setProporcao(16 / 9);
  }, [uri]);

  if (!erro && focado) {
    if (Platform.OS === 'web') {
      return (
        <video
          src={uri} aria-label={`Vídeo: ${titulo}`} controls playsInline preload="metadata"
          onError={() => setErro(true)}
          style={{
            display: 'block', width: '100%', height: 'auto', maxHeight: '75vh',
            objectFit: 'contain', backgroundColor: '#151515',
          }}
        />
      );
    }
    return (
      <Video
        source={{ uri }}
        style={[estilos.quadro, { aspectRatio: proporcao, maxHeight: height * 0.75 }]}
        videoStyle={{ width: '100%', height: '100%' }}
        resizeMode={ResizeMode.CONTAIN}
        onReadyForDisplay={({ naturalSize: { width, height: altura } }) => {
          if (width > 0 && altura > 0) setProporcao(width / altura);
        }}
        accessibilityLabel={`Vídeo: ${titulo}`}
        useNativeControls shouldPlay={false} onError={() => setErro(true)}
      />
    );
  }
  return (
    <Pressable accessibilityRole="button" accessibilityLabel={`Reproduzir vídeo: ${titulo}`}
      style={estilos.quadro} onPress={() => setErro(false)}>
      <Ionicons name="play-circle-outline" size={48} color="#fff" />
      <Text style={estilos.texto}>{erro ? 'Não foi possível reproduzir. Tentar novamente' : 'Reproduzir vídeo'}</Text>
    </Pressable>
  );
}

const estilos = StyleSheet.create({
  quadro: { width: '100%', aspectRatio: 16 / 9, backgroundColor: '#151515', alignItems: 'center', justifyContent: 'center' },
  texto: { color: '#fff', textAlign: 'center' },
});
