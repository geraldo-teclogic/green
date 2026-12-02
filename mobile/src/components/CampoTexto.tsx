/**
 * GREEN CONECTA - Campo de texto
 * Suporta destaque em amarelo claro (fundos de campos criticos de login),
 * icone, erro e alternancia de senha visivel.
 */
import React, { useState } from 'react';
import {
  Pressable,
  StyleSheet,
  Text,
  TextInput,
  type TextInputProps,
  View,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { cores, raios, tipografia } from '../theme';

interface CampoTextoProps extends TextInputProps {
  label?: string;
  icone?: keyof typeof Ionicons.glyphMap;
  erro?: string | null;
  destacar?: boolean;
  seguro?: boolean;
}

export default function CampoTexto({
  label,
  icone,
  erro,
  destacar = false,
  seguro = false,
  style,
  editable = true,
  ...resto
}: CampoTextoProps) {
  const [focado, setFocado] = useState(false);
  const [senhaVisivel, setSenhaVisivel] = useState(false);

  const ocultar = seguro && !senhaVisivel;

  return (
    <View style={estilos.container}>
      {label ? <Text style={estilos.label}>{label}</Text> : null}

      <View
        style={[
          estilos.campo,
          destacar && estilos.destacado,
          focado && estilos.focado,
          erro ? estilos.comErro : null,
          !editable ? estilos.desabilitado : null,
        ]}
      >
        {icone ? (
          <Ionicons
            name={icone}
            size={18}
            color={focado ? cores.primaria : cores.cinzaMedio}
          />
        ) : null}

        <TextInput
          {...resto}
          editable={editable}
          secureTextEntry={ocultar}
          placeholderTextColor={cores.cinzaMedio}
          onFocus={(e) => {
            setFocado(true);
            resto.onFocus?.(e);
          }}
          onBlur={(e) => {
            setFocado(false);
            resto.onBlur?.(e);
          }}
          style={[estilos.input, style]}
        />

        {seguro ? (
          <Pressable
            onPress={() => setSenhaVisivel((v) => !v)}
            hitSlop={10}
            accessibilityRole="button"
            accessibilityLabel={senhaVisivel ? 'Ocultar senha' : 'Mostrar senha'}
          >
            <Ionicons
              name={senhaVisivel ? 'eye-off-outline' : 'eye-outline'}
              size={20}
              color={cores.cinzaMedio}
            />
          </Pressable>
        ) : null}
      </View>

      {erro ? <Text style={estilos.erro}>{erro}</Text> : null}
    </View>
  );
}

const estilos = StyleSheet.create({
  container: {
    marginBottom: 14,
  },
  label: {
    fontSize: tipografia.tamanhos.sm,
    fontWeight: tipografia.pesos.semibold,
    color: cores.texto,
    marginBottom: 6,
  },
  campo: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    minHeight: 52,
    paddingHorizontal: 14,
    backgroundColor: cores.branco,
    borderRadius: raios.md,
    borderWidth: 1.5,
    borderColor: cores.borda,
  },
  destacado: {
    backgroundColor: cores.amareloClaro,
    borderColor: cores.amareloBorda,
  },
  focado: {
    borderColor: cores.primaria,
  },
  comErro: {
    borderColor: cores.alerta,
  },
  desabilitado: {
    opacity: 0.6,
  },
  input: {
    flex: 1,
    fontSize: tipografia.tamanhos.md,
    color: cores.texto,
    paddingVertical: 12,
  },
  erro: {
    marginTop: 4,
    fontSize: tipografia.tamanhos.xs,
    color: cores.alerta,
  },
});
