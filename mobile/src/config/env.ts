/**
 * GREEN CONECTA - Configuracao de ambiente
 * -----------------------------------------------------------
 * A URL base da API e lida de EXPO_PUBLIC_API_URL (arquivo .env).
 * Caso nao esteja definida, usamos o servidor local de desenvolvimento.
 *
 * Para apontar para outro backend basta editar o arquivo ".env"
 * na raiz da pasta "mobile" e reiniciar o Expo com cache limpo:
 *   npx expo start -c
 */
export const API_URL: string = (
  process.env.EXPO_PUBLIC_API_URL ?? 'http://127.0.0.1:8099'
).replace(/\/+$/, '');

// Na hospedagem padrão, admin/ e api/ são diretórios irmãos.
export const ADMIN_URL = (process.env.EXPO_PUBLIC_ADMIN_URL ??
  (API_URL.endsWith(':8099') ? API_URL.replace(/:8099$/, ':8093') :
    `${API_URL.replace(/\/api$/, '')}/admin`)).replace(/\/+$/, '');

/** Identificacao do app usada nas chamadas de login. */
export const APP_PLATAFORMA: string = 'mobile';

/** Chaves de persistencia segura. */
export const CHAVE_TOKEN = 'green_conecta_token';
export const CHAVE_USUARIO = 'green_conecta_usuario';

/** Chave que guarda o id da ultima publicacao ja notificada. */
export const CHAVE_ULTIMA_NOTICIA = 'green_ultima_noticia';
