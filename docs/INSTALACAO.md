# GREEN CONECTA — Manual de Instalação e Configuração

Guia único para colocar no ar as três partes do sistema:

1. **API REST** (PHP 8.2 + PDO + MySQL/MariaDB)
2. **Painel Administrativo** (PHP + Bootstrap 5)
3. **Aplicativo Mobile** (React Native + Expo)

Os três compartilham o **mesmo banco de dados** e a **mesma configuração** (`api/config/config.php`).

---

## 1. Requisitos

| Componente | Versão mínima |
|------------|---------------|
| PHP | 8.2 (extensões `pdo_mysql`, `mbstring`, `fileinfo`, `json`, `openssl`) |
| MySQL / MariaDB | 5.7 / 10.4 |
| Apache | 2.4 com `mod_rewrite` (ou Nginx equivalente) |
| Node.js | 18+ (apenas para o app mobile) |
| npm | 9+ |

Conferir no servidor:

```bash
php -v
php -m | findstr /I "pdo_mysql mbstring fileinfo"
node -v
npm -v
```

---

## 2. Estrutura de pastas

```
AppGreen/
├── api/            # API REST (front controller + src/)
│   ├── config/config.php   # FONTE ÚNICA DE VERDADE (banco, auth, uploads)
│   ├── src/                # Controllers e Support (PSR-4)
│   ├── uploads/            # imagens enviadas (precisa ser gravável)
│   └── index.php, .htaccess, bootstrap.php
├── admin/          # Painel Administrativo PHP
├── database/       # 01_schema.sql, 02_seed.sql, migrate.php
├── docs/           # API.md, INSTALACAO.md, PUBLICACAO.md
└── mobile/         # App React Native + Expo
```

---

## 3. Banco de dados

> **Importante:** o schema real utilizado é **`gestorli_green`**.
> A tabela de funcionários é **`gestor_funcionarios`** (existente) e **não é alterada**.
> O campo de nascimento é **`datanasc`**; a foto é um **BLOB** no campo **`foto`**.

### 3.1. Criar as tabelas

As tabelas são **complementares** — nenhum dado existente é modificado.

**Opção A — via linha de comando (recomendado):**

```bash
php database/migrate.php
```

**Opção B — via phpMyAdmin / cliente MySQL:** execute na ordem:

```
database/01_schema.sql   # cria as tabelas green_*
database/02_seed.sql     # categorias, admin padrão, configurações e 1 notícia de exemplo
```

### 3.2. Tabelas criadas

| Tabela | Função |
|--------|--------|
| `green_categorias` | Categorias das publicações |
| `green_admins` | Administradores do painel (níveis: administrador/editor/moderador) |
| `green_usuario_credenciais` | Senha (hash bcrypt) do funcionário no app |
| `green_tokens` | Tokens de autenticação (hash SHA-256) |
| `green_noticias` | Publicações do feed |
| `green_noticias_midias` | Galeria de imagens/vídeos |
| `green_noticias_likes` | Curtidas (UNIQUE notícia+funcionário) |
| `green_noticias_comentarios` | Comentários |
| `green_aniversarios_exibidos` | Controle de exibição anual (UNIQUE funcionário+ano) |
| `green_notificacoes` | Notificações do app |
| `green_configuracoes` | Configurações chave/valor |
| `green_login_log` | Auditoria de tentativas de login |

### 3.3. Categorias iniciais (seed)

Notícias, Comunicados, Aniversariantes, Eventos, Campanhas, Recursos Humanos,
Segurança do Trabalho, Meio Ambiente, Institucional.

---

## 4. Configuração da aplicação

Toda a configuração fica em **`api/config/config.php`** (usado também pelo painel).
Os valores podem ser sobrescritos por variáveis de ambiente, o que é recomendado em produção.

```php
'db' => [
    'host' => getenv('DB_HOST') ?: '24.152.39.120',
    'port' => getenv('DB_PORT') ?: '3306',
    'name' => getenv('DB_NAME') ?: 'gestorli_green',
    'user' => getenv('DB_USER') ?: 'gestorli_teclogic',
    'pass' => getenv('DB_PASS') ?: '5xtr@s$x',
],
```

**Recomendado em produção:** definir as variáveis de ambiente e **não** deixar a senha
no arquivo. Exemplos:

- Apache (`<VirtualHost>` ou `.htaccess`): `SetEnv DB_PASS "..."` `SetEnv APP_DEBUG "0"`
- Nginx/PHP-FPM (`pool`): `env[DB_PASS] = "..."`
- Windows/IIS: variáveis de ambiente do pool de aplicações.

Parâmetros relevantes:

| Chave | Padrão | Descrição |
|-------|--------|-----------|
| `app.debug` | `false` | Em `true` exibe erros detalhados (usar só em desenvolvimento) |
| `auth.token_ttl_hours` | `720` | Validade do token (30 dias) |
| `auth.max_tentativas` | `5` | Tentativas antes do bloqueio |
| `auth.bloqueio_minutos` | `15` | Duração do bloqueio |
| `uploads.max_size` | `8 MB` | Tamanho máximo de imagem |
| `app.cors_origins` | `['*']` | Origens CORS (restringir em produção) |

---

## 5. Publicação da API (servidor web)

### 5.1. Apache

