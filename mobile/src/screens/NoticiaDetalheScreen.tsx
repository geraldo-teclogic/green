/**
 * GREEN CONECTA - Detalhe da noticia
 * -----------------------------------------------------------
 * Renderiza o conteudo completo (HTML convertido em texto formatado),
 * galeria de midias, curtir, comentar e compartilhar.
 */
import React, { useCallback, useEffect, useRef, useState } from 'react';
import VideoNoticia from '../components/VideoNoticia';
import {
  Pressable,
  ScrollView,
  Share,
  StyleSheet,
  Text,
  useWindowDimensions,
  View,
} from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Image } from 'expo-image';
import { Ionicons } from '@expo/vector-icons';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import type { RootStackScreenProps } from '../navigation/types';
import { noticiasApi } from '../api/endpoints';
import type { Noticia } from '../types';
import { useToast } from '../context/ToastContext';
import HeaderTopo from '../components/HeaderTopo';
import BadgeCategoria from '../components/BadgeCategoria';
import BotaoCurtir from '../components/BotaoCurtir';
import ConteudoFormatado from '../components/ConteudoFormatado';
import Carregando from '../components/Carregando';
import EstadoVazio from '../components/EstadoVazio';
import { cores, espacos, raios, sombras, tipografia } from '../theme';

export default function NoticiaDetalheScreen({
  navigation,
  route,
}: RootStackScreenProps<'NoticiaDetalhe'>) {
  const { id } = route.params;
  const insets = useSafeAreaInsets();
  const toast = useToast();
  const { width } = useWindowDimensions();

  const [noticia, setNoticia] = useState<Noticia | null>(null);
  const [carregando, setCarregando] = useState(true);
  const [erro, setErro] = useState<string | null>(null);
  const [curtidaEmAndamento, setCurtidaEmAndamento] = useState(false);
  const curtidaEmAndamentoRef = useRef(false);

  const carregar = useCallback(async () => {
    setCarregando(true);
    setErro(null);
    try {
      const dados = await noticiasApi.detalhe(id);
      setNoticia(dados);
    } catch (e) {
      setErro(e instanceof Error ? e.message : 'Erro ao carregar a publicacao.');
    } finally {
      setCarregando(false);
    }
  }, [id]);

  useEffect(() => {
    void carregar();
  }, [carregar]);

  const alternarCurtida = useCallback(async () => {
    if (!noticia || curtidaEmAndamentoRef.current) return;
    curtidaEmAndamentoRef.current = true;
    setCurtidaEmAndamento(true);

    const novo = !noticia.curtido;
    const anterior = { curtido: noticia.curtido, total_likes: noticia.total_likes };
    setNoticia({
      ...noticia,
      curtido: novo,
      total_likes: Math.max(0, noticia.total_likes + (novo ? 1 : -1)),
    });

    try {
      const resultado = novo
        ? await noticiasApi.curtir(noticia.id)
        : await noticiasApi.descurtir(noticia.id);
      setNoticia((atual) =>
        atual ? { ...atual, curtido: resultado.curtido, total_likes: resultado.total_likes } : atual
      );
    } catch (e) {
      setNoticia((atual) =>
        atual ? { ...atual, curtido: anterior.curtido, total_likes: anterior.total_likes } : atual
      );
      toast.erro(e instanceof Error ? e.message : 'Nao foi possivel curtir.');
    } finally {
      curtidaEmAndamentoRef.current = false;
      setCurtidaEmAndamento(false);
    }
  }, [noticia, toast]);

  const compartilhar = useCallback(async () => {
    if (!noticia) return;
    try {
      await Share.share({
        title: noticia.titulo,
        message: `${noticia.titulo}\n\n${noticia.resumo ?? ''}\n\nCompartilhado pelo app Green Conecta.`,
      });
    } catch {
      // cancelado
    }
  }, [noticia]);

  if (carregando) {
    return (
      <View style={estilos.container}>
        <StatusBar style="light" />
        <HeaderTopo titulo="Publicacao" onVoltar={() => navigation.goBack()} />
        <Carregando telaCheia texto="Carregando publicacao..." />
      </View>
    );
  }

  if (erro || !noticia) {
    return (
      <View style={estilos.container}>
        <StatusBar style="light" />
        <HeaderTopo titulo="Publicacao" onVoltar={() => navigation.goBack()} />
        <EstadoVazio
          icone="cloud-offline-outline"
          titulo="Nao foi possivel abrir"
          subtitulo={erro ?? 'Publicacao indisponivel.'}
          textoAcao="Tentar novamente"
          onAcao={() => void carregar()}
        />
      </View>
    );
  }

  const midias = (noticia.midias ?? []).filter((m) => m.tipo === 'imagem' || m.tipo === 'video');

  return (
    <View style={estilos.container}>
      <StatusBar style="light" />
      <HeaderTopo
        titulo={noticia.categoria?.nome ?? 'Publicacao'}
        onVoltar={() => navigation.goBack()}
        acaoDireita={
          <Pressable onPress={() => void compartilhar()} hitSlop={10} accessibilityRole="button">
            <Ionicons name="share-social-outline" size={22} color={cores.branco} />
          </Pressable>
        }
      />

      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={[estilos.scroll, { paddingBottom: 120 }]}
      >
        {noticia.video_capa ? (
          <VideoNoticia uri={noticia.video_capa} titulo={noticia.titulo} />
        ) : noticia.imagem_capa ? (
          <Image
            source={{ uri: noticia.imagem_capa }}
            style={estilos.capa}
            contentFit="cover"
            transition={250}
            cachePolicy="memory-disk"
          />
        ) : null}

        <View style={estilos.corpo}>
          <BadgeCategoria
            nome={noticia.categoria?.nome}
            cor={noticia.categoria?.cor}
            icone={noticia.categoria?.icone}
          />

          <Text style={estilos.titulo}>{noticia.titulo}</Text>

          <View style={estilos.meta}>
            <Ionicons name="person-circle-outline" size={18} color={cores.cinzaMedio} />
            <Text style={estilos.metaTexto}>
              {noticia.autor?.nome ?? 'Green Conecta'}
              {noticia.autor?.setor ? ` • ${noticia.autor.setor}` : ''}
            </Text>
          </View>

          <View style={estilos.meta}>
            <Ionicons name="time-outline" size={16} color={cores.cinzaMedio} />
            <Text style={estilos.metaTexto}>{noticia.data_formatada ?? ''}</Text>
            <View style={estilos.separador} />
            <Ionicons name="eye-outline" size={16} color={cores.cinzaMedio} />
            <Text style={estilos.metaTexto}>{noticia.visualizacoes}</Text>
          </View>

          <View style={estilos.divisor} />

          <ConteudoFormatado html={noticia.conteudo} />

          {midias.length > 0 ? (
            <View style={estilos.galeria}>
              <Text style={estilos.tituloGaleria}>Galeria</Text>
              <ScrollView
                horizontal
                showsHorizontalScrollIndicator={false}
                contentContainerStyle={estilos.galeriaConteudo}
              >
                {midias.map((midia, indice) => midia.tipo === 'video' ? (
                  <View key={`midia-${indice}`} style={{ width: width * 0.7 }}>
                    <VideoNoticia uri={midia.url} titulo={noticia.titulo} />
                  </View>
                ) : (
                  <Image
                    key={`midia-${indice}`}
                    source={{ uri: midia.url }}
                    style={[estilos.midia, { width: width * 0.7 }]}
                    contentFit="cover"
                    transition={200}
                    cachePolicy="memory-disk"
                  />
                ))}
              </ScrollView>
            </View>
          ) : null}
        </View>
      </ScrollView>

      <View style={[estilos.barraAcoes, { paddingBottom: insets.bottom + espacos.sm }]}>
        <BotaoCurtir
          curtido={noticia.curtido}
          total={noticia.total_likes}
          onPress={() => void alternarCurtida()}
          desabilitado={!noticia.permitir_like || curtidaEmAndamento}
        />

        <Pressable
          style={estilos.acaoComentario}
          onPress={() =>
            navigation.navigate('Comentarios', {
              noticiaId: noticia.id,
              titulo: noticia.titulo,
              totalComentarios: noticia.total_comentarios,
            })
          }
          accessibilityRole="button"
          disabled={!noticia.permitir_comentarios}
        >
          <Ionicons
            name="chatbubble-outline"
            size={22}
            color={noticia.permitir_comentarios ? cores.cinzaEscuro : cores.cinza}
          />
          <Text style={estilos.acaoComentarioTexto}>
            {noticia.total_comentarios} comentario(s)
          </Text>
        </Pressable>

        <View style={estilos.espaco} />

        <Pressable onPress={() => void compartilhar()} hitSlop={10} accessibilityRole="button">
          <Ionicons name="share-social-outline" size={24} color={cores.cinzaEscuro} />
        </Pressable>
      </View>
    </View>
  );
}

