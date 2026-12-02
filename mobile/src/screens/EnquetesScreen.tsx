/**
 * GREEN CONECTA - Enquetes
 * -----------------------------------------------------------
 * Lista as enquetes ativas (respeitando o periodo de postagem),
 * permite selecionar a(s) opcao(oes), enviar o voto (uma unica vez
 * por enquete) e exibe os resultados parciais apos votar.
 */
import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  Pressable,
  RefreshControl,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Ionicons } from '@expo/vector-icons';
import type { AbaScreenProps } from '../navigation/types';
import { enquetesApi } from '../api/endpoints';
import type { Enquete, EnqueteOpcao } from '../types';
import { useToast } from '../context/ToastContext';
import HeaderTopo from '../components/HeaderTopo';
import Carregando from '../components/Carregando';
import EstadoVazio from '../components/EstadoVazio';
import { cores, espacos, raios, sombras, tipografia } from '../theme';

/** Formata "YYYY-MM-DD HH:MM:SS" como "dd/mm/aaaa HH:MM". */
function formatarData(valor?: string | null): string {
  if (!valor) return '';
  const d = new Date(valor.replace(' ', 'T'));
  if (isNaN(d.getTime())) return '';
  const p = (n: number) => String(n).padStart(2, '0');
  return `${p(d.getDate())}/${p(d.getMonth() + 1)}/${d.getFullYear()} ${p(d.getHours())}:${p(d.getMinutes())}`;
}

