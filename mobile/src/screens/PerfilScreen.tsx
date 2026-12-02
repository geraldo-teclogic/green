/**
 * GREEN CONECTA - Perfil do funcionario
 * Dados, estatisticas e sair.
 */
import React, { useCallback, useEffect, useState } from 'react';
import {
  Alert,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Ionicons } from '@expo/vector-icons';
import type { AbaScreenProps } from '../navigation/types';
import { funcionarioApi } from '../api/endpoints';
import type { PerfilData } from '../types';
import { useAuth } from '../context/AuthContext';
import HeaderTopo from '../components/HeaderTopo';
import Avatar from '../components/Avatar';
import Botao from '../components/Botao';
import Carregando from '../components/Carregando';
import EstadoVazio from '../components/EstadoVazio';
import { cores, espacos, raios, sombras, tipografia } from '../theme';

function formatarData(valor: string | null): string {
  if (!valor) return 'Nao informado';
  const soData = valor.split(' ')[0];
  const partes = soData.split('-');
  if (partes.length === 3) {
    return `${partes[2]}/${partes[1]}/${partes[0]}`;
  }
  return soData;
}

export default function PerfilScreen({ navigation }: AbaScreenProps<'Perfil'>) {
  const auth = useAuth();

  const [perfil, setPerfil] = useState<PerfilData | null>(null);
  const [carregando, setCarregando] = useState(true);
  const [erro, setErro] = useState<string | null>(null);

  const carregar = useCallback(async () => {
    setCarregando(true);
    setErro(null);
    try {
      const dados = await funcionarioApi.perfil();
      setPerfil(dados);
    } catch (e) {
      setErro(e instanceof Error ? e.message : 'Erro ao carregar o perfil.');
    } finally {
      setCarregando(false);
    }
  }, []);

  useEffect(() => {
    void carregar();
  }, [carregar]);

  const confirmarSaida = useCallback(() => {
    Alert.alert('Sair', 'Deseja realmente encerrar a sessao?', [
      { text: 'Cancelar', style: 'cancel' },
      {
        text: 'Sair',
        style: 'destructive',
        onPress: () => {
          void (async () => {
            await auth.sair();
            navigation.getParent()?.reset({
              index: 0,
              routes: [{ name: 'Login' }],
            });
          })();
        },
      },
    ]);
  }, [auth, navigation]);

  if (carregando) {
    return (
      <View style={estilos.container}>
        <StatusBar style="light" />
        <HeaderTopo titulo="Perfil" subtitulo="Minha conta" />
        <Carregando telaCheia texto="Carregando perfil..." />
      </View>
    );
  }

  if (erro || !perfil) {
    return (
      <View style={estilos.container}>
        <StatusBar style="light" />
        <HeaderTopo titulo="Perfil" subtitulo="Minha conta" />
        <EstadoVazio
          icone="cloud-offline-outline"
          titulo="Nao foi possivel carregar"
          subtitulo={erro ?? 'Perfil indisponivel.'}
          textoAcao="Tentar novamente"
          onAcao={() => void carregar()}
        />
      </View>
    );
  }

  const { funcionario, estatisticas } = perfil;

  return (
    <View style={estilos.container}>
      <StatusBar style="light" />
      <HeaderTopo titulo="Perfil" subtitulo="Minha conta" />

      <ScrollView
        contentContainerStyle={estilos.scroll}
        showsVerticalScrollIndicator={false}
      >
        <View style={estilos.cabecalhoPerfil}>
          <Avatar uri={funcionario.avatar} nome={funcionario.nome} tamanho={92} mostrarBorda />
          <Text style={estilos.nome}>{funcionario.nome ?? 'Funcionario'}</Text>
          <View style={estilos.matriculaContainer}>
            <Ionicons name="id-card-outline" size={14} color={cores.secundariaClara} />
            <Text style={estilos.matricula}>{funcionario.matricula ?? '--'}</Text>
          </View>
        </View>

        <View style={estilos.estatisticas}>
          <CartaoEstatistica
            icone="heart-outline"
            valor={estatisticas.curtidas}
            rotulo="Curtidas"
          />
          <CartaoEstatistica
            icone="chatbubble-outline"
            valor={estatisticas.comentarios}
            rotulo="Comentarios"
          />
          <CartaoEstatistica
            icone="notifications-outline"
            valor={estatisticas.notificacoes_nao_lidas ?? 0}
            rotulo="Nao lidas"
          />
        </View>

        <View style={estilos.secao}>
          <Text style={estilos.tituloSecao}>Informacoes</Text>
          <LinhaInfo
            icone="person-outline"
            rotulo="Nome completo"
            valor={funcionario.nome ?? '--'}
          />
          <LinhaInfo
            icone="card-outline"
            rotulo="Matricula"
            valor={funcionario.matricula ?? '--'}
          />
          <LinhaInfo
            icone="calendar-outline"
            rotulo="Data de nascimento"
            valor={formatarData(funcionario.data_nascimento)}
          />
        </View>

        <View style={estilos.secao}>
          <Text style={estilos.tituloSecao}>Conta</Text>
          <Botao titulo="Sair da conta" icone="log-out-outline" variante="perigo" onPress={confirmarSaida} />
        </View>

        <Text style={estilos.versao}>Green Conecta • v1.0.0</Text>
      </ScrollView>
    </View>
  );
}

