/**
 * GREEN CONECTA - Tipos de navegacao (rotas e parametros)
 */
import type { BottomTabScreenProps } from '@react-navigation/bottom-tabs';
import type { CompositeScreenProps } from '@react-navigation/native';
import type { NativeStackScreenProps } from '@react-navigation/native-stack';

export type RootStackParamList = {
  Splash: undefined;
  Login: undefined;
  Main: undefined;
  NoticiaDetalhe: { id: number };
  Comentarios: { noticiaId: number; titulo?: string; totalComentarios?: number };
  AniversarioModal: { nome?: string | null; avatar?: string | null };
};

export type AbasParamList = {
  Inicio: { categoriaId?: number; categoriaNome?: string } | undefined;
  Categorias: undefined;
  Aniversarios: undefined;
  Enquetes: undefined;
  Notificacoes: undefined;
  Perfil: undefined;
};

export type RootStackScreenProps<T extends keyof RootStackParamList> =
  NativeStackScreenProps<RootStackParamList, T>;

/** Props de uma aba com acesso tambem ao stack raiz. */
export type AbaScreenProps<T extends keyof AbasParamList> = CompositeScreenProps<
  BottomTabScreenProps<AbasParamList, T>,
  NativeStackScreenProps<RootStackParamList>
>;