1. Copie a pasta `api/` para o servidor (ex.: `/var/www/green/api` ou `htdocs/green/api`).
2. Garanta que o `mod_rewrite` está habilitado e que o `.htaccess` é respeitado
   (`AllowOverride All`).
3. O front controller é `api/index.php` — todas as rotas são reescritas para ele.
4. Permissões de diretório:

```bash
chmod -R 775 api/uploads
```

> O `.htaccess` já protege arquivos `.sql`, `.md`, `.log` e repassa o cabeçalho
> `Authorization` para o PHP (necessário para o token Bearer).

### 5.2. Nginx (equivalente)

```nginx
location /green/api/ {
    try_files $uri $uri/ /green/api/index.php?$query_string;
}
location ~ ^/green/api/(.*)\.(sql|md|log)$ { deny all; }
```

### 5.3. Teste rápido do servidor embutido do PHP (desenvolvimento)

```bash
php -S 127.0.0.1:8099 -t api
curl "http://127.0.0.1:8099/ping"
```

Resposta esperada: JSON `{"success":true,...}`.

---

## 6. Painel Administrativo

1. Sirva a pasta `admin/` (ex.: `https://SEU_DOMINIO/green/admin`).
2. A constante `APP_URL` é calculada automaticamente pelo host/criptografia da requisição.
3. Acesse `https://SEU_DOMINIO/green/admin/` → redireciona para `login.php`.

### 6.1. Primeiro acesso

Credenciais criadas pelo `02_seed.sql`:

| Usuário | Senha |
|---------|-------|
| `admin@greenconecta.com.br` | `Green@2026` |

> **Altere a senha imediatamente** em **Perfil** após o primeiro login.

### 6.2. Níveis de acesso

| Nível | Permissões |
|-------|------------|
| **Administrador** | Acesso completo (inclui gestão de categorias, admins e configurações) |
| **Editor** | Publicações (criar/editar/excluir notícias) |
| **Moderador** | Moderação de comentários |

Gerencie os usuários do painel em **Admins**.

### 6.3. Teste com o servidor embutido do PHP

```bash
php -S 127.0.0.1:8093 -t admin
```

> **Atenção:** use a opção `-t admin` (docroot).
> **Não** inicie como `php -S ... admin/index.php` (router): nesse modo *toda* requisição
> passa pelo `index.php`, que redireciona para `dashboard.php`/`login.php`, gerando um
> **loop de redirecionamento**. Isso é apenas um artefato do servidor de teste — em
> Apache/Nginx cada página é servida diretamente e não há loop.

---

## 7. Acesso dos funcionários (app mobile)

O app autentica **somente pela matrícula (ou id)** do funcionário — **não há senha**.
O cadastro de funcionários continua sendo o **`gestor_funcionarios`** existente —
**não há duplicação**.

### 7.1. Testar o login

```bash
curl -X POST "http://127.0.0.1:8099/auth/login" ^
  -H "Content-Type: application/json" ^
  -d "{\"matricula\":\"72421142687\"}"
```

O campo `matricula` aceita a **matrícula** ou o **id** do funcionário.

---

## 8. Aplicativo Mobile

```bash
cd mobile
copy .env.example .env      # Windows  (cp no macOS/Linux)
```

Edite o `.env` apontando para a sua API:

```env
# Desenvolvimento
EXPO_PUBLIC_API_URL=http://127.0.0.1:8099

# Produção
EXPO_PUBLIC_API_URL=https://api.teclogic.com.br/api
```

> Android físico/emulador: `127.0.0.1` aponta para o próprio aparelho. Use o IP da
> máquina (`http://192.168.0.10:8099`) ou, no emulador Android, `http://10.0.2.2:8099`.

Instalar e rodar:

```bash
npm install
npx expo start -c      # -c limpa o cache para recarregar a variável
```

Pressione `a` (Android), `i` (iOS) ou escaneie o QR Code com o app **Expo Go**.

Verificação de tipos:

```bash
npx tsc --noEmit
```

---

## 9. Checklist de segurança (produção)

- [ ] Trocar a senha do admin padrão.
- [ ] Definir a senha do banco via variável de ambiente (não no arquivo PHP).
- [ ] `app.debug = false` e `display_errors = Off`.
- [ ] Servir API e painel sob **HTTPS**.
- [ ] Restringir `app.cors_origins` ao domínio do app.
- [ ] `api/uploads` com permissão de escrita restrita (sem execução de scripts).
- [ ] Backup periódico do banco `gestorli_green`.
- [ ] Revisar logs em `green_login_log` (tentativas de acesso).

---

## 10. Solução de problemas

| Sintoma | Causa provável | Solução |
|---------|----------------|---------|
| "Número excessivo de redirecionamentos" no painel | Servidor de teste iniciado com `index.php` como router | Inicie com `php -S host:porta -t admin` |
| API responde 500 | Credenciais/schema incorretos ou `pdo_mysql` ausente | Revise `api/config/config.php` e `php -m` |
| `SQLSTATE[42S02]` tabela inexistente | Migrações não executadas | Rode `php database/migrate.php` |
| Login do app falha mesmo com matrícula correta | Sem registro em `green_usuario_credenciais` | Crie a credencial (seção 7.1) |
| Imagens não aparecem | Upload sem permissão de escrita | `chmod -R 775 api/uploads` |
| Token Bearer ignorado no Apache | `Authorization` não repassado | Confirme o `mod_rewrite` e o `.htaccess` da API |
