/**
 * GREEN CONECTA - Feed de noticias (estilo Instagram)
 * -----------------------------------------------------------
 * Lista paginada com scroll infinito, pull-to-refresh, filtro por
 * categoria (chips), curtir com atualizacao otimista, comentar e
 * compartilhar (Share nativo).
 */
import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  AppState,
  FlatList,
  Pressable,
  RefreshControl,
  ScrollView,
  Share,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Ionicons } from '@expo/vector-icons';
import { useIsFocused } from '@react-navigation/native';
import { openBrowserAsync } from 'expo-web-browser';
import { ADMIN_URL } from '../config/env';
import type { AbaScreenProps } from '../navigation/types';
import { aniversariosApi, categoriasApi, noticiasApi } from '../api/endpoints';
import { assinarNovidades } from '../services/notifications';
import type { Categoria, Noticia } from '../types';
import { useAuth } from '../context/AuthContext';
import { useToast } from '../context/ToastContext';
import HeaderTopo from '../components/HeaderTopo';
import NoticiaCard from '../components/NoticiaCard';
import Carregando from '../components/Carregando';
import EstadoVazio from '../components/EstadoVazio';
import { cores, espacos, raios, tipografia } from '../theme';

const PER_PAGE = 10;

/** Intervalo da atualizacao automatica do feed (com o app aberto). */
const AUTO_REFRESH_MS = 30 * 1000; // 30s

