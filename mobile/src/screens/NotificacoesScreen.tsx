/**
 * GREEN CONECTA - Notificacoes
 * Lista com contador de nao lidas, marcar como lida e marcar todas.
 */
import React, { useCallback, useEffect, useState } from 'react';
import { FlatList, Pressable, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Ionicons } from '@expo/vector-icons';
import type { AbaScreenProps } from '../navigation/types';
import { notificacoesApi } from '../api/endpoints';
import type { Notificacao } from '../types';
import { useToast } from '../context/ToastContext';
import HeaderTopo from '../components/HeaderTopo';
import Carregando from '../components/Carregando';
import EstadoVazio from '../components/EstadoVazio';
import { cores, espacos, raios, sombras, tipografia } from '../theme';

const ICONES_TIPO: Record<string, keyof typeof Ionicons.glyphMap> = {
  noticia: 'newspaper-outline',
  comunicado: 'megaphone-outline',
  aniversario: 'gift-outline',
  like: 'heart-outline',
  comentario: 'chatbubble-outline',
  evento: 'calendar-outline',
};

export default function NotificacoesScreen({ navigation }: AbaScreenProps<'Notificacoes'>) {
  const toast = useToast();
  const [notificacoes, setNotificacoes] = useState<Notificacao[]>([]);
  const [naoLidas, setNaoLidas] = useState(0);
  const [carregando, setCarregando] = useState(true);
  const [atualizando, setAtualizando] = useState(false);
  const [erro, setErro] = useState<string | null>(null);

  const carregar = useCallback(async (refresh = false) => {
    if (refresh) setAtualizando(true);
    else setCarregando(true);
    setErro(null);
    try {
      const { notificacoes: lista, naoLidas: total } = await notificacoesApi.listar();
      setNotificacoes(lista);
      setNaoLidas(total);
    } catch (e) {
      setErro(e instanceof Error ? e.message : 'Erro ao carregar as notificacoes.');
    } finally {
      setCarregando(false);
      setAtualizando(false);
    }
  }, []);

  useEffect(() => {
    void carregar();
  }, [carregar]);

  const abrir = useCallback(
    async (item: Notificacao) => {
      if (!item.lida) {
        setNotificacoes((atual) =>
          atual.map((n) => (n.id === item.id ? { ...n, lida: true } : n))
        );
        setNaoLidas((total) => Math.max(0, total - 1));
        try {
          await notificacoesApi.marcarLida(item.id);
        } catch {
          // mantem estado otimista
        }
      }

      if (item.noticia_id) {
        navigation.navigate('NoticiaDetalhe', { id: item.noticia_id });
      }
    },
    [navigation]
  );

  const marcarTodas = useCallback(async () => {
    if (naoLidas === 0) return;
    setNotificacoes((atual) => atual.map((n) => ({ ...n, lida: true })));
    setNaoLidas(0);
    try {
      await notificacoesApi.marcarTodas();
      toast.sucesso('Todas as notificacoes foram marcadas como lidas.');
    } catch (e) {
      toast.erro(e instanceof Error ? e.message : 'Nao foi possivel marcar todas.');
      void carregar();
    }
  }, [naoLidas, toast, carregar]);

  return (
    <View style={estilos.container}>
      <StatusBar style="light" />
      <HeaderTopo
        titulo="Notificacoes"
        subtitulo={naoLidas > 0 ? `${naoLidas} nao lida(s)` : 'Tudo em dia'}
        acaoDireita={
          <Pressable
            onPress={() => void marcarTodas()}
            hitSlop={10}
            style={estilos.acaoHeader}
            accessibilityRole="button"
            disabled={naoLidas === 0}
          >
            <Ionicons
              name="checkmark-done-outline"
              size={22}
              color={naoLidas > 0 ? cores.branco : cores.cinzaMedio}
            />
            <Text
              style={[
                estilos.acaoHeaderTexto,
                { color: naoLidas > 0 ? cores.branco : cores.cinzaMedio },
              ]}
            >
              Ler todas
            </Text>
          </Pressable>
        }
      />

      {carregando ? (
        <Carregando telaCheia texto="Carregando notificacoes..." />
      ) : erro ? (
        <EstadoVazio
          icone="cloud-offline-outline"
          titulo="Nao foi possivel carregar"
          subtitulo={erro}
          textoAcao="Tentar novamente"
          onAcao={() => void carregar()}
        />
      ) : (
        <FlatList
          data={notificacoes}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={estilos.lista}
          showsVerticalScrollIndicator={false}
          refreshControl={
            <RefreshControl
              refreshing={atualizando}
              onRefresh={() => void carregar(true)}
              colors={[cores.primaria]}
              tintColor={cores.primaria}
            />
          }
          ListEmptyComponent={
            <EstadoVazio
              icone="notifications-off-outline"
              titulo="Nenhuma notificacao"
              subtitulo="Voce sera avisado(a) quando houver novidades."
            />
          }
          renderItem={({ item }) => {
            const icone = ICONES_TIPO[item.tipo ?? ''] ?? 'notifications-outline';
            return (
              <Pressable
                onPress={() => void abrir(item)}
                style={({ pressed }) => [
                  estilos.cartao,
                  !item.lida ? estilos.cartaoNaoLida : null,
                  pressed ? estilos.pressionado : null,
                ]}
                accessibilityRole="button"
              >
                <View style={[estilos.iconeCirculo, !item.lida ? estilos.iconeNaoLida : null]}>
                  <Ionicons
                    name={icone}
                    size={20}
                    color={!item.lida ? cores.branco : cores.primaria}
                  />
                </View>

                <View style={estilos.info}>
                  <View style={estilos.linhaTitulo}>
                    <Text style={estilos.titulo} numberOfLines={1}>
                      {item.titulo ?? 'Notificacao'}
                    </Text>
                    {!item.lida ? <View style={estilos.pontoNaoLida} /> : null}
                  </View>
                  <Text style={estilos.mensagem} numberOfLines={2}>
                    {item.mensagem ?? ''}
                  </Text>
                  <Text style={estilos.data}>{item.data_formatada ?? ''}</Text>
                </View>

                {item.noticia_id ? (
                  <Ionicons name="chevron-forward" size={18} color={cores.cinzaMedio} />
                ) : null}
              </Pressable>
            );
          }}
        />
      )}
    </View>
  );
}