export default function EnquetesScreen(_props: AbaScreenProps<'Enquetes'>) {
  const toast = useToast();
  const [enquetes, setEnquetes] = useState<Enquete[]>([]);
  const [carregando, setCarregando] = useState(true);
  const [atualizando, setAtualizando] = useState(false);
  const [erro, setErro] = useState<string | null>(null);
  const [selecao, setSelecao] = useState<Record<number, number[]>>({});
  const [enviando, setEnviando] = useState<number | null>(null);

  const carregar = useCallback(async (refresh = false) => {
    if (refresh) setAtualizando(true);
    else setCarregando(true);
    setErro(null);
    try {
      const lista = await enquetesApi.listar();
      setEnquetes(lista);
      const inicial: Record<number, number[]> = {};
      lista.forEach((e) => {
        inicial[e.id] = e.minhas_opcoes ?? [];
      });
      setSelecao(inicial);
    } catch (e) {
      setErro(e instanceof Error ? e.message : 'Erro ao carregar as enquetes.');
    } finally {
      setCarregando(false);
      setAtualizando(false);
    }
  }, []);

  useEffect(() => {
    void carregar();
  }, [carregar]);

  const alternar = useCallback((enquete: Enquete, opcaoId: number) => {
    if (enquete.votou || enviando === enquete.id) return;
    setSelecao((prev) => {
      const atual = prev[enquete.id] ?? [];
      if (enquete.tipo === 'unica') {
        return { ...prev, [enquete.id]: [opcaoId] };
      }
      const novo = atual.includes(opcaoId)
        ? atual.filter((id) => id !== opcaoId)
        : [...atual, opcaoId];
      return { ...prev, [enquete.id]: novo };
    });
  }, [enviando]);

  const votar = useCallback(
    async (enquete: Enquete) => {
      const opcoes = selecao[enquete.id] ?? [];
      if (opcoes.length === 0) {
        toast.erro('Selecione uma opcao para votar.');
        return;
      }
      setEnviando(enquete.id);
      try {
        const atualizada = await enquetesApi.votar(enquete.id, opcoes);
        setEnquetes((prev) => prev.map((e) => (e.id === enquete.id ? atualizada : e)));
        setSelecao((prev) => ({ ...prev, [enquete.id]: atualizada.minhas_opcoes }));
        toast.sucesso('Voto registrado com sucesso!');
      } catch (e) {
        toast.erro(e instanceof Error ? e.message : 'Nao foi possivel votar.');
      } finally {
        setEnviando(null);
      }
    },
    [selecao, toast]
  );

  const renderOpcao = (enquete: Enquete, opcao: EnqueteOpcao) => {
    const selecionadas = selecao[enquete.id] ?? [];
    const selecionada = selecionadas.includes(opcao.id);
    const mostrarResultado = enquete.resultados_disponiveis;
    const percentual = opcao.percentual ?? 0;

    const icone =
      enquete.tipo === 'unica'
        ? selecionada
          ? 'radio-button-on'
          : 'radio-button-off'
        : selecionada
          ? 'checkbox'
          : 'square-outline';

    return (
      <Pressable
        key={opcao.id}
        onPress={() => alternar(enquete, opcao.id)}
        disabled={enquete.votou || mostrarResultado}
        style={({ pressed }) => [
          estilos.opcao,
          selecionada ? estilos.opcaoSelecionada : null,
          pressed ? estilos.pressionado : null,
        ]}
        accessibilityRole="button"
      >
        {mostrarResultado ? (
          <View style={estilos.barraWrap}>
            <View
              style={[
                estilos.barra,
                { width: `${Math.max(0, Math.min(100, percentual))}%` },
                selecionada ? estilos.barraSelecionada : null,
              ]}
            />
            <View style={estilos.barraConteudo}>
              <View style={estilos.barraTextoWrap}>
                {selecionada ? (
                  <Ionicons name="checkmark-circle" size={16} color={cores.branco} />
                ) : null}
                <Text style={estilos.barraTexto} numberOfLines={1}>
                  {opcao.texto}
                </Text>
              </View>
              <Text style={estilos.barraValor}>
                {opcao.votos ?? 0} · {percentual}%
              </Text>
            </View>
          </View>
        ) : (
          <>
            <Ionicons
              name={icone}
              size={20}
              color={selecionada ? cores.primaria : cores.cinzaMedio}
            />
            <Text style={[estilos.opcaoTexto, selecionada ? estilos.opcaoTextoSelecionado : null]}>
              {opcao.texto}
            </Text>
          </>
        )}
      </Pressable>
    );
  };

  const renderEnquete = ({ item }: { item: Enquete }) => {
    const podeVotar = item.status === 'ativa' && !item.votou;
    const enviandoEste = enviando === item.id;
    const semSelecao = (selecao[item.id] ?? []).length === 0;

    return (
      <View style={estilos.cartao}>
        <View style={estilos.cabecalho}>
          <View style={estilos.tipoTag}>
            <Ionicons
              name={item.tipo === 'unica' ? 'radio-button-on' : 'checkmark-done'}
              size={13}
              color={cores.primaria}
            />
            <Text style={estilos.tipoTagTexto}>
              {item.tipo === 'unica' ? 'Escolha unica' : 'Multipla escolha'}
            </Text>
          </View>
          <View style={estilos.prazoTag}>
            <Ionicons name="time-outline" size={13} color={cores.cinzaMedio} />
            <Text style={estilos.prazoTagTexto}>
              ate {formatarData(item.data_fim)}
            </Text>
          </View>
        </View>

        <Text style={estilos.titulo}>{item.titulo}</Text>
        {item.descricao ? <Text style={estilos.descricao}>{item.descricao}</Text> : null}

        <View style={estilos.opcoesWrap}>
          {item.opcoes.map((o) => renderOpcao(item, o))}
        </View>

        <View style={estilos.rodape}>
          <View style={estilos.rodapeInfo}>
            <Ionicons name="people-outline" size={15} color={cores.cinzaMedio} />
            <Text style={estilos.rodapeTexto}>
              {item.total_votos} voto{item.total_votos === 1 ? '' : 's'}
            </Text>
          </View>

          {item.votou ? (
            <View style={estilos.votouTag}>
              <Ionicons name="checkmark-circle" size={16} color={cores.sucesso} />
              <Text style={estilos.votouTexto}>Voce ja votou</Text>
            </View>
          ) : (
            <Pressable
              onPress={() => void votar(item)}
              disabled={!podeVotar || enviandoEste || semSelecao}
              style={({ pressed }) => [
                estilos.botaoVotar,
                (!podeVotar || semSelecao) ? estilos.botaoDesabilitado : null,
                pressed ? estilos.pressionado : null,
              ]}
              accessibilityRole="button"
            >
              {enviandoEste ? (
                <ActivityIndicator size="small" color={cores.branco} />
              ) : (
                <>
                  <Ionicons name="send" size={14} color={cores.branco} />
                  <Text style={estilos.botaoVotarTexto}>Votar</Text>
                </>
              )}
            </Pressable>
          )}
        </View>
      </View>
    );
  };

  return (
    <View style={estilos.container}>
      <StatusBar style="light" />
      <HeaderTopo
        titulo="Enquetes"
        subtitulo={
          enquetes.length > 0
            ? `${enquetes.length} enquete(s) ativa(s)`
            : 'Participe das decisoes'
        }
      />

      {carregando ? (
        <Carregando telaCheia texto="Carregando enquetes..." />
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
          data={enquetes}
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
              icone="bar-chart-outline"
              titulo="Nenhuma enquete ativa"
              subtitulo="Quando houver uma enquete aberta, ela aparecera aqui."
            />
          }
          renderItem={renderEnquete}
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
  lista: {
    padding: espacos.lg,
    paddingBottom: espacos.xxl,
    gap: espacos.md,
  },
  cartao: {
    backgroundColor: cores.branco,
    borderRadius: raios.lg,
    padding: espacos.md,
    ...sombras.suave,
  },
  cabecalho: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: espacos.sm,
    marginBottom: espacos.sm,
  },
  tipoTag: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: cores.secundariaClara,
    borderRadius: 20,
    paddingHorizontal: 8,
    paddingVertical: 3,
  },
  tipoTagTexto: {
    fontSize: tipografia.tamanhos.xs,
    fontWeight: tipografia.pesos.semibold,
    color: cores.primariaEscura,
  },
  prazoTag: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  prazoTagTexto: {
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
  },
  titulo: {
    fontSize: tipografia.tamanhos.md,
    fontWeight: tipografia.pesos.negrito,
    color: cores.texto,
  },
  descricao: {
    marginTop: 2,
    fontSize: tipografia.tamanhos.sm,
    color: cores.cinzaEscuro,
    lineHeight: 19,
  },
  opcoesWrap: {
    marginTop: espacos.sm,
    gap: 6,
  },
  opcao: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: espacos.sm,
    borderWidth: 1,
    borderColor: cores.borda,
    borderRadius: raios.md,
    paddingVertical: 9,
    paddingHorizontal: espacos.sm,
  },
  opcaoSelecionada: {
    borderColor: cores.primaria,
    backgroundColor: cores.fundoSuave,
  },
  opcaoTexto: {
    flex: 1,
    fontSize: tipografia.tamanhos.sm,
    color: cores.texto,
  },
  opcaoTextoSelecionado: {
    fontWeight: tipografia.pesos.semibold,
    color: cores.primariaEscura,
  },
  barraWrap: {
    flex: 1,
    height: 30,
    borderRadius: raios.sm,
    backgroundColor: cores.cinzaClaro,
    overflow: 'hidden',
    justifyContent: 'center',
  },
  barra: {
    position: 'absolute',
    left: 0,
    top: 0,
    bottom: 0,
    backgroundColor: cores.primariaClara,
  },
  barraSelecionada: {
    backgroundColor: cores.primaria,
  },
  barraConteudo: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: espacos.sm,
    gap: espacos.sm,
  },
  barraTextoWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    flexShrink: 1,
  },
  barraTexto: {
    flexShrink: 1,
    fontSize: tipografia.tamanhos.sm,
    fontWeight: tipografia.pesos.semibold,
    color: cores.preto,
  },
  barraValor: {
    fontSize: tipografia.tamanhos.xs,
    fontWeight: tipografia.pesos.semibold,
    color: cores.cinzaEscuro,
  },
  rodape: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginTop: espacos.md,
    gap: espacos.sm,
  },
  rodapeInfo: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  rodapeTexto: {
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
  },
  votouTag: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  votouTexto: {
    fontSize: tipografia.tamanhos.xs,
    fontWeight: tipografia.pesos.semibold,
    color: cores.sucesso,
  },
  botaoVotar: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: cores.primaria,
    borderRadius: raios.md,
    paddingHorizontal: espacos.md,
    paddingVertical: 8,
    minWidth: 96,
    justifyContent: 'center',
  },
  botaoDesabilitado: {
    backgroundColor: cores.cinzaMedio,
  },
  botaoVotarTexto: {
    fontSize: tipografia.tamanhos.sm,
    fontWeight: tipografia.pesos.semibold,
    color: cores.branco,
  },
  pressionado: {
    opacity: 0.85,
  },
});