function CartaoEstatistica({
  icone,
  valor,
  rotulo,
}: {
  icone: keyof typeof Ionicons.glyphMap;
  valor: number;
  rotulo: string;
}) {
  return (
    <View style={estilos.cartaoEstatistica}>
      <Ionicons name={icone} size={20} color={cores.primaria} />
      <Text style={estilos.estatisticaValor}>{valor}</Text>
      <Text style={estilos.estatisticaRotulo}>{rotulo}</Text>
    </View>
  );
}

function LinhaInfo({
  icone,
  rotulo,
  valor,
}: {
  icone: keyof typeof Ionicons.glyphMap;
  rotulo: string;
  valor: string;
}) {
  return (
    <View style={estilos.linhaInfo}>
      <Ionicons name={icone} size={18} color={cores.primaria} />
      <View style={estilos.linhaInfoTextos}>
        <Text style={estilos.linhaInfoRotulo}>{rotulo}</Text>
        <Text style={estilos.linhaInfoValor}>{valor}</Text>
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
    paddingBottom: espacos.xxl,
  },
  cabecalhoPerfil: {
    alignItems: 'center',
    backgroundColor: cores.primaria,
    paddingBottom: espacos.xl,
    paddingTop: espacos.sm,
    borderBottomLeftRadius: 24,
    borderBottomRightRadius: 24,
  },
  nome: {
    marginTop: espacos.md,
    fontSize: tipografia.tamanhos.xl,
    fontWeight: tipografia.pesos.negrito,
    color: cores.branco,
    textAlign: 'center',
    paddingHorizontal: espacos.lg,
  },
  matriculaContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    marginTop: 4,
  },
  matricula: {
    fontSize: tipografia.tamanhos.sm,
    color: cores.secundariaClara,
  },
  estatisticas: {
    flexDirection: 'row',
    gap: espacos.md,
    paddingHorizontal: espacos.lg,
    marginTop: -espacos.xl,
  },
  cartaoEstatistica: {
    flex: 1,
    alignItems: 'center',
    backgroundColor: cores.branco,
    borderRadius: raios.lg,
    paddingVertical: espacos.lg,
    ...sombras.media,
  },
  estatisticaValor: {
    marginTop: 6,
    fontSize: tipografia.tamanhos.xl,
    fontWeight: tipografia.pesos.extraNegrito,
    color: cores.texto,
  },
  estatisticaRotulo: {
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
  },
  secao: {
    marginTop: espacos.xl,
    paddingHorizontal: espacos.lg,
  },
  tituloSecao: {
    fontSize: tipografia.tamanhos.sm,
    fontWeight: tipografia.pesos.negrito,
    color: cores.cinzaMedio,
    textTransform: 'uppercase',
    letterSpacing: 1,
    marginBottom: espacos.md,
  },
  linhaInfo: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: espacos.md,
    backgroundColor: cores.branco,
    borderRadius: raios.md,
    padding: espacos.md,
    marginBottom: espacos.sm,
    ...sombras.suave,
  },
  linhaInfoTextos: {
    flex: 1,
  },
  linhaInfoRotulo: {
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
  },
  linhaInfoValor: {
    fontSize: tipografia.tamanhos.md,
    color: cores.texto,
    fontWeight: tipografia.pesos.medio,
    marginTop: 1,
  },
  versao: {
    textAlign: 'center',
    marginTop: espacos.xl,
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
  },
});
