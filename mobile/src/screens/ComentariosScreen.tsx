/**
 * GREEN CONECTA - Comentarios de uma publicacao
 * Lista, adiciona e permite excluir o proprio comentario.
 */
import React, { useCallback, useEffect, useState } from 'react';
import {
  Alert,
  FlatList,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  StyleSheet,
  Text,
  TextInput,
  View,
} from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Ionicons } from '@expo/vector-icons';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import type { RootStackScreenProps } from '../navigation/types';
import { comentariosApi } from '../api/endpoints';
import type { Comentario } from '../types';
import { useAuth } from '../context/AuthContext';
import { useToast } from '../context/ToastContext';
import HeaderTopo from '../components/HeaderTopo';
import Avatar from '../components/Avatar';
import Carregando from '../components/Carregando';
import EstadoVazio from '../components/EstadoVazio';
import { cores, espacos, raios, sombras, tipografia } from '../theme';

export default function ComentariosScreen({
  navigation,
  route,
}: RootStackScreenProps<'Comentarios'>) {
  const { noticiaId, titulo } = route.params;
  const { usuario } = useAuth();
  const toast = useToast();
  const insets = useSafeAreaInsets();

  const [comentarios, setComentarios] = useState<Comentario[]>([]);
  const [texto, setTexto] = useState('');
  const [carregando, setCarregando] = useState(true);
  const [enviando, setEnviando] = useState(false);
  const [erro, setErro] = useState<string | null>(null);

  const carregar = useCallback(async () => {
    setCarregando(true);
    setErro(null);
    try {
      const lista = await comentariosApi.listar(noticiaId);
      setComentarios(lista);
    } catch (e) {
      setErro(e instanceof Error ? e.message : 'Erro ao carregar os comentarios.');
    } finally {
      setCarregando(false);
    }
  }, [noticiaId]);

  useEffect(() => {
    void carregar();
  }, [carregar]);

  const enviar = useCallback(async () => {
    const conteudo = texto.trim();
    if (!conteudo) return;
    if (conteudo.length > 1000) {
      toast.aviso('O comentario deve ter no maximo 1000 caracteres.');
      return;
    }

    setEnviando(true);
    try {
      const novo = await comentariosApi.criar(noticiaId, conteudo);
      setComentarios((atual) => [...atual, novo]);
      setTexto('');
    } catch (e) {
      toast.erro(e instanceof Error ? e.message : 'Nao foi possivel comentar.');
    } finally {
      setEnviando(false);
    }
  }, [texto, noticiaId, toast]);

  const excluir = useCallback(
    (comentario: Comentario) => {
      Alert.alert('Excluir comentario', 'Deseja realmente excluir este comentario?', [
        { text: 'Cancelar', style: 'cancel' },
        {
          text: 'Excluir',
          style: 'destructive',
          onPress: () => {
            void (async () => {
              const anterior = comentarios;
              setComentarios((atual) => atual.filter((c) => c.id !== comentario.id));
              try {
                await comentariosApi.excluir(comentario.id);
                toast.sucesso('Comentario excluido.');
              } catch (e) {
                setComentarios(anterior);
                toast.erro(e instanceof Error ? e.message : 'Nao foi possivel excluir.');
              }
            })();
          },
        },
      ]);
    },
    [comentarios, toast]
  );

  return (
    <KeyboardAvoidingView
      style={estilos.container}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
      keyboardVerticalOffset={0}
    >
      <StatusBar style="light" />
      <HeaderTopo
        titulo="Comentarios"
        subtitulo={titulo ? `${comentarios.length} comentario(s)` : undefined}
        onVoltar={() => navigation.goBack()}
      />

      {carregando ? (
        <Carregando telaCheia texto="Carregando comentarios..." />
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
          data={comentarios}
          keyExtractor={(item) => String(item.id)}
          contentContainerStyle={estilos.lista}
          showsVerticalScrollIndicator={false}
          ListEmptyComponent={
            <EstadoVazio
              icone="chatbubble-ellipses-outline"
              titulo="Nenhum comentario ainda"
              subtitulo="Seja o primeiro a comentar esta publicacao."
            />
          }
          renderItem={({ item }) => (
            <View style={estilos.comentario}>
              <Avatar uri={item.funcionario.avatar} nome={item.funcionario.nome} tamanho={40} />
              <View style={estilos.balao}>
                <View style={estilos.cabecalhoComentario}>
                  <Text style={estilos.autor} numberOfLines={1}>
                    {item.funcionario.nome ?? 'Funcionario'}
                  </Text>
                  {item.meu ? (
                    <Pressable
                      onPress={() => excluir(item)}
                      hitSlop={10}
                      accessibilityRole="button"
                      accessibilityLabel="Excluir comentario"
                    >
                      <Ionicons name="trash-outline" size={16} color={cores.alerta} />
                    </Pressable>
                  ) : null}
                </View>
                <Text style={estilos.textoComentario}>{item.comentario}</Text>
                <Text style={estilos.data}>{item.data_formatada ?? ''}</Text>
              </View>
            </View>
          )}
        />
      )}

      <View style={[estilos.barraEnvio, { paddingBottom: insets.bottom + espacos.sm }]}>
        <Avatar uri={usuario?.avatar} nome={usuario?.nome} tamanho={36} />
        <TextInput
          style={estilos.entrada}
          value={texto}
          onChangeText={setTexto}
          placeholder="Escreva um comentario..."
          placeholderTextColor={cores.cinzaMedio}
          multiline
          maxLength={1000}
          editable={!enviando}
        />
        <Pressable
          onPress={() => void enviar()}
          disabled={enviando || texto.trim().length === 0}
          style={[
            estilos.botaoEnviar,
            enviando || texto.trim().length === 0 ? estilos.botaoEnviarInativo : null,
          ]}
          accessibilityRole="button"
          accessibilityLabel="Enviar comentario"
        >
          <Ionicons name="send" size={18} color={cores.branco} />
        </Pressable>
      </View>
    </KeyboardAvoidingView>
  );
}

