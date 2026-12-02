# GREEN CONECTA — Publicação do Aplicativo (Android e iOS)

Instruções para gerar e publicar o app nas lojas usando **Expo + EAS Build**.
O projeto está em `mobile/` (React Native + Expo SDK 51 + TypeScript).

---

## 1. Pré-requisitos

| Item | Observação |
|------|-----------|
| Node.js 18+ e npm | Já usados no desenvolvimento |
| Conta Expo | Gratuita em https://expo.dev (para EAS Build) |
| Conta Google Play Console | Taxa única de registro (para Android) |
| Conta Apple Developer | Programa de desenvolvedor (para iOS) |
| CLI | `npm install -g eas-cli` |

Login:

```bash
eas login
```

---

## 2. Identidade do aplicativo (`app.json`)

Valores atuais (ajuste se necessário antes do build):

```json
"expo": {
  "name": "Green Conecta",
  "slug": "green-conecta",
  "version": "1.0.0",
  "scheme": "greenconecta",
  "ios":     { "bundleIdentifier": "br.com.green.conecta" },
  "android": { "package": "br.com.green.conecta" }
}
```

> `bundleIdentifier` / `package` são **permanentes** — não podem ser repetidos nem
> alterados depois de publicados. Confirme com a TI da Green antes do primeiro envio.

### 2.1. Ícones e splash oficiais

O repositório usa **placeholder** de marca. Para usar a logo oficial:

1. Coloque os PNGs em `mobile/assets/`:
   - `icon.png` — 1024×1024 (ícone da loja)
   - `adaptive-icon.png` — 1024×1024 (Android adaptive, com margem de segurança)
   - `splash.png` — 1284×2778 (tela de abertura)
2. Em `app.json`, adicione os caminhos:

```json
"icon": "./assets/icon.png",
"android": { "adaptiveIcon": { "foregroundImage": "./assets/adaptive-icon.png", "backgroundColor": "#5d7e62" } },
"splash": { "image": "./assets/splash.png", "resizeMode": "contain", "backgroundColor": "#5d7e62" }
```

3. A splash **animada** interna (componente `SplashScreen.tsx`) continua sendo exibida
   logo após a splash nativa — mantendo a experiência com a marca Green.

---

## 3. Configurar o build (EAS)

```bash
cd mobile
eas init           # cria/associa o projeto EAS
eas build:configure
```

Isso gera/atualiza o `eas.json`. Modelo recomendado:

```json
{
  "build": {
    "development": { "developmentClient": true, "distribution": "internal" },
    "preview":     { "distribution": "internal", "android": { "buildType": "apk" } },
    "production":  { "autoIncrement": true }
  },
  "submit": { "production": {} }
}
```

### 3.1. Variável da API no build

O app lê `EXPO_PUBLIC_API_URL`. Ela é **embutida no bundle** em tempo de build — portanto
o valor deve apontar para a **API de produção (HTTPS)**:

```bash
# Android
eas build --platform android --profile production
```

Defina a variável de ambiente no perfil ou no painel do EAS (`eas.json` → `env`):

```json
"production": {
  "autoIncrement": true,
  "env": { "EXPO_PUBLIC_API_URL": "https://api.teclogic.com.br/api" }
}
```

> **Importante:** a API precisa estar em **HTTPS** e acessível publicamente, senão o
> Android/iOS bloqueiam as requisições do app.

---

## 4. Build e publicação — Android

### 4.1. Gerar o pacote

```bash
# Arquivo .aab (para a Play Store)
eas build --platform android --profile production

# Arquivo .apk (para distribuição/instalação direta)
eas build --platform android --profile preview
```

Na primeira vez o EAS cria o **keystore** automaticamente (guarde-o com segurança, ou
use `eas credentials` para gerenciar).

### 4.2. Enviar para a Google Play

1. Crie o aplicativo no **Google Play Console** com o nome "Green Conecta".
2. Preencha a ficha da loja (descrição, prints, ícone, política de privacidade —
   **obrigatória** para apps que tratam dados de funcionários).
3. Envie o `.aab`:

```bash
eas submit --platform android --profile production
```