const estilos = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: cores.fundoSuave,
  },
  scroll: {
    paddingBottom: espacos.xl,
  },
  capa: {
    width: '100%',
    aspectRatio: 16 / 9,
    backgroundColor: cores.cinzaClaro,
  },
  corpo: {
    padding: espacos.lg,
  },
  titulo: {
    marginTop: espacos.md,
    fontSize: tipografia.tamanhos.xxl - 2,
    fontWeight: tipografia.pesos.extraNegrito,
    color: cores.texto,
    lineHeight: 32,
  },
  meta: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    marginTop: espacos.sm,
  },
  metaTexto: {
    fontSize: tipografia.tamanhos.sm,
    color: cores.cinzaMedio,
  },
  separador: {
    width: 1,
    height: 14,
    backgroundColor: cores.borda,
    marginHorizontal: 4,
  },
  divisor: {
    height: 1,
    backgroundColor: cores.borda,
    marginVertical: espacos.lg,
  },
  galeria: {
    marginTop: espacos.sm,
  },
  tituloGaleria: {
    fontSize: tipografia.tamanhos.lg,
    fontWeight: tipografia.pesos.negrito,
    color: cores.texto,
    marginBottom: espacos.md,
  },
  galeriaConteudo: {
    gap: espacos.md,
  },
  midia: {
    aspectRatio: 1,
    borderRadius: raios.lg,
    backgroundColor: cores.cinzaClaro,
  },
  barraAcoes: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: espacos.lg,
    paddingTop: espacos.md,
    paddingHorizontal: espacos.lg,
    backgroundColor: cores.branco,
    borderTopWidth: 1,
    borderTopColor: cores.borda,
    ...sombras.media,
  },
  acaoComentario: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  acaoComentarioTexto: {
    fontSize: tipografia.tamanhos.sm,
    fontWeight: tipografia.pesos.semibold,
    color: cores.cinzaEscuro,
  },
  espaco: {
    flex: 1,
  },
});
