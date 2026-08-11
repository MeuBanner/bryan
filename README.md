# Loja de Facas — catálogo, carrinho, pedidos via WhatsApp e painel administrativo

Sistema completo de loja virtual para venda de facas: catálogo com múltiplas fotos, carrinho,
finalização via WhatsApp, painel admin com estoque, financeiro, relatórios, banners, ofertas,
popups e usuários com permissões por perfil. Construído em **PHP 8+ / MySQL / PDO**, sem
depender de Node.js no servidor (Slim Framework + Twig no backend; Bootstrap-like CSS próprio,
Font Awesome, Swiper.js e Chart.js via CDN no frontend).

Funcionalidades opcionais (cupons, frete, Pix, Mercado Pago, recuperação de carrinho, popups,
checkout online) ficam **desativadas por padrão** e podem ser ligadas em
`Admin → Configurações → Funcionalidades`, sem necessidade de mexer em código.

## 1. Requisitos do servidor

- PHP 8.1 ou superior, com extensões `pdo_mysql`, `mbstring`, `openssl`, `gd` (ou `imagick`)
- MySQL ou MariaDB
- Composer
- Apache com `mod_rewrite` habilitado (padrão no XAMPP) e `AllowOverride All` na pasta do site

## 2. Instalação

1. **Coloque os arquivos no servidor** (ex.: `htdocs/projeto_facas` no XAMPP, ou a pasta pública
   de qualquer hospedagem PHP compartilhada).

2. **Instale as dependências**:
   ```bash
   composer install
   ```

3. **Crie o arquivo de configuração** a partir do exemplo:
   ```bash
   cp .env.example .env
   ```
   Edite `.env` com os dados do seu banco:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=gere-uma-chave-aleatoria-de-32-caracteres

   DB_HOST=localhost
   DB_NAME=projeto_facas
   DB_USER=root
   DB_PASS=
   ```
   `APP_KEY` é usada para cifrar credenciais sensíveis (ex.: token do Mercado Pago) — gere uma
   chave aleatória própria em produção (nunca reaproveite a de desenvolvimento).

4. **Crie o banco de dados e as tabelas**:
   ```bash
   php database/migrate.php
   ```
   Isso cria o banco (se não existir) e todas as tabelas com índices e chaves estrangeiras.

5. **Crie o administrador inicial e as configurações padrão**:
   ```bash
   php database/seed.php
   ```
   O comando imprime uma senha aleatória para o e-mail informado no script — **anote-a agora**,
   ela não é exibida novamente (você pode trocar o e-mail/senha diretamente no arquivo antes de
   rodar, ou criar outro usuário depois pelo painel em `Admin → Usuários`).

6. **(Opcional) Dados de demonstração** — categorias, produtos, banner, popup, cupom e pedidos
   fictícios, todos identificados com "(Demonstração)" e fáceis de excluir depois:
   ```bash
   php database/seed_demo.php
   ```

7. **Permissões de pasta**: garanta que o Apache/PHP tenha permissão de escrita em:
   - `uploads/` (e subpastas `products/`, `banners/`, `popups/`, `store/`)
   - `storage/logs/`

8. **Acesse o site**: `http://localhost/projeto_facas/` (ajuste conforme a pasta/domínio usado).
   O sistema detecta automaticamente o caminho base — funciona tanto na raiz de um domínio
   quanto em uma subpasta.

## 3. Primeiro acesso ao painel

- Acesse `/admin/login` com o e-mail e a senha gerados no passo 5.
- Vá em **Configurações → Dados da loja** e preencha nome, WhatsApp, e-mail, endereço, logo e
  redes sociais.
- Vá em **Configurações → Funcionalidades** para ativar cupons, frete, Pix, Mercado Pago,
  recuperação de carrinho, popups etc. conforme a necessidade — tudo começa desativado.
- Cadastre categorias em **Categorias** e produtos em **Produtos** (aba "Fotos" permite enviar
  várias imagens, marcar a principal e removê-las a qualquer momento).

## 4. Configurar o WhatsApp

Em **Configurações → Dados da loja**:
- **WhatsApp**: número completo com DDI e DDD, somente dígitos (ex.: `5511999999999`).
- **Mensagem padrão do botão flutuante**: texto enviado quando o cliente clica no ícone
  flutuante do WhatsApp (fora do carrinho).

A mensagem de finalização de pedido (com itens, quantidades e total) é montada automaticamente
pelo sistema e não precisa ser configurada.

## 5. Recuperação de carrinho abandonado (opcional)

Depois de ativar a funcionalidade em **Configurações → Funcionalidades**, agende a execução
periódica do script que marca carrinhos inativos como abandonados:

```bash
php database/mark_abandoned.php
```

No Linux, via cron (a cada hora):
```
0 * * * * php /caminho/para/o/projeto/database/mark_abandoned.php
```

No Windows, use o Agendador de Tarefas apontando para `php.exe` com o mesmo argumento.

## 6. Estrutura de pastas

```
config/          configuração da aplicação e injeção de dependências
database/        migrations, seeds e scripts de manutenção
routes/          rotas do site público e do admin
src/Controllers/ controllers do site e do admin
src/Repositories/acesso a dados (uma classe por tabela/entidade)
src/Services/    regras de negócio (carrinho, pedido, estoque, checkout)
src/Modules/     módulos opcionais (cupons, frete, pagamentos, recuperação)
templates/       views Twig (site/ e admin/)
assets/          CSS, JS e imagens públicas
uploads/         imagens enviadas pelo admin (produtos, banners, popups, loja)
```

## 7. Perfis de usuário administrativo

| Perfil | Acesso |
|---|---|
| Super Administrador | tudo, incluindo gestão de usuários |
| Administrador | tudo, exceto gestão de usuários |
| Estoque | produtos, categorias e estoque |
| Vendas | pedidos, cupons, relatórios e carrinhos abandonados |

Gerencie usuários em **Admin → Usuários** (visível apenas para Super Administrador).

## 8. Backup e manutenção

- Banco de dados: faça backup regular com `mysqldump`.
- Modo manutenção: em **Configurações → Funcionamento**, desmarque "Loja aberta" para exibir
  uma página de manutenção em todo o site público sem afetar o painel admin.
