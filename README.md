# LIRANDZU — LC CONSULTORIA

Aplicação PHP 8.2+ para intermediar serviços de casamento e eventos. A LIRANDZU mantém a comunicação entre clientes e fornecedores; o cliente não cria conta e o fornecedor não recebe os contactos privados do cliente.

## Estado e cautelas

Esta entrega contém o código inicial de aplicação, migrations e documentação; **não é uma instalação de produção pronta**. As migrations ainda não foram executadas na base gerida partilhada. Não foram criados utilizadores/dados de demonstração. A comissão e a taxa fixa começam desativadas até decisão comercial formal. E-mail requer SMTP; pagamentos são apenas registos manuais; não existe integração ativa de WhatsApp Business. Os textos legais são minutas para revisão por profissional habilitado.

## Requisitos

PHP >= 8.2 com `pdo_mysql`, `mbstring` e `fileinfo`; Composer 2; MySQL 8 compatível. O Dockerfile usa PHP 8.3 Apache e instala `pdo_mysql`/`mbstring`.

## XAMPP / desenvolvimento local

1. Instale PHP/Apache/MySQL do XAMPP e Composer. Crie uma base MySQL vazia, por exemplo `lirandzu`.
2. Copie `.env.example` para `.env`; defina o nome da base, utilizador e palavra-passe. Gere `APP_KEY` com `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"` e guarde o resultado como segredo de ambiente. Em desenvolvimento local HTTP mantenha `SESSION_SECURE=false`; não reutilize essa configuração em HTTPS.
3. Na raiz do projecto execute `composer install`.
4. Configure um VirtualHost Apache com DocumentRoot apontado para a pasta `public/`, permita `.htaccess` (`AllowOverride All`) e active `mod_rewrite`. Não publique a raiz do repositório nem `app/`, `config/`, `database/`, `storage/` ou `.env`.
5. Depois de confirmar a ligação à **base local vazia**, aplique as migrations com `php bin/migrate.php`.
6. Crie o primeiro administrador de forma interactiva com `php bin/create-admin.php` ou use `/admin/cadastrar` com um `ADMIN_SETUP_TOKEN` aleatório de pelo menos 32 caracteres definido no `.env`. A página web de cadastro é desativada assim que existir uma conta administrativa. Guarde o token e a palavra-passe fora do código e não crie credenciais padrão.

Alternativa para desenvolvimento sem Apache (documentos servidos pelo PHP embutido): `php -S 127.0.0.1:3000 -t public public/index.php`. Os pedidos ao servidor embutido não são recomendados para produção.

## Docker

Construa a imagem com `docker build -t lirandzu .`. Inicie-a informando as variáveis de ambiente em tempo de execução e o `PORT` (predefinido: 3000); não passe segredos na imagem. O container requer conexão a MySQL já acessível. Preserve os dados fora do container: a aplicação escreve uploads/registos no armazenamento local da instalação e o filesystem de containers pode ser temporário.

## Base de dados e segurança

A migração é aditiva e versionada; reveja `database/migrations/` antes de a executar. O script `php bin/migrate.php` altera a base configurada, por isso não o execute contra a base gerida partilhada sem uma autorização e um plano de migração/backup. O primeiro administrador é criado pelo comando CLI; não há contas ou palavras-passe fixas. Os anexos privados devem permanecer fora do document root.

Execute `composer check` e `composer test` para lint e os testes de roteamento sem base de dados. Estes testes não substituem os testes integrados com MySQL, fluxo ponta-a-ponta, segurança ou acessibilidade.

## Configuração externa pendente

- Definir `APP_KEY` como valor aleatório secreto e configurar `APP_URL`/HTTPS.
- Configurar credenciais MySQL; no ambiente WebDev a aplicação espera a injecção `DATABASE_URL` pelo runtime.
- Configurar SMTP e testar entrega antes de activar e-mail de recuperação/notificações.
- Acordar e activar regras comerciais na área administrativa depois de validação interna.
- Rever termos, política de privacidade, consentimentos, retenção e documentos com assessoria jurídica.
- Não há processador de pagamentos nem integração WhatsApp ativa.


## Versão com identidade visual e seleção múltipla de categorias

**Executar / atualizar**

1. `composer install --no-dev` (ou use a pasta `vendor/` incluída).
2. Faça cópia de segurança da base de dados e execute `php bin/migrate.php` — aplica `002_multi_category_requests` (cria `customer_request_categories`, adiciona `request_assignments.category_id` e preenche os pedidos antigos).
3. Reverter (se necessário): `php bin/rollback.php 002_multi_category_requests`. As categorias extra de pedidos feitos depois da migração deixam de ser registadas; a categoria principal mantém-se.
4. Botão «Área profissional»: oculto por omissão. O acesso continua em `/login`. Para o mostrar, defina `SHOW_PROFESSIONAL_LINK=true` no `.env`.

**Regras de distribuição**

- Um pedido do cliente é sempre um único pedido; as categorias escolhidas ficam em `customer_request_categories` (a primeira é a categoria principal em `customer_requests.category_id`).
- O administrador só consegue encaminhar um pedido a fornecedores aprovados cuja categoria faz parte do pedido (validado no servidor). Cada atribuição guarda a categoria da tarefa (`request_assignments.category_id`).
- O fornecedor vê apenas a categoria da sua tarefa. O cliente vê todas as categorias.
- Há no máximo um negócio ativo por categoria do pedido; a comissão usa a categoria da tarefa (regras financeiras inalteradas). O pedido fica «confirmado» quando todas as categorias têm negócio.
- Tipografia: Playfair Display (títulos) + Inter (texto), alojadas em `public/assets/fonts` (licença OFL).