4. Publique em **faixa interna** primeiro para validação, depois promova para produção.

---

## 5. Build e publicação — iOS

Requer uma **conta Apple Developer** e um Mac (ou conta EAS para builds na nuvem).

```bash
eas build --platform ios --profile production
```

O EAS cuida de certificados e provisioning profiles (aceite a criação automática).
Depois:

```bash
eas submit --platform ios --profile production
```

1. No **App Store Connect**, preencha a ficha do app, prints (obrigatórios para iPhone),
   descrição e política de privacidade.
2. Envie para revisão da Apple (TestFlight para testes internos antes da aprovação).

> Recomendado: usar **TestFlight** (iOS) e **faixa interna** (Android) antes de liberar
> para todos os funcionários.

---

## 6. Versionamento de novas entregas

1. Suba a versão em `app.json` (`expo.version`), ex.: `1.0.1`.
2. Rebuild de produção (`autoIncrement` cuida do código de build):

```bash
eas build --platform android --profile production
eas build --platform ios --profile production
```

3. Reenvie com `eas submit` e publique nas respectivas faixas.

---

## 7. Notificações push (estrutura preparada)

A base já existe no banco (tabela **`green_notificacoes`**) e na API
(`GET /notificacoes`, `POST /notificacoes/{id}/lida`, `POST /notificacoes/marcar-todas`).
O app já exibe a lista e o contador de não lidas na aba **Notificações**.

Para ativar **push** futuramente:

### 7.1. No app

```bash
npx expo install expo-notifications expo-device
```

1. Solicitar permissão e obter o **Expo Push Token**:

```ts
import * as Notifications from 'expo-notifications';
import * as Device from 'expo-device';

const { status } = await Notifications.requestPermissionsAsync();
if (status === 'granted') {
  const token = (await Notifications.getExpoPushTokenAsync()).data;
  // enviar o token para a API vinculado ao funcionário
}
```

2. Configurar o canal no `app.json` (Android) e o `projectId` do EAS.

### 7.2. No backend

1. Adicionar coluna `push_token` (e `plataforma`) em `green_usuario_credenciais` ou em
   tabela dedicada `green_dispositivos`.
2. Criar endpoint `POST /funcionario/dispositivo` para registrar o token.
3. Ao publicar uma notícia (ou comunicado urgente), disparar a notificação via
   **Expo Push API** (`https://exp.host/--/api/v2/push/send`) e registrar o histórico em
   `green_notificacoes`.

### 7.3. Eventos previstos

- Nova notícia importante publicada.
- Comunicados urgentes.
- Respostas/interações (quando habilitado).
- Campanhas e eventos.

> Enquanto o push não é ativado, as notificações **internas** (in-app) já funcionam pela
> aba Notificações, pois são persistidas em `green_notificacoes`.

---

## 8. Checklist antes de publicar

**Publicações com vídeo:** atualize a API e o painel antes de distribuir o novo
app (o player usa `expo-av`, que exige uma nova compilação nativa). O botão
**Publicar** do feed abre o formulário do painel e exige login de editor ou
administrador. Se o painel não for vizinho de `/api` em `/admin`, configure
`EXPO_PUBLIC_ADMIN_URL` com a URL do painel antes de compilar.

A capa e a galeria aceitam imagens ou MP4 (H.264/AAC recomendado). Por padrão,
`uploads.max_size` permite 8 MB por imagem e `uploads.max_video_size`, 32 MB por vídeo.
No servidor, ajuste `upload_max_filesize` para pelo menos o maior desses limites e `post_max_size` para comportar
o conjunto de arquivos da publicação; confira também o limite do proxy.

- [ ] `EXPO_PUBLIC_API_URL` apontando para a **API de produção em HTTPS**.
- [ ] Ícone, splash e nome oficiais da Green configurados.
- [ ] `bundleIdentifier` / `package` confirmados com a TI.
- [ ] Política de privacidade publicada (exigida pelas lojas).
- [ ] Testes em TestFlight (iOS) e faixa interna (Android).
- [ ] Login validado com um funcionário real (`green_usuario_credenciais`).
- [ ] Keystore/certificados guardados com segurança.
