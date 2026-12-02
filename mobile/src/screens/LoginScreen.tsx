/**
 * GREEN CONECTA - Tela de login (somente matricula)
 */
import React, { useEffect, useState } from 'react';
import {
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from 'react-native';
import { StatusBar } from 'expo-status-bar';
import { Ionicons } from '@expo/vector-icons';
import type { RootStackScreenProps } from '../navigation/types';
import { useAuth } from '../context/AuthContext';
import { useToast } from '../context/ToastContext';
import { sistemaApi } from '../api/endpoints';
import Logo from '../components/Logo';
import CampoTexto from '../components/CampoTexto';
import Botao from '../components/Botao';
import { cores, espacos, raios, sombras, tipografia } from '../theme';

export default function LoginScreen({ navigation }: RootStackScreenProps<'Login'>) {
  const auth = useAuth();
  const toast = useToast();

  const [matricula, setMatricula] = useState('');
  const [erro, setErro] = useState<string | null>(null);
  const [carregando, setCarregando] = useState(false);
  const [mensagem, setMensagem] = useState('Bem-vindo(a) a rede interna da Green!');

  useEffect(() => {
    sistemaApi
      .appConfig()
      .then((config) => {
        if (config.mensagem_boas_vindas) {
          setMensagem(config.mensagem_boas_vindas);
        }
      })
      .catch(() => undefined);
  }, []);

  const plataforma = Platform.OS;
  const dispositivo = Platform.select({
    ios: 'iPhone',
    android: 'Android',
    default: 'Web',
  }) as string;

  async function entrar() {
    setErro(null);

    if (!matricula.trim()) {
      setErro('Informe a sua matricula.');
      return;
    }

    setCarregando(true);
    try {
      await auth.entrar(matricula.trim(), { dispositivo, plataforma });
      toast.sucesso('Login realizado com sucesso!');
      navigation.replace('Main');
    } catch (e) {
      const msg = e instanceof Error ? e.message : 'Nao foi possivel entrar.';
      setErro(msg);
      toast.erro(msg);
    } finally {
      setCarregando(false);
    }
  }

  return (
    <KeyboardAvoidingView
      style={estilos.container}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <StatusBar style="dark" />
      <ScrollView
        contentContainerStyle={estilos.scroll}
        keyboardShouldPersistTaps="handled"
        showsVerticalScrollIndicator={false}
      >
        <View style={estilos.cabecalho}>
          <Logo tamanho={92} escuro />
          <Text style={estilos.boasVindas}>{mensagem}</Text>
        </View>

        <View style={estilos.cartao}>
          <Text style={estilos.tituloCartao}>Acesse sua conta</Text>
          <Text style={estilos.subtituloCartao}>
            Use a matricula fornecida pelo RH.
          </Text>

          <View style={estilos.campos}>
            <CampoTexto
              label="Matricula"
              placeholder="Digite sua matricula"
              value={matricula}
              onChangeText={(t) => {
                setMatricula(t);
                setErro(null);
              }}
              icone="id-card-outline"
              destacar
              keyboardType="default"
              autoCapitalize="none"
              autoCorrect={false}
              editable={!carregando}
              returnKeyType="go"
              onSubmitEditing={entrar}
            />
          </View>

          {erro ? (
            <View style={estilos.alertaErro}>
              <Ionicons name="alert-circle" size={18} color={cores.alerta} />
              <Text style={estilos.textoErro}>{erro}</Text>
            </View>
          ) : null}

          <Botao
            titulo="Entrar"
            onPress={entrar}
            carregando={carregando}
            icone="log-in-outline"
            estilo={estilos.botao}
          />

          <View style={estilos.rodapeCartao}>
            <Ionicons name="information-circle-outline" size={16} color={cores.cinzaMedio} />
            <Text style={estilos.textoRodape}>
              Problemas para acessar? Procure o setor de Recursos Humanos.
            </Text>
          </View>
        </View>

        <Text style={estilos.rodapeApp}>Green Conecta • Comunicacao interna</Text>
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const estilos = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: cores.fundoSuave,
  },
  scroll: {
    flexGrow: 1,
    paddingHorizontal: espacos.xl,
    paddingTop: espacos.xxl + 20,
    paddingBottom: espacos.xl,
    justifyContent: 'center',
  },
  cabecalho: {
    alignItems: 'center',
    marginBottom: espacos.xl,
  },
  boasVindas: {
    marginTop: espacos.lg,
    fontSize: tipografia.tamanhos.sm,
    color: cores.cinzaEscuro,
    textAlign: 'center',
    paddingHorizontal: espacos.lg,
    lineHeight: 20,
  },
  cartao: {
    backgroundColor: cores.branco,
    borderRadius: raios.xl,
    padding: espacos.xl,
    ...sombras.media,
  },
  tituloCartao: {
    fontSize: tipografia.tamanhos.xl,
    fontWeight: tipografia.pesos.negrito,
    color: cores.texto,
  },
  subtituloCartao: {
    marginTop: 4,
    fontSize: tipografia.tamanhos.sm,
    color: cores.cinzaMedio,
    marginBottom: espacos.lg,
  },
  campos: {
    marginTop: espacos.sm,
  },
  alertaErro: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    backgroundColor: '#fdecec',
    borderRadius: raios.md,
    padding: espacos.md,
    marginBottom: espacos.md,
  },
  textoErro: {
    flex: 1,
    color: cores.alerta,
    fontSize: tipografia.tamanhos.sm,
    fontWeight: tipografia.pesos.medio,
  },
  botao: {
    marginTop: espacos.xs,
  },
  rodapeCartao: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    marginTop: espacos.lg,
  },
  textoRodape: {
    flex: 1,
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
    lineHeight: 17,
  },
  rodapeApp: {
    marginTop: espacos.xl,
    textAlign: 'center',
    fontSize: tipografia.tamanhos.xs,
    color: cores.cinzaMedio,
  },
});
