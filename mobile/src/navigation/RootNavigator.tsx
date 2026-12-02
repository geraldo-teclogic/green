/**
 * GREEN CONECTA - Navegacao raiz
 * -----------------------------------------------------------
 * Stack raiz:  Splash -> Login -> Abas (Inicio/Categorias/Aniversarios/
 * Notificacoes/Perfil) + telas NoticiaDetalhe, Comentarios e o modal
 * especial de Aniversario.
 */
import React from 'react';
import { StyleSheet, View } from 'react-native';
import {
  DefaultTheme,
  NavigationContainer,
  type Theme,
} from '@react-navigation/native';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { createBottomTabNavigator } from '@react-navigation/bottom-tabs';
import { Ionicons } from '@expo/vector-icons';
import { cores, sombras, tipografia } from '../theme';
import type { AbasParamList, RootStackParamList } from './types';

import SplashScreen from '../screens/SplashScreen';
import LoginScreen from '../screens/LoginScreen';
import FeedScreen from '../screens/FeedScreen';
import CategoriasScreen from '../screens/CategoriasScreen';
import AniversariosScreen from '../screens/AniversariosScreen';
import EnquetesScreen from '../screens/EnquetesScreen';
import NotificacoesScreen from '../screens/NotificacoesScreen';
import PerfilScreen from '../screens/PerfilScreen';
import NoticiaDetalheScreen from '../screens/NoticiaDetalheScreen';
import ComentariosScreen from '../screens/ComentariosScreen';
import AniversarioModalScreen from '../screens/AniversarioModalScreen';

const Stack = createNativeStackNavigator<RootStackParamList>();
const Abas = createBottomTabNavigator<AbasParamList>();

const temaNavegacao: Theme = {
  ...DefaultTheme,
  colors: {
    ...DefaultTheme.colors,
    primary: cores.primaria,
    background: cores.fundoSuave,
    card: cores.branco,
    text: cores.texto,
    border: cores.borda,
  },
};

const ICONES_ABAS: Record<
  keyof AbasParamList,
  { ativo: keyof typeof Ionicons.glyphMap; inativo: keyof typeof Ionicons.glyphMap }
> = {
  Inicio: { ativo: 'home', inativo: 'home-outline' },
  Categorias: { ativo: 'grid', inativo: 'grid-outline' },
  Aniversarios: { ativo: 'gift', inativo: 'gift-outline' },
  Enquetes: { ativo: 'bar-chart', inativo: 'bar-chart-outline' },
  Notificacoes: { ativo: 'notifications', inativo: 'notifications-outline' },
  Perfil: { ativo: 'person', inativo: 'person-outline' },
};

function AbasNavigator() {
  return (
    <Abas.Navigator
      screenOptions={({ route }) => ({
        headerShown: false,
        tabBarActiveTintColor: cores.primaria,
        tabBarInactiveTintColor: cores.cinzaMedio,
        tabBarStyle: estilos.barraAbas,
        tabBarLabelStyle: estilos.labelAba,
        tabBarIcon: ({ focused, color, size }) => {
          const icones = ICONES_ABAS[route.name];
          return (
            <Ionicons
              name={focused ? icones.ativo : icones.inativo}
              size={size}
              color={color}
            />
          );
        },
      })}
    >
      <Abas.Screen name="Inicio" component={FeedScreen} options={{ title: 'Inicio' }} />
      <Abas.Screen name="Categorias" component={CategoriasScreen} />
      <Abas.Screen name="Aniversarios" component={AniversariosScreen} />
      <Abas.Screen name="Enquetes" component={EnquetesScreen} />
      <Abas.Screen name="Notificacoes" component={NotificacoesScreen} />
      <Abas.Screen name="Perfil" component={PerfilScreen} />
    </Abas.Navigator>
  );
}

export default function RootNavigator() {
  return (
    <NavigationContainer theme={temaNavegacao}>
      <Stack.Navigator
        initialRouteName="Splash"
        screenOptions={{
          headerShown: false,
          contentStyle: { backgroundColor: cores.fundoSuave },
        }}
      >
        <Stack.Screen
          name="Splash"
          component={SplashScreen}
          options={{ animation: 'fade' }}
        />
        <Stack.Screen
          name="Login"
          component={LoginScreen}
          options={{ animation: 'fade' }}
        />
        <Stack.Screen name="Main" component={AbasNavigator} />
        <Stack.Screen
          name="NoticiaDetalhe"
          component={NoticiaDetalheScreen}
          options={{ animation: 'slide_from_right' }}
        />
        <Stack.Screen
          name="Comentarios"
          component={ComentariosScreen}
          options={{ animation: 'slide_from_right' }}
        />
        <Stack.Screen
          name="AniversarioModal"
          component={AniversarioModalScreen}
          options={{ presentation: 'transparentModal', animation: 'fade' }}
        />
      </Stack.Navigator>
    </NavigationContainer>
  );
}

const estilos = StyleSheet.create({
  barraAbas: {
    backgroundColor: cores.branco,
    borderTopColor: cores.borda,
    height: 62,
    paddingBottom: 8,
    paddingTop: 6,
    ...sombras.suave,
  },
  labelAba: {
    fontSize: tipografia.tamanhos.xs,
    fontWeight: tipografia.pesos.semibold,
  },
});
