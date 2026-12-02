/**
 * GREEN CONECTA - Aniversarios
 * Segmentos "Hoje" e "Este mes" com a lista de aniversariantes.
 */
import React, { useCallback, useEffect, useState } from 'react';
import { FlatList, Pressable, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Ionicons } from '@expo/vector-icons';
import type { AbaScreenProps } from '../navigation/types';
import { aniversariosApi } from '../api/endpoints';
import type { Aniversariante } from '../types';
import HeaderTopo from '../components/HeaderTopo';
import Avatar from '../components/Avatar';
import Carregando from '../components/Carregando';
import EstadoVazio from '../components/EstadoVazio';
import { cores, espacos, raios, sombras, tipografia } from '../theme';

type Segmento = 'hoje' | 'mes';

const MESES = [
  'janeiro', 'fevereiro', 'marco', 'abril', 'maio', 'junho',
  'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro',
];

export default function AniversariosScreen({ navigation }: AbaScreenProps<'Aniversarios'>) {
  const [segmento, setSegmento] = useState<Segmento>('hoje');
  const [lista, setLista] = useState<Aniversariante[]>([]);
  const [carregando, setCarregando] = useState(true);
  const [atualizando, setAtualizando] = useState(false);
  const [erro, setErro] = useState<string | null>(null);

  const carregar = useCallback(
    async (seg: Segmento, refresh = false) => {
      if (refresh) setAtualizando(true);
      else setCarregando(true);
      setErro(null);
      try {
        const dados = seg === 'hoje' ? await aniversariosApi.hoje() : await aniversariosApi.mes();
        setLista(dados);
      } catch (e) {
        setErro(e instanceof Error ? e.message : 'Erro ao carregar os aniversariantes.');
      } finally {
        setCarregando(false);
        setAtualizando(false);
      }
    },
    []
  );

  useEffect(() => {
    void carregar(segmento);
  }, [segmento, carregar]);

  const mesAtual = MESES[new Date().getMonth()];

  return (
    <View style={estilos.container}>
      <StatusBar style="light" />
      <HeaderTopo
        titulo="Aniversarios"
        subtitulo={segmento === 'hoje' ? 'Festejados de hoje' : `Aniversariantes de ${mesAtual}`}
      />

      <View style={estilos.segmento}>
        <BotaoSegmento
          texto="Hoje"
          icone="today-outline"
          ativo={segmento === 'hoje'}
          onPress={() => setSegmento('hoje')}
        />
        <BotaoSegmento
          texto="Este mes"
          icone="calendar-outline"
          ativo={segmento === 'mes'}
          onPress={() => setSegmento('mes')}
        />
      </View>

      {carregando ? (
        <Carregando telaCheia texto="Carregando aniversariantes..." />
      ) : erro ? (
        <EstadoVazio
          icone="cloud-offline-outline"
          titulo="Nao foi possivel carregar"
          subtitulo={erro}
          textoAcao="Tentar novamente"
          onAcao={() => void carregar(segmento)}
        />
      ) : (
        <FlatList
          data={lista}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={estilos.lista}
          showsVerticalScrollIndicator={false}
          refreshControl={
            <RefreshControl
              refreshing={atualizando}
              onRefresh={() => void carregar(segmento, true)}
              colors={[cores.primaria]}
              tintColor={cores.primaria}
            />
          }
          ListEmptyComponent={
            <EstadoVazio
              icone="gift-outline"
              titulo={segmento === 'hoje' ? 'Nenhum aniversariante hoje' : 'Nenhum aniversariante neste mes'}
              subtitulo="Volte em breve para acompanhar as felicitacoes."
            />
          }
          renderItem={({ item }) => (
            <View style={estilos.cartao}>
              <Avatar uri={item.avatar} nome={item.nome} tamanho={54} />
              <View style={estilos.info}>
                <Text style={estilos.nome} numberOfLines={1}>
                  {item.nome}
                </Text>
                <View style={estilos.linhaDetalhe}>
                  <Ionicons name="calendar-outline" size={14} color={cores.cinzaMedio} />
                  <Text style={estilos.detalhe}>
                    {item.dia != null ? `${item.dia}` : '--'}
                    {segmento === 'mes' && item.mes != null ? `/${item.mes}` : ''}
                  </Text>
                </View>
              </View>

              {item.aniversariante_hoje ? (
                <View style={estilos.seloHoje}>
                  <Ionicons name="sparkles" size={12} color={cores.branco} />
                  <Text style={estilos.seloHojeTexto}>Hoje</Text>
                </View>
              ) : (
                <Ionicons name="gift-outline" size={20} color={cores.secundaria} />
              )}
            </View>
          )}
        />
      )}
    </View>
  );
}

function BotaoSegmento({
  texto,
  icone,
  ativo,
  onPress,
}: {
  texto: string;
  icone: keyof typeof Ionicons.glyphMap;
  ativo: boolean;
  onPress: () => void;
}) {
  return (
    <Pressable
      onPress={onPress}
      style={[estilos.segmentoBotao, ativo ? estilos.segmentoAtivo : null]}
      accessibilityRole="button"
    >
      <Ionicons name={icone} size={16} color={ativo ? cores.branco : cores.cinzaEscuro} />
      <Text style={[estilos.segmentoTexto, ativo ? estilos.segmentoTextoAtivo : null]}>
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
  segmento: {
    flexDirection: 'row',
    gap: espacos.sm,
    padding: espacos.lg,
  },
  segmentoBotao: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    gap: 6,
    paddingVertical: 12,
    borderRadius: raios.md,
    backgroundColor: cores.branco,
    borderWidth: 1.5,
    borderColor: cores.borda,
  },
  segmentoAtivo: {
    backgroundColor: cores.primaria,
    borderColor: cores.primaria,
  },
  segmentoTexto: {
    fontSize: tipografia.tamanhos.sm,
    fontWeight: tipografia.pesos.semibold,
    color: cores.cinzaEscuro,
  },
  segmentoTextoAtivo: {
    color: cores.branco,
  },
  lista: {
    paddingHorizontal: espacos.lg,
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
  info: {
    flex: 1,
  },
  nome: {
    fontSize: tipografia.tamanhos.md,
    fontWeight: tipografia.pesos.semibold,
    color: cores.texto,
  },
  linhaDetalhe: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    marginTop: 3,
  },
  detalhe: {
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
  },
  seloHoje: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: cores.alerta,
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: raios.pilula,
  },
  seloHojeTexto: {
    color: cores.branco,
    fontSize: tipografia.tamanhos.xs,
    fontWeight: tipografia.pesos.negrito,
  },
});
