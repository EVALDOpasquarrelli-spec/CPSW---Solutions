# LIRANDZU — Plano de implementação

## Diagnóstico técnico breve

O único ficheiro entregue foi o prompt de requisitos; não foi encontrado checkout, código PHP, esquema SQL ou projeto anterior `LIRANDZU-MVC`. O projeto gerido foi criado vazio, pelo que não há funcionalidades antigas a preservar. A configuração ativa disponibiliza servidor e base de dados MySQL compatível; o sandbox não tem PHP/Composer pré-instalados. O contrato de contentores aceita um Dockerfile próprio, portanto o produto continuará em PHP e PDO, sem introduzir React, Vue, Angular ou Laravel. A pré-visualização será executada com PHP CLI no porto 3000; o contentor publicado usará PHP 8.2+ e Apache. Instalação XAMPP e execução Docker serão documentadas.

## Abordagem de implementação

Aplicação monolítica modular em PHP 8.2+ (MVC leve, sem framework pesado), HTML5, CSS responsivo e JavaScript modular, Composer apenas para autoload PSR-4 e dependências opcionais. PDO e prepared statements ligam a aplicação ao MySQL 8. O DSN gerido é lido de `DATABASE_URL`; instalação local usa `.env` com base e segredos fora do repositório. Migrations SQL versionadas e executadas explicitamente; `storage` guarda logs e ficheiros privados fora da raiz pública. Os três portais usam o mesmo núcleo e a mesma base de dados.

A identidade dos funcionários e fornecedores usa autenticação de aplicação com `password_hash`/`password_verify`, expiração e rotação de sessão, CSRF, throttling e autorização por roles. O primeiro administrador é criado por comando CLI interativo; não haverá credenciais privilegiadas fixas. O cliente não cria conta: cada pedido recebe uma referência aleatória e um segredo de consulta de uso único exibido apenas após a submissão. O fornecedor vê somente dados operacionais autorizados do pedido atribuído; contactos pessoais, notas internas e comunicações de outra parte ficam inacessíveis no banco de rotas/serialização do portal. A equipa envia mensagens distintas a cada parte; propostas de fornecedor só chegam ao cliente depois de revisão administrativa, e respostas do cliente só são encaminhadas pelo operador.

A regra financeira é configurável e imutável por negócio: taxas, percentuais, valores fixos e ativação por tipo/categoria/fornecedor são definidos no painel, e a fotografia da regra e o cálculo são guardados no negócio. Cobranças não aprovadas começam desativadas. Sem credenciais SMTP, WhatsApp ou pagamento, a aplicação não simula integração: deixa uma caixa de saída/in-app e assinala integração externa não configurada.

## Estrutura principal

- `app/Core/`: router, request/response, sessão, CSRF, validação, permissões e renderização.
- `app/Controllers/`: controladores públicos, cliente, fornecedor e administração.
- `app/Models/`: entidades e repositórios PDO.
- `app/Services/`: intermediação, propostas/negociação, referências, finanças, upload, notificações e auditoria.
- `config/`: ambiente, rotas e políticas de segurança sem segredos reais.
- `database/migrations/`, `database/seeds/`: esquema e dados demonstrativos explicitamente identificados.
- `public/`: front controller, manifesto de rotas e ativos públicos; uploads privados não são servidos diretamente.
- `resources/views/`: layouts, formulários e páginas separadas por portal.
- `storage/private/`, `storage/logs/`: conteúdo protegido, excluído do controlo de versão.
- `tests/`: testes de serviços, autorização e isolamento de dados.
- `docs/`: instalação XAMPP/Docker, manual de portais, modelo de ameaça, testes e dependências externas.
- `Dockerfile`, `docker/`: runtime de publicação com `PORT` configurável.

## Fluxos de produto

1. Homepage, catálogo e perfis somente de fornecedores aprovados, sem dados privados nem botão/canal direto.
2. Formulário público protegido cria pedido sem conta, referência e chave privada de acompanhamento.
3. Fornecedor regista-se como pendente, aguarda aprovação, mantém perfil/portfólio e só acede a atribuições autorizadas.
4. A administração analisa pedidos, atribui fornecedores, pede esclarecimentos, vê propostas, prepara e envia proposta separada ao cliente, medeia contrapropostas e regista decisões.
5. A confirmação cria negócio com condições e fotografia da regra financeira; pagamentos, cancelamentos e reclamações têm registo próprio.
6. Painéis distintos suportam funções/permissões, notas internas, histórico auditável, notificações internas e relatórios/exportação compatível.

## Design

**Movimento:** editorial de luxo romântico contemporâneo, inspirado em convites de casamento de alta-costura e revistas de eventos. **Princípios:** calor humano sem informalidade; conteúdo editorial antes de ornamentos; informação de intermediação explícita; acessibilidade e mobile-first. **Cores:** bordô `#6B1D38` e `#471023` para autoridade/romance, dourado `#D4A340` como acento raro de celebração, rosado `#FFF8F9` e branco para leveza e leitura. **Layout:** landing page narrativa com hero fotográfico amplo, secções em ritmo editorial assimétrico e faixa de categorias/fornecedores; dashboards densos mas legíveis, sem decoração supérflua. **Motivos:** monograma de alianças/roseta geométrica, filetes dourados e pequenos marcadores de progresso do processo mediado. **Interação:** formulários por etapas com rótulos claros, confirmação e mensagens de estado inequívocas; nenhum CTA sugere contacto direto. **Animação:** transições curtas e discretas; respeitar `prefers-reduced-motion`. **Tipografia:** serif elegante (Cormorant Garamond/Georgia) nos títulos e sans legível (Manrope/Arial) no corpo, com tamanhos e contraste responsivos. **Essência:** a intermediária moçambicana que transforma fornecedores de confiança em casamentos bem coordenados; elegante, cuidadosa, discreta. **Voz:** próxima e profissional, nunca promete fornecedor/resultado não confirmado. Exemplos: “O seu dia especial começa com o pedido certo.”; “A LIRANDZU coordena cada passo, consigo e pelo fornecedor.” **Wordmark:** lettering LIRANDZU em caixa alta com emblema original de duas alianças e estrela discreta; assinatura LC CONSULTORIA. **Cor de marca própria:** bordô `#6B1D38`.

## Limites e decisões em aberto

Os 10% e 1.000 MZN são referências não aprovadas: não são valores padrão ativos; regras iniciais ficam configuráveis/inativas e devem ser aprovadas pela administração antes de cobrança real. Credenciais SMTP/WhatsApp/pagamento, textos legais finais, documentos de contratação, políticas de retenção e regras comerciais finais ainda não foram fornecidos. Ficheiros privados e dados reais não serão criados ou publicados para demonstração. Verificação pública de pedido usa referência + segredo aleatório mostrado uma única vez; envio automático do código por e-mail/SMS depende de credenciais de um provedor real. O estado do projeto é código em desenvolvimento, não certificação de segurança nem declaração de prontidão para produção.
