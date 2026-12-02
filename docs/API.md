# GREEN CONECTA — Documentação da API REST

API REST em PHP 8.2 / PDO (MySQL–MariaDB) para comunicação entre o aplicativo
mobile e o servidor. Todas as respostas são em **JSON UTF-8**.

---

## 1. URL base

| Ambiente | URL base |
|----------|----------|
| Produção | `https://SEU_DOMINIO/green/api` |
| Local    | `http://127.0.0.1:8099` |

> Prefixo sugerido no servidor: `/green/api`. O roteamento usa `.htaccess`
> (Apache) ou o servidor embutido do PHP (`php -S`).

---

## 2. Formato das respostas

**Sucesso**
```json
{
  "success": true,
  "message": "OK",
  "data": { },
  "meta": { "page": 1, "per_page": 10, "total": 42, "total_pages": 5 }
}
```

**Erro**
```json
{
  "success": false,
  "message": "Matricula nao encontrada.",
  "errors": { "campo": "descricao do problema" }
}
```

Códigos HTTP utilizados: `200` OK · `401` não autenticado · `403` sem permissão ·
`404` não encontrado · `405` método inválido · `422` validação · `429` bloqueado.

---

## 3. Autenticação

Autenticação por **token Bearer**. O token é obtido em `/auth/login` e deve ser
enviado no cabeçalho de todas as requisições protegidas:

```
Authorization: Bearer <token>
```

- Token válido por **720 horas** (30 dias, configurável).
- Persistido como hash SHA-256 na tabela `green_tokens`.
- Pode ser revogado em `/auth/logout`.

---

## 4. Endpoints

### 4.1 Sistema

| Método | Rota | Auth | Descrição |
|--------|------|------|-----------|
| GET | `/ping` | não | Verificação de disponibilidade |
| GET | `/app/config` | não | Cores, nome do app e textos públicos |

`GET /app/config` → resposta:
```json
{
  "app_nome": "Green Conecta",
  "cores": { "primaria": "#5d7e62", "secundaria": "#b3c67f", "fundo": "#f8f8d6", "texto": "#50595c", "alerta": "#fa3e3e" },
  "mensagem_boas_vindas": "Bem-vindo(a) a rede interna da Green!",
  "permitir_cadastro": false
}
```

### 4.2 Autenticação

| Método | Rota | Auth | Descrição |
|--------|------|------|-----------|
| POST | `/auth/login` | não | Login do funcionário |
| POST | `/auth/logout` | sim | Encerra a sessão (revoga o token) |
| GET | `/auth/me` | sim | Dados do funcionário + estatísticas |

**POST /auth/login**
```json
{ "matricula": "72421142687", "dispositivo": "Moto G", "plataforma": "android" }
```
Resposta `data`:
```json
{
  "token": "a1b2c3...",
  "expira_em": "2026-12-15T11:00:00-03:00",
  "funcionario": { "id": 1, "nome": "GERALDO DE SOUSA NETO", "matricula": "72421142687", "data_nascimento": null, "avatar": null }
}
```
> O login é feito **somente pela matrícula** (sem senha). O campo `matricula`
> aceita a matrícula **ou** o `id` do funcionário; se não for encontrado,
> retorna `401` com a mensagem `Matricula nao encontrada.`.

### 4.3 Categorias

| Método | Rota | Descrição |
|--------|------|-----------|
| GET | `/categorias` | Lista categorias ativas com total de publicações |

```json
[ { "id": 1, "nome": "Noticias", "slug": "noticias", "descricao": "...", "icone": "newspaper-outline", "cor": "#5d7e62", "total": 12 } ]
```

### 4.4 Notícias

| Método | Rota | Descrição |
|--------|------|-----------|
| GET | `/noticias` | Feed paginado |
| GET | `/noticias/{id}` | Detalhe (incrementa visualizações) |
| POST | `/noticias/{id}/like` | Curtir |
| DELETE | `/noticias/{id}/like` | Remover curtida |

**GET /noticias** — parâmetros de query:

| Parâmetro | Tipo | Descrição |
|-----------|------|-----------|
| `page` | int | Página (padrão 1) |
| `per_page` | int | Itens por página (padrão 10, máx 50) |
| `categoria_id` | int | Filtra por id de categoria |
| `categoria` | string | Filtra por slug da categoria |
| `destaque` | `1` | Somente destaques |
| `busca` | string | Busca em título/resumo/conteúdo |

Ordem: destaques primeiro, depois por data de publicação decrescente.

