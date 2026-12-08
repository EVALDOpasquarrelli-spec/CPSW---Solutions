# Segurança — requisitos de implementação

- Manter `.env` fora do controlo de versões.
- Servir apenas a pasta `public` como document root em produção.
- HTTPS obrigatório em produção; cookies Secure, HttpOnly e SameSite.
- CSRF em todos os formulários com alteração de estado.
- PDO prepared statements; nunca concatenar input em SQL.
- Passwords e PINs armazenados apenas como hashes.
- Referências não substituem PIN; respostas de tracking são genéricas.
- Implementar rate limiting por IP e identidade antes de expor o serviço publicamente.
- Registar eventos de segurança sem guardar passwords, OTP, tokens ou segredos.
- MFA obrigatório para administradores e Super Admin.
- Super Admin único; nenhum subordinado pode criar ou promover outro Super Admin.
- Uploads privados fora do document root, limite inicial 5 MiB, validação MIME/extensão e nomes aleatórios.
- Pagamentos só através de PSP contratado e integração validada; confirmar por webhook assinado, idempotente e reconciliável.
- Não activar email, WhatsApp, IA ou pagamentos sem configuração explícita e testes.
- Antes de produção: revisão de código, testes de autorização, backup/restore e avaliação jurídica local.