const estilos = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: cores.fundoSuave,
  },
  lista: {
    padding: espacos.lg,
    paddingBottom: espacos.lg,
    gap: espacos.md,
  },
  comentario: {
    flexDirection: 'row',
    gap: espacos.md,
    alignItems: 'flex-start',
  },
  balao: {
    flex: 1,
    backgroundColor: cores.branco,
    borderRadius: raios.lg,
    padding: espacos.md,
    ...sombras.suave,
  },
  cabecalhoComentario: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: espacos.sm,
  },
  autor: {
    flex: 1,
    fontSize: tipografia.tamanhos.sm,
    fontWeight: tipografia.pesos.negrito,
    color: cores.primaria,
  },
  textoComentario: {
    marginTop: 4,
    fontSize: tipografia.tamanhos.md,
    color: cores.texto,
    lineHeight: 21,
  },
  data: {
    marginTop: 6,
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
  },
  barraEnvio: {
    flexDirection: 'row',
    alignItems: 'flex-end',
    gap: espacos.sm,
    paddingTop: espacos.sm,
    paddingHorizontal: espacos.md,
    backgroundColor: cores.branco,
    borderTopWidth: 1,
    borderTopColor: cores.borda,
  },
  entrada: {
    flex: 1,
    maxHeight: 110,
    minHeight: 42,
    backgroundColor: cores.cinzaClaro,
    borderRadius: raios.lg,
    paddingHorizontal: espacos.md,
    paddingVertical: espacos.sm,
    fontSize: tipografia.tamanhos.md,
    color: cores.texto,
  },
  botaoEnviar: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: cores.primaria,
    alignItems: 'center',
    justifyContent: 'center',
  },
  botaoEnviarInativo: {
    backgroundColor: cores.cinza,
  },
});