Item do feed:
```json
{
  "id": 1,
  "titulo": "Bem-vindo ao Green Conecta!",
  "resumo": "Nossa nova rede interna...",
  "imagem_capa": "https://.../uploads/img_ab12.jpg",
  "destaque": true,
  "permitir_like": true,
  "permitir_comentarios": true,
  "data_publicacao": "2026-11-15 10:00:00",
  "data_formatada": "15/11/2026 10:00",
  "categoria": { "id": 9, "nome": "Institucional", "cor": "#5d7e62", "icone": "business-outline" },
  "autor": { "nome": "Administrador Green", "setor": "Comunicacao" },
  "total_likes": 5,
  "total_comentarios": 2,
  "curtido": false,
  "visualizacoes": 10,
  "conteudo": "<p>...</p>",
  "midias": [ { "tipo": "imagem", "url": "https://.../uploads/..." } ]
}
```
> `conteudo` e `midias` aparecem apenas em `GET /noticias/{id}`.

**POST/DELETE /noticias/{id}/like** → `{ "curtido": true, "total_likes": 6 }`

### 4.5 Comentários

| Método | Rota | Descrição |
|--------|------|-----------|
| GET | `/noticias/{id}/comentarios` | Lista comentários ativos |
| POST | `/noticias/{id}/comentarios` | Cria comentário |
| DELETE | `/comentarios/{id}` | Exclui o próprio comentário |

**POST** corpo: `{ "comentario": "Ótima notícia!" }`

```json
{
  "id": 3, "comentario": "Ótima notícia!", "created_at": "2026-11-15 11:00:00",
  "data_formatada": "15/11/2026 11:00", "meu": true,
  "funcionario": { "id": 1, "nome": "GERALDO...", "avatar": "data:image/jpeg;base64,..." }
}
```

### 4.6 Aniversários

| Método | Rota | Descrição |
|--------|------|-----------|
| GET | `/aniversarios/verificar` | Verifica se o usuário faz aniversário hoje |
| POST | `/aniversarios/registrar-exibicao` | Registra exibição (única por ano) |
| GET | `/aniversarios/hoje` | Aniversariantes do dia (empresa) |
| GET | `/aniversarios/mes` | Aniversariantes do mês |

**GET /aniversarios/verificar**
```json
{ "aniversariante": true, "ja_exibido": false, "ano": 2026, "data_hoje": "15/11/2026",
  "funcionario": { "id": 1, "nome": "...", "avatar": null } }
```
A tela de felicitação só deve ser exibida quando `aniversariante = true` **e**
`ja_exibido = false`. Após exibir, chamar `POST /aniversarios/registrar-exibicao`.

**GET /aniversarios/hoje** e `/mes`
```json
[ { "id": 2, "nome": "MARIA SILVA", "matricula": "123", "data_nascimento": "1990-11-15",
    "dia": 15, "mes": 11, "idade": 36, "avatar": null, "aniversariante_hoje": true } ]
```

### 4.7 Funcionário

| Método | Rota | Descrição |
|--------|------|-----------|
| GET | `/funcionario/perfil` | Perfil + estatísticas |

### 4.8 Notificações

| Método | Rota | Descrição |
|--------|------|-----------|
| GET | `/notificacoes` | Lista (máx. 100) |
| POST | `/notificacoes/{id}/lida` | Marca uma como lida |
| POST | `/notificacoes/marcar-todas` | Marca todas como lidas |

---

## 5. Modelo de dados (tabelas)

| Tabela | Descrição |
|--------|-----------|
| `gestor_funcionarios` | **Existente** (não alterada): `id`, `nome`, `matricula`, `foto` (blob), `datanasc` |
| `green_categorias` | Categorias das publicações |
| `green_admins` | Administradores do painel (níveis: administrador/editor/moderador) |
| `green_tokens` | Tokens de autenticação (hash SHA-256) |
| `green_noticias` | Publicações do feed |
| `green_noticias_midias` | Galeria de imagens/vídeos da publicação |
| `green_noticias_likes` | Curtidas (UNIQUE notícia+funcionário) |
| `green_noticias_comentarios` | Comentários |
| `green_aniversarios_exibidos` | Controle de exibição anual (UNIQUE funcionário+ano) |
| `green_notificacoes` | Notificações do app |
| `green_configuracoes` | Configurações chave/valor |
| `green_login_log` | Auditoria de tentativas de login |

---

## 6. Segurança

- Senhas de administrador com `password_hash()` (bcrypt).
- PDO com *prepared statements* (proteção contra SQL Injection).
- `ATTR_EMULATE_PREPARES = false`.
- Tokens com hash SHA-256 e expiração.
- Validação de upload por *MIME type* real (finfo) e tamanho.
- Erros internos não expõem detalhes em produção (`app.debug = false`).