const estilos = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: cores.fundoSuave,
  },
  acaoHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  acaoHeaderTexto: {
    fontSize: tipografia.tamanhos.xs,
    fontWeight: tipografia.pesos.semibold,
  },
  lista: {
    padding: espacos.lg,
    paddingBottom: espacos.xxl,
    gap: espacos.md,
  },
  cartao: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: espacos.md,
    backgroundColor: cores.branco,
    borderRadius: raios.lg,
    padding: espacos.md,
    ...sombras.suave,
  },
  cartaoNaoLida: {
    borderLeftWidth: 4,
    borderLeftColor: cores.primaria,
  },
  pressionado: {
    opacity: 0.9,
  },
  iconeCirculo: {
    width: 44,
    height: 44,
    borderRadius: 22,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: cores.fundoSuave,
  },
  iconeNaoLida: {
    backgroundColor: cores.primaria,
  },
  info: {
    flex: 1,
  },
  linhaTitulo: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  titulo: {
    flexShrink: 1,
    fontSize: tipografia.tamanhos.md,
    fontWeight: tipografia.pesos.semibold,
    color: cores.texto,
  },
  pontoNaoLida: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: cores.alerta,
  },
  mensagem: {
    marginTop: 2,
    fontSize: tipografia.tamanhos.sm,
    color: cores.cinzaEscuro,
    lineHeight: 19,
  },
  data: {
    marginTop: 4,
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
  },
});
