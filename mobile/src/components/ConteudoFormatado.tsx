/**
 * GREEN CONECTA - Renderizacao de conteudo HTML formatado
 * -----------------------------------------------------------
 * A API entrega o conteudo da noticia como HTML. Para evitar uma
 * dependencia extra de WebView, convertemos o HTML em blocos de
 * texto legiveis (paragrafos, listas e quebras de linha).
 */
import React, { useMemo } from 'react';
import { StyleSheet, Text, View } from 'react-native';
import { cores, tipografia } from '../theme';

interface ConteudoFormatadoProps {
  html?: string | null;
}

const ENTIDADES: Record<string, string> = {
  '&amp;': '&',
  '&lt;': '<',
  '&gt;': '>',
  '&quot;': '"',
  '&#39;': "'",
  '&apos;': "'",
  '&nbsp;': ' ',
  '&aacute;': 'á',
  '&eacute;': 'é',
  '&iacute;': 'í',
  '&oacute;': 'ó',
  '&uacute;': 'ú',
  '&atilde;': 'ã',
  '&otilde;': 'õ',
  '&ccedil;': 'ç',
  '&acirc;': 'â',
  '&ecirc;': 'ê',
  '&ocirc;': 'ô',
  '&agrave;': 'à',
  '&Aacute;': 'Á',
  '&Ccedil;': 'Ç',
};

function decodificar(texto: string): string {
  return texto
    .replace(/&#(\d+);/g, (_, codigo: string) => String.fromCharCode(Number(codigo)))
    .replace(/&#x([0-9a-fA-F]+);/g, (_, codigo: string) =>
      String.fromCharCode(parseInt(codigo, 16))
    )
    .replace(/&[a-zA-Z#0-9]+;/g, (entidade) => ENTIDADES[entidade] ?? entidade);
}

function extrairBlocos(html?: string | null): string[] {
  if (!html) return [];

  const texto = html
    .replace(/<\s*br\s*\/?\s*>/gi, '\n')
    .replace(/<\s*\/\s*(p|div|li|h[1-6]|tr|blockquote|section|article)\s*>/gi, '\n\n')
    .replace(/<\s*li[^>]*>/gi, '\u2022 ')
    .replace(/<[^>]+>/g, '');

  return decodificar(texto)
    .split(/\n{2,}/)
    .map((bloco) => bloco.replace(/[ \t]+/g, ' ').trim())
    .filter((bloco) => bloco.length > 0);
}

export default function ConteudoFormatado({ html }: ConteudoFormatadoProps) {
  const blocos = useMemo(() => extrairBlocos(html), [html]);

  if (blocos.length === 0) {
    return null;
  }

  return (
    <View>
      {blocos.map((bloco, indice) => (
        <Text key={`bloco-${indice}`} style={estilos.paragrafo}>
          {bloco}
        </Text>
      ))}
    </View>
  );
}

const estilos = StyleSheet.create({
  paragrafo: {
    fontSize: tipografia.tamanhos.md,
    lineHeight: 25,
    color: cores.texto,
    marginBottom: 14,
  },
});
