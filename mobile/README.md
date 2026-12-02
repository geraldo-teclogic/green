# Green Conecta — App Mobile

Aplicativo mobile da **rede social corporativa Green Conecta**, no estilo Instagram,
construído com **React Native + Expo SDK 51 + TypeScript**. Consome a API REST
documentada em `../docs/API.md`.

## Recursos

- Splash animada com a marca Green (Animated: escala, opacidade e elementos gráficos).
- Autenticação por **matrícula + senha** com token persistido em `expo-secure-store`.
- Feed com **scroll infinito** (paginação por `page`), **pull-to-refresh** e filtro por
  categoria (chips horizontais).
- **Curtir/descurtir** com atualização otimista e animação de coração (Animated).
- **Comentários** (listar, adicionar, excluir apenas os próprios).
- **Categorias** em grade; ao tocar abre o feed filtrado.
- **Aniversários** com abas "Hoje" / "Este mês".
- **Tela especial de aniversário** com confetes/balões animados, exibida **no máximo
  uma vez por ano** (respeita `/aniversarios/verificar` e chama
  `/aniversarios/registrar-exibicao`).
- **Notificações** com contador de não lidas e "marcar todas".
- **Perfil** com estatísticas, alteração de senha e logout.
- Toasts no topo (estilo Bootstrap) e estados de carregamento/erro em todas as telas.
- Identidade visual: verde institucional, cards arredondados (16px), transições suaves.

## Como rodar

```bash
cd mobile
npm install
npx expo start
```

Em seguida pressione `a` (Android), `i` (iOS) ou escaneie o QR Code com o app
**Expo Go**.

### Apontar para o backend

A URL da API é lida da variável de ambiente `EXPO_PUBLIC_API_URL`
(arquivo único: `src/config/env.ts`).

1. Copie o arquivo de exemplo — `copy .env.example .env` (Windows) ou
   `cp .env.example .env` (macOS/Linux).

2. Edite o `.env` conforme o ambiente:

   ```env
   # Desenvolvimento local (padrão)
   EXPO_PUBLIC_API_URL=http://127.0.0.1:8099

   # Produção
   EXPO_PUBLIC_API_URL=https://api.teclogic.com.br/api
   ```

3. Reinicie o Expo limpando o cache para recarregar a variável:

   ```bash
   npx expo start -c
   ```

> **Observação (Android físico):** `127.0.0.1` aponta para o próprio aparelho.
> Para acessar a API em outra máquina, use o IP da máquina na rede
> (ex.: `http://192.168.0.10:8099`) ou `http://10.0.2.2:8099` no emulador Android.

## Verificação de tipos

```bash
npx tsc --noEmit
```

## Estrutura

```
mobile/
  App.tsx                      # entrada (GestureHandler + providers + navegação)
  app.json, babel.config.js, tsconfig.json, package.json, .env.example
  src/
    config/env.ts              # API_URL (EXPO_PUBLIC_API_URL)
    theme/colors.ts            # paleta institucional
    theme/index.ts             # espaçamentos, tipografia, sombras, raios
    api/client.ts              # wrapper fetch (Bearer, envelope, erros, refresh)
    api/endpoints.ts           # funções tipadas por rota
    types/index.ts             # interfaces TypeScript
    context/AuthContext.tsx    # sessão, token em SecureStore, login/logout
    context/ToastContext.tsx   # toasts no topo com auto-dismiss
    components/                # NoticiaCard, Avatar, BotaoCurtir, CampoTexto,
                               # Botao, Carregando, EstadoVazio, BadgeCategoria,
                               # HeaderTopo, Logo, Confetes, ConteudoFormatado
    navigation/RootNavigator.tsx
    screens/                   # Splash, Login, Feed, NoticiaDetalhe, Categorias,
                               # Aniversarios, AniversarioModal, Notificacoes,
                               # Perfil, Comentarios
```

## Trocar pela logo oficial

A marca atual é um **placeholder elegante** (folha `leaf` em selo verde + nome
"GREEN CONECTA"), pois não há PNG oficial no repositório. Para usar o arquivo
oficial:

1. Coloque o PNG em `mobile/assets/logo.png`.
2. Substitua o conteúdo de `src/components/Logo.tsx` por um componente que use:

   ```tsx
   <Image source={require('../../assets/logo.png')} style={{ width: tamanho, height: tamanho }} />
   ```

3. Opcionalmente, adicione `"icon"` e `"splash"` em `app.json` apontando para o PNG.

## Decisões técnicas

- **Conteúdo HTML**: para evitar a dependência `react-native-webview`, o HTML do
  conteúdo das notícias é convertido em texto formatado (parágrafos/listas) em
  `ConteudoFormatado.tsx`.
- **Animações**: 100% com a API `Animated` do React Native (sem libs extras).
- **Refresh de token**: a API não expõe endpoint de refresh; `renovarToken()` em
  `api/client.ts` revalida o token via `GET /auth/me`, e respostas `401` disparam o
  encerramento automático da sessão.
- **Navegação tipada**: parâmetros de rotas centralizados em `navigation/types.ts`.