export default function FeedScreen({ navigation, route }: AbaScreenProps<'Inicio'>) {
  const { usuario } = useAuth();
  const toast = useToast();

  const [noticias, setNoticias] = useState<Noticia[]>([]);
  const [categorias, setCategorias] = useState<Categoria[]>([]);
  const [categoriaSelecionada, setCategoriaSelecionada] = useState<number | null>(null);
  const [pagina, setPagina] = useState(1);
  const [totalPaginas, setTotalPaginas] = useState(1);
  const [carregandoInicial, setCarregandoInicial] = useState(true);
  const [carregandoMais, setCarregandoMais] = useState(false);
  const [atualizando, setAtualizando] = useState(false);
  const [erro, setErro] = useState<string | null>(null);
  const [curtidasEmAndamento, setCurtidasEmAndamento] = useState<Set<number>>(
    () => new Set()
  );

  const verificadoAniversario = useRef(false);
  const curtidasEmAndamentoRef = useRef<Set<number>>(new Set());
  const categoriaSelecionadaRef = useRef<number | null>(categoriaSelecionada);
  const focado = useIsFocused();

  useEffect(() => {
    categoriaSelecionadaRef.current = categoriaSelecionada;
  }, [categoriaSelecionada]);

  /* ---------------------------------------------------------------- */
  /* Carregamento de dados                                             */
  /* ---------------------------------------------------------------- */

  const carregarFeed = useCallback(
    async (paginaAlvo: number, modo: 'inicial' | 'refresh' | 'mais') => {
      if (modo === 'inicial') setCarregandoInicial(true);
      if (modo === 'refresh') setAtualizando(true);
      if (modo === 'mais') setCarregandoMais(true);
      setErro(null);

      try {
        const { noticias: lista, meta } = await noticiasApi.listar({
          page: paginaAlvo,
          per_page: PER_PAGE,
          categoria_id: categoriaSelecionada ?? undefined,
        });

        setPagina(meta?.page ?? paginaAlvo);
        setTotalPaginas(meta?.total_pages ?? 1);
        setNoticias((atual) => (modo === 'mais' ? [...atual, ...lista] : lista));
      } catch (e) {
        const msg = e instanceof Error ? e.message : 'Erro ao carregar as publicacoes.';
        setErro(msg);
        if (modo !== 'mais') toast.erro(msg);
      } finally {
        setCarregandoInicial(false);
        setAtualizando(false);
        setCarregandoMais(false);
      }
    },
    [categoriaSelecionada, toast]
  );

  useEffect(() => {
    void carregarFeed(1, 'inicial');
  }, [carregarFeed]);

  /* ---------------------------------------------------------------- */
  /* Atualizacao automatica (novas publicacoes aparecem sozinhas)      */
  /* ---------------------------------------------------------------- */

  // Uma publicação pode entrar no feed depois de outra com ID maior.
  const atualizarSilencioso = useCallback(async () => {
    if (AppState.currentState !== 'active') return;
    try {
      const categoria = categoriaSelecionadaRef.current;
      const { noticias: lista, meta } = await noticiasApi.listar({
        page: 1,
        per_page: PER_PAGE,
        categoria_id: categoria ?? undefined,
      });
      if (categoria !== categoriaSelecionadaRef.current) return;
      if (meta) setTotalPaginas(meta.total_pages);
      setNoticias((atual) => {
        const primeiraPagina = lista.map(n => curtidasEmAndamentoRef.current.has(n.id)
          ? atual.find(anterior => anterior.id === n.id) ?? n : n);
        if (!meta || meta.total_pages <= 1 || atual.length <= PER_PAGE) return primeiraPagina;
        const ids = new Set(lista.map(n => n.id));
        return [...primeiraPagina, ...atual.filter(n => !ids.has(n.id))];
      });
    } catch {
      // silencioso: nao interrompe a experiencia do usuario
    }
  }, []);

  // Atualiza periodicamente enquanto a aba estiver visivel.
  useEffect(() => {
    if (!focado) return;
    void atualizarSilencioso();
    const timer = setInterval(() => {
      void atualizarSilencioso();
    }, AUTO_REFRESH_MS);
    return () => clearInterval(timer);
  }, [focado, atualizarSilencioso]);

  // Reage a deteccao de novas publicacoes feita pelo servico de
  // notificacoes (mesmo mecanismo da notificacao push local).
  useEffect(
    () =>
      assinarNovidades(() => {
        void atualizarSilencioso();
      }),
    [atualizarSilencioso]
  );

  useEffect(() => {
    categoriasApi
      .listar()
      .then(setCategorias)
      .catch(() => undefined);
  }, []);

  // Recebe o filtro vindo da aba Categorias.
  useEffect(() => {
    const catId = route.params?.categoriaId;
    if (catId) {
      setCategoriaSelecionada(catId);
      navigation.setParams({ categoriaId: undefined, categoriaNome: undefined });
    }
  }, [route.params?.categoriaId, navigation]);

  // Verificacao de aniversario (exibe no maximo uma vez por ano).
  useEffect(() => {
    if (verificadoAniversario.current) return;
    verificadoAniversario.current = true;

    (async () => {
      try {
        const v = await aniversariosApi.verificar();
        if (v.aniversariante && !v.ja_exibido) {
          navigation.navigate('AniversarioModal', {
            nome: v.funcionario.nome,
            avatar: v.funcionario.avatar,
          });
        }
      } catch {
        // silencioso: nao bloqueia o feed
      }
    })();
  }, [navigation]);

  /* ---------------------------------------------------------------- */
  /* Acoes                                                             */
  /* ---------------------------------------------------------------- */

  const carregarMais = useCallback(() => {
    if (carregandoMais || carregandoInicial || pagina >= totalPaginas) return;
    void carregarFeed(pagina + 1, 'mais');
  }, [carregandoMais, carregandoInicial, pagina, totalPaginas, carregarFeed]);

  const alternarCurtida = useCallback(
    async (noticia: Noticia) => {
      if (curtidasEmAndamentoRef.current.has(noticia.id)) return;
      curtidasEmAndamentoRef.current.add(noticia.id);
      setCurtidasEmAndamento((atual) => new Set(atual).add(noticia.id));

      const novoCurtido = !noticia.curtido;
      const totalOtimista = Math.max(
        0,
        noticia.total_likes + (novoCurtido ? 1 : -1)
      );
      const atualizacao = (curtido: boolean, totalLikes: number) =>
        setNoticias((atual) =>
          atual.map((n) =>
            n.id === noticia.id ? { ...n, curtido, total_likes: totalLikes } : n
          )
        );

      // Atualizacao otimista.
      atualizacao(novoCurtido, totalOtimista);

      try {
        const resultado = novoCurtido
          ? await noticiasApi.curtir(noticia.id)
          : await noticiasApi.descurtir(noticia.id);
        atualizacao(resultado.curtido, resultado.total_likes);
      } catch (e) {
        atualizacao(noticia.curtido, noticia.total_likes);
        const msg = e instanceof Error ? e.message : 'Nao foi possivel curtir.';
        toast.erro(msg);
      } finally {
        curtidasEmAndamentoRef.current.delete(noticia.id);
        setCurtidasEmAndamento((atual) => {
          const proximo = new Set(atual);
          proximo.delete(noticia.id);
          return proximo;
        });
      }
    },
    [toast]
  );

  const compartilhar = useCallback(async (noticia: Noticia) => {
    try {
      await Share.share({
        title: noticia.titulo,
        message: `${noticia.titulo}\n\n${noticia.resumo ?? ''}\n\nCompartilhado pelo app Green Conecta.`,
      });
    } catch {
      // usuario cancelou
    }
  }, []);

  const abrirDetalhe = useCallback(
    (noticia: Noticia) => navigation.navigate('NoticiaDetalhe', { id: noticia.id }),
    [navigation]
  );

  const abrirComentarios = useCallback(
    (noticia: Noticia) =>
      navigation.navigate('Comentarios', {
        noticiaId: noticia.id,
        titulo: noticia.titulo,
        totalComentarios: noticia.total_comentarios,
      }),
    [navigation]
  );

  /* ---------------------------------------------------------------- */
  /* Render                                                            */
  /* ---------------------------------------------------------------- */

  const primeiroNome = (usuario?.nome ?? '').split(' ')[0];

  return (
    <View style={estilos.container}>
      <StatusBar style="light" />
      <HeaderTopo
        titulo="Green Conecta"
        subtitulo={primeiroNome ? `Ola, ${primeiroNome}!` : 'Rede interna'}
        acaoDireita={
          <>
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Atualizar feed"
            onPress={() => void carregarFeed(1, 'refresh')}
            disabled={atualizando || carregandoInicial}
            hitSlop={8}
          >
            <Ionicons name="refresh-outline" size={23} color={cores.branco} />
          </Pressable>
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Publicar pela gestão"
            onPress={() => void openBrowserAsync(`${ADMIN_URL}/noticia_form.php`)
              .catch(() => toast.erro('Não foi possível abrir o formulário da gestão.'))}
            hitSlop={8}
          >
            <Text style={{ color: cores.branco, fontWeight: '600' }}>Publicar</Text>
          </Pressable>
          </>
        }
      />

      <View style={estilos.chipsContainer}>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={estilos.chips}
        >
          <Chip
            texto="Todas"
            ativo={categoriaSelecionada === null}
            onPress={() => setCategoriaSelecionada(null)}
          />
          {categorias.map((categoria) => (
            <Chip
              key={categoria.id}
              texto={categoria.nome ?? 'Categoria'}
              cor={categoria.cor ?? cores.primaria}
              icone={(categoria.icone ?? 'pricetag-outline') as keyof typeof Ionicons.glyphMap}
              ativo={categoriaSelecionada === categoria.id}
              onPress={() => setCategoriaSelecionada(categoria.id)}
            />
          ))}
        </ScrollView>
      </View>

      {carregandoInicial && noticias.length === 0 ? (
        <Carregando telaCheia texto="Carregando publicacoes..." />
      ) : erro && noticias.length === 0 ? (
        <EstadoVazio
          icone="cloud-offline-outline"
          titulo="Nao foi possivel carregar"
          subtitulo={erro}
          textoAcao="Tentar novamente"
          onAcao={() => void carregarFeed(1, 'inicial')}
        />
      ) : (
        <FlatList
          data={noticias}
          keyExtractor={(item) => String(item.id)}
          renderItem={({ item }) => (
            <NoticiaCard
              noticia={item}
              onAbrir={() => abrirDetalhe(item)}
              onCurtir={() => void alternarCurtida(item)}
              curtidaEmAndamento={curtidasEmAndamento.has(item.id)}
              onComentar={() => abrirComentarios(item)}
              onCompartilhar={() => void compartilhar(item)}
            />
          )}
          contentContainerStyle={estilos.listaConteudo}
          showsVerticalScrollIndicator={false}
          refreshControl={
            <RefreshControl
              refreshing={atualizando}
              onRefresh={() => void carregarFeed(1, 'refresh')}
              colors={[cores.primaria]}
              tintColor={cores.primaria}
            />
          }
          onEndReached={carregarMais}
          onEndReachedThreshold={0.4}
          ListEmptyComponent={
            <EstadoVazio
              icone="newspaper-outline"
              titulo="Nenhuma publicacao por aqui"
              subtitulo="Assim que houver novidades elas aparecerao neste feed."
            />
          }
          ListFooterComponent={
            carregandoMais ? (
              <View style={estilos.rodapeLista}>
                <ActivityIndicator color={cores.primaria} />
                <Text style={estilos.textoRodapeLista}>Carregando mais...</Text>
              </View>
            ) : noticias.length > 0 && pagina >= totalPaginas ? (
              <Text style={estilos.textoRodapeLista}>Voce esta em dia.</Text>
            ) : null
          }
        />
      )}
    </View>
  );
}

