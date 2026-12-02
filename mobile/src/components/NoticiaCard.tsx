/**
 * GREEN CONECTA - Card de noticia (estilo Instagram)
 */
import React, { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import type { Noticia } from '../types';
import { cores, espacos, raios, sombras, tipografia } from '../theme';
import BadgeCategoria from './BadgeCategoria';
import BotaoCurtir from './BotaoCurtir';
import ImagemAmpliada from './ImagemAmpliada';
import VideoNoticia from './VideoNoticia';

interface NoticiaCardProps {
  noticia: Noticia;
  onAbrir: () => void;
  onCurtir: () => void;
  curtidaEmAndamento?: boolean;
  onComentar: () => void;
  onCompartilhar: () => void;
}

export default function NoticiaCard({
  noticia,
  onAbrir,
  onCurtir,
  curtidaEmAndamento = false,
  onComentar,
  onCompartilhar,
}: NoticiaCardProps) {
  const autor = noticia.autor?.nome ?? 'Green Conecta';
  const setor = noticia.autor?.setor ?? null;
  const [proporcao, setProporcao] = useState(16 / 9);
  const [ampliada, setAmpliada] = useState(false);

  return (
    <View style={estilos.card}>
      {noticia.video_capa ? (
        <VideoNoticia key={noticia.video_capa} uri={noticia.video_capa} titulo={noticia.titulo} />
      ) : (
      <Pressable
        onPress={noticia.imagem_capa ? () => setAmpliada(true) : onAbrir}
        accessibilityRole="button"
        accessibilityLabel={`${noticia.imagem_capa ? 'Ampliar imagem' : 'Abrir noticia'}: ${noticia.titulo}`}
      >
        {noticia.imagem_capa ? (
          <Image
            source={{ uri: noticia.imagem_capa }}
            style={[estilos.capa, { aspectRatio: proporcao }]}
            contentFit="contain"
            onLoad={({ source }) => {
              if (source.width > 0 && source.height > 0) {
                setProporcao(source.width / source.height);
              }
            }}
            transition={250}
            cachePolicy="memory-disk"
          />
        ) : (
          <View style={[estilos.capa, estilos.capaPlaceholder]}>
            <Ionicons name="leaf" size={44} color={cores.secundaria} />
          </View>
        )}

        {noticia.destaque ? (
          <View style={estilos.seloDestaque}>
            <Ionicons name="star" size={12} color={cores.branco} />
            <Text style={estilos.textoDestaque}>Destaque</Text>
          </View>
        ) : null}
      </Pressable>
      )}
      {ampliada && noticia.imagem_capa ? (
        <ImagemAmpliada
          uri={noticia.imagem_capa}
          titulo={noticia.titulo}
          proporcao={proporcao}
          onFechar={() => setAmpliada(false)}
        />
      ) : null}

      <View style={estilos.corpo}>
        <BadgeCategoria
          nome={noticia.categoria?.nome}
          cor={noticia.categoria?.cor}
          icone={noticia.categoria?.icone}
          pequeno
        />

        <Pressable onPress={onAbrir} accessibilityRole="button">
          <Text style={estilos.titulo} numberOfLines={2}>
            {noticia.titulo}
          </Text>
          {noticia.resumo ? (
            <Text style={estilos.resumo} numberOfLines={2}>
              {noticia.resumo}
            </Text>
          ) : null}
        </Pressable>

        <View style={estilos.meta}>
          <Ionicons name="person-circle-outline" size={15} color={cores.cinzaMedio} />
          <Text style={estilos.metaTexto} numberOfLines={1}>
            {autor}
            {setor ? ` • ${setor}` : ''}
          </Text>
          <Text style={estilos.metaData}>{noticia.data_formatada ?? ''}</Text>
        </View>

        <View style={estilos.acoes}>
          <BotaoCurtir
            curtido={noticia.curtido}
            total={noticia.total_likes}
            onPress={onCurtir}
            desabilitado={!noticia.permitir_like || curtidaEmAndamento}
          />

          <Pressable
            onPress={onComentar}
            style={estilos.acao}
            accessibilityRole="button"
            accessibilityLabel="Comentarios"
          >
            <Ionicons name="chatbubble-outline" size={20} color={cores.cinzaEscuro} />
            <Text style={estilos.acaoTexto}>{noticia.total_comentarios}</Text>
          </Pressable>

          <Pressable
            onPress={onCompartilhar}
            style={estilos.acao}
            accessibilityRole="button"
            accessibilityLabel="Compartilhar"
          >
            <Ionicons name="share-social-outline" size={20} color={cores.cinzaEscuro} />
          </Pressable>

          <View style={estilos.espaco} />

          <View style={estilos.visualizacoes}>
            <Ionicons name="eye-outline" size={15} color={cores.cinzaMedio} />
            <Text style={estilos.metaData}>{noticia.visualizacoes}</Text>
          </View>
        </View>
      </View>
    </View>
  );
}

const estilos = StyleSheet.create({
  card: {
    backgroundColor: cores.fundoCard,
    borderRadius: raios.lg,
    marginHorizontal: espacos.lg,
    marginBottom: espacos.lg,
    overflow: 'hidden',
    ...sombras.suave,
  },
  capa: {
    width: '100%',
    aspectRatio: 16 / 9,
    backgroundColor: cores.cinzaClaro,
  },
  capaPlaceholder: {
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: cores.primariaEscura,
  },
  seloDestaque: {
    position: 'absolute',
    top: espacos.md,
    left: espacos.md,
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: cores.alerta,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: raios.pilula,
  },
  textoDestaque: {
    color: cores.branco,
    fontSize: tipografia.tamanhos.xs,
    fontWeight: tipografia.pesos.negrito,
  },
  corpo: {
    padding: espacos.lg,
  },
  titulo: {
    marginTop: espacos.sm,
    fontSize: tipografia.tamanhos.lg,
    fontWeight: tipografia.pesos.negrito,
    color: cores.texto,
    lineHeight: 23,
  },
  resumo: {
    marginTop: 6,
    fontSize: tipografia.tamanhos.sm,
    color: cores.cinzaEscuro,
    lineHeight: 20,
  },
  meta: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    marginTop: espacos.md,
  },
  metaTexto: {
    flex: 1,
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
  },
  metaData: {
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
  },
  acoes: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: espacos.lg,
    marginTop: espacos.md,
    paddingTop: espacos.md,
    borderTopWidth: 1,
    borderTopColor: cores.borda,
  },
  acao: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingVertical: 6,
  },
  acaoTexto: {
    fontSize: tipografia.tamanhos.sm,
    fontWeight: tipografia.pesos.semibold,
    color: cores.cinzaEscuro,
  },
  espaco: {
    flex: 1,
  },
  visualizacoes: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
});
