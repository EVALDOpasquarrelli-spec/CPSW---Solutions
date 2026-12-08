# Arquitectura inicial LIRANDZU

## Princípios
- PHP MVC modular, sem framework frontend.
- PDO com prepared statements e MySQL InnoDB/utf8mb4.
- HTML semântico, CSS puro e JavaScript Vanilla.
- Portal Cliente sem conta obrigatória; acesso ao pedido por referência + PIN.
- Fornecedores e equipa interna terão autenticação e autorização por função/permissão.
- Toda a intermediação comercial é conduzida pela LIRANDZU.

## Estrutura
- `app/Controllers`: entrada e coordenação de casos de uso.
- `app/Core`: router, vistas e infraestrutura.
- `app/Support`: helpers transversais.
- `database`: esquema e futuras migrations versionadas.
- `public`: único directório exposto pelo servidor web.
- `resources/views`: templates PHP.
- `storage`: logs, uploads privados e ficheiros não públicos.

## Fluxo de pedido
1. Cliente preenche o formulário sem criar conta.
2. Backend valida CSRF, campos, data e categorias activas.
3. Gera referência aleatória e PIN de seis dígitos.
4. Guarda apenas o hash do PIN.
5. Regista pedido e categorias numa transacção.
6. Mostra referência e PIN uma única vez.
7. Cliente consulta o estado com referência + PIN.

## Próximas etapas
1. Rate limiting persistente e detecção de abuso.
2. Mensagens segregadas cliente/admin/fornecedor.
3. Autenticação, recuperação de acesso e MFA.
4. Fornecedores, documentos, categorias e aprovação.
5. Propostas, acordos, pagamentos e reconciliação.
6. Super Admin e permissões granulares.
7. Auditoria, relatórios, Smart Planner e mapa POI.