interface ChipProps {
  texto: string;
  ativo: boolean;
  onPress: () => void;
  cor?: string;
  icone?: keyof typeof Ionicons.glyphMap;
}

function Chip({ texto, ativo, onPress, cor = cores.primaria, icone }: ChipProps) {
  return (
    <Pressable
      onPress={onPress}
      style={[
        estilos.chip,
        ativo ? { backgroundColor: cores.primaria, borderColor: cores.primaria } : null,
      ]}
      accessibilityRole="button"
    >
      {icone ? (
        <Ionicons name={icone} size={14} color={ativo ? cores.branco : cor} />
      ) : null}
      <Text style={[estilos.chipTexto, ativo ? estilos.chipTextoAtivo : { color: cor }]}>
        {texto}
      </Text>
    </Pressable>
  );
}

const estilos = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: cores.fundoSuave,
  },
  chipsContainer: {
    backgroundColor: cores.branco,
    paddingVertical: espacos.sm,
    borderBottomWidth: 1,
    borderBottomColor: cores.borda,
  },
  chips: {
    paddingHorizontal: espacos.lg,
    gap: espacos.sm,
  },
  chip: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingHorizontal: 14,
    paddingVertical: 8,
    borderRadius: raios.pilula,
    borderWidth: 1.5,
    borderColor: cores.borda,
    backgroundColor: cores.branco,
  },
  chipTexto: {
    fontSize: tipografia.tamanhos.sm,
    fontWeight: tipografia.pesos.semibold,
  },
  chipTextoAtivo: {
    color: cores.branco,
  },
  listaConteudo: {
    paddingTop: espacos.lg,
    paddingBottom: espacos.xxl,
  },
  rodapeLista: {
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: espacos.xl,
    gap: espacos.sm,
  },
  textoRodapeLista: {
    textAlign: 'center',
    color: cores.cinzaMedio,
    fontSize: tipografia.tamanhos.xs,
    paddingVertical: espacos.lg,
  },
});
