/**
 * GREEN CONECTA - Toast / avisos no topo (estilo Bootstrap)
 * Exibe mensagens temporarias com animacao e auto-dismiss.
 */
import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
} from 'react';
import { Animated, StyleSheet, Text, View } from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { cores, espacos, raios, sombras, tipografia } from '../theme';

export type TipoToast = 'sucesso' | 'erro' | 'info' | 'aviso';

interface ToastItem {
  id: number;
  tipo: TipoToast;
  mensagem: string;
}

interface ToastContextData {
  mostrar: (mensagem: string, tipo?: TipoToast) => void;
  sucesso: (mensagem: string) => void;
  erro: (mensagem: string) => void;
  info: (mensagem: string) => void;
  aviso: (mensagem: string) => void;
}

const ToastContext = createContext<ToastContextData>({} as ToastContextData);

const DURACAO = 3800;

const ESTILOS_TOAST: Record<
  TipoToast,
  { fundo: string; icone: keyof typeof Ionicons.glyphMap; corIcone: string }
> = {
  sucesso: { fundo: cores.sucesso, icone: 'checkmark-circle', corIcone: '#fff' },
  erro: { fundo: cores.erro, icone: 'close-circle', corIcone: '#fff' },
  info: { fundo: cores.info, icone: 'information-circle', corIcone: '#fff' },
  aviso: { fundo: cores.aviso, icone: 'warning', corIcone: '#fff' },
};

function ToastView({
  item,
  onFechar,
}: {
  item: ToastItem;
  onFechar: (id: number) => void;
}) {
  const anim = useRef(new Animated.Value(0)).current;
  const estilo = ESTILOS_TOAST[item.tipo];

  useEffect(() => {
    Animated.spring(anim, {
      toValue: 1,
      useNativeDriver: true,
      tension: 90,
      friction: 12,
    }).start();

    const timer = setTimeout(() => {
      Animated.timing(anim, {
        toValue: 0,
        duration: 220,
        useNativeDriver: true,
      }).start(() => onFechar(item.id));
    }, DURACAO);

    return () => clearTimeout(timer);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const translateY = anim.interpolate({
    inputRange: [0, 1],
    outputRange: [-90, 0],
  });

  return (
    <Animated.View
      style={[
        estilos.toast,
        { backgroundColor: estilo.fundo, opacity: anim, transform: [{ translateY }] },
      ]}
      accessibilityRole="alert"
    >
      <Ionicons name={estilo.icone} size={20} color={estilo.corIcone} />
      <Text style={estilos.toastTexto} numberOfLines={3}>
        {item.mensagem}
      </Text>
    </Animated.View>
  );
}

export function ToastProvider({ children }: { children: React.ReactNode }) {
  const [toasts, setToasts] = useState<ToastItem[]>([]);
  const contador = useRef(0);
  const insets = useSafeAreaInsets();

  const remover = useCallback((id: number) => {
    setToasts((atual) => atual.filter((t) => t.id !== id));
  }, []);

  const mostrar = useCallback((mensagem: string, tipo: TipoToast = 'info') => {
    contador.current += 1;
    const id = contador.current;
    setToasts((atual) => [...atual.slice(-2), { id, tipo, mensagem }]);
  }, []);

  const valor = useMemo<ToastContextData>(
    () => ({
      mostrar,
      sucesso: (m: string) => mostrar(m, 'sucesso'),
      erro: (m: string) => mostrar(m, 'erro'),
      info: (m: string) => mostrar(m, 'info'),
      aviso: (m: string) => mostrar(m, 'aviso'),
    }),
    [mostrar]
  );

  return (
    <ToastContext.Provider value={valor}>
      {children}
      <View
        pointerEvents="box-none"
        style={[estilos.container, { paddingTop: insets.top + espacos.sm }]}
      >
        {toasts.map((item) => (
          <ToastView key={item.id} item={item} onFechar={remover} />
        ))}
      </View>
    </ToastContext.Provider>
  );
}

export function useToast(): ToastContextData {
  return useContext(ToastContext);
}

const estilos = StyleSheet.create({
  container: {
    position: 'absolute',
    top: 0,
    left: 0,
    right: 0,
    paddingHorizontal: espacos.lg,
    zIndex: 999,
  },
  toast: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: espacos.sm,
    paddingVertical: espacos.md,
    paddingHorizontal: espacos.lg,
    borderRadius: raios.md,
    marginBottom: espacos.sm,
    ...sombras.media,
  },
  toastTexto: {
    flex: 1,
    color: cores.branco,
    fontSize: tipografia.tamanhos.md,
    fontWeight: tipografia.pesos.medio,
  },
});
