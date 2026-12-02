/**
 * GREEN CONECTA - Categorias
 * Grade de categorias; ao tocar abre o feed filtrado pela categoria.
 */
import React, { useCallback, useEffect, useState } from 'react';
import { FlatList, Pressable, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Ionicons } from '@expo/vector-icons';
import type { AbaScreenProps } from '../navigation/types';
import { categoriasApi } from '../api/endpoints';
import type { Categoria } from '../types';
import HeaderTopo from '../components/HeaderTopo';
import Carregando from '../components/Carregando';
import EstadoVazio from '../components/EstadoVazio';
import { cores, espacos, raios, sombras, tipografia } from '../theme';

export default function CategoriasScreen({ navigation }: AbaScreenProps<'Categorias'>) {
  const [categorias, setCategorias] = useState<Categoria[]>([]);
  const [carregando, setCarregando] = useState(true);
  const [atualizando, setAtualizando] = useState(false);
  const [erro, setErro] = useState<string | null>(null);

  const carregar = useCallback(async (refresh = false) => {
    if (refresh) setAtualizando(true);
    else setCarregando(true);
    setErro(null);
    try {
      const dados = await categoriasApi.listar();
      setCategorias(dados);
    } catch (e) {
      setErro(e instanceof Error ? e.message : 'Erro ao carregar as categorias.');
    } finally {
      setCarregando(false);
      setAtualizando(false);
    }
  }, []);

  useEffect(() => {
    void carregar();
  }, [carregar]);

  if (carregando) {
    return (
      <View style={estilos.container}>
        <StatusBar style="light" />
        <HeaderTopo titulo="Categorias" subtitulo="Explore por assunto" />
        <Carregando telaCheia texto="Carregando categorias..." />
      </View>
    );
  }

  return (
    <View style={estilos.container}>
      <StatusBar style="light" />
      <HeaderTopo titulo="Categorias" subtitulo="Explore por assunto" />

      {erro && categorias.length === 0 ? (
        <EstadoVazio
          icone="cloud-offline-outline"
          titulo="Nao foi possivel carregar"
          subtitulo={erro}
          textoAcao="Tentar novamente"
          onAcao={() => void carregar()}
        />
      ) : (
        <FlatList
          data={categorias}
          keyExtractor={(item) => String(item.id)}
          numColumns={2}
          columnWrapperStyle={estilos.linha}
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
              icone="grid-outline"
              titulo="Nenhuma categoria"
              subtitulo="As categorias aparecerao aqui."
            />
          }
          renderItem={({ item }) => {
            const cor = item.cor ?? cores.primaria;
            const icone = (item.icone ?? 'pricetag-outline') as keyof typeof Ionicons.glyphMap;
            return (
              <Pressable
                style={({ pressed }) => [estilos.cartao, pressed ? estilos.pressionado : null]}
                onPress={() =>
                  navigation.navigate('Inicio', {
                    categoriaId: item.id,
                    categoriaNome: item.nome ?? undefined,
                  })
                }
                accessibilityRole="button"
              >
                <View style={[estilos.iconeCirculo, { backgroundColor: `${cor}22` }]}>
                  <Ionicons name={icone} size={26} color={cor} />
                </View>
                <Text style={estilos.nome} numberOfLines={2}>
                  {item.nome}
                </Text>
                <View style={estilos.rodapeCartao}>
                  <Text style={estilos.total}>
                    {item.total ?? 0} publicacao{(item.total ?? 0) === 1 ? '' : 'es'}
                  </Text>
                  <Ionicons name="arrow-forward" size={16} color={cores.cinzaMedio} />
                </View>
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
  lista: {
    padding: espacos.lg,
    paddingBottom: espacos.xxl,
    gap: espacos.md,
  },
  linha: {
    gap: espacos.md,
  },
  cartao: {
    flex: 1,
    backgroundColor: cores.branco,
    borderRadius: raios.lg,
    padding: espacos.lg,
    ...sombras.suave,
  },
  pressionado: {
    opacity: 0.9,
    transform: [{ scale: 0.98 }],
  },
  iconeCirculo: {
    width: 52,
    height: 52,
    borderRadius: 26,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: espacos.md,
  },
  nome: {
    fontSize: tipografia.tamanhos.md,
    fontWeight: tipografia.pesos.negrito,
    color: cores.texto,
    minHeight: 40,
  },
  rodapeCartao: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginTop: espacos.sm,
  },
  total: {
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
  },
});
