# LIRANDZU — LC CONSULTORIA

Plataforma moçambicana de intermediação de serviços para eventos.

> O seu evento, a nossa dedicação.

## Stack
- PHP 8.3+ (MVC, PDO)
- MySQL 8.0+
- HTML5, CSS3 puro e JavaScript Vanilla
- Fuso horário: Africa/Maputo
- Moeda: MZN (MT)

## Ambientes
1. Portal público e Portal Cliente (sem registo obrigatório para pedido inicial).
2. Portal Fornecedor (conta sujeita a aprovação).
3. Painel Administrativo.
4. Área Super Admin (um único titular principal).

## Instalação local (XAMPP)
1. Clonar/copiar o projecto para `C:\xampp\htdocs\LIRANDZU`.
2. Criar a base de dados `lirandzu` com charset `utf8mb4`.
3. Copiar `.env.example` para `.env` e preencher as credenciais locais.
4. Importar `database/schema.sql` no MySQL.
5. Apontar o DocumentRoot para a pasta `public` ou aceder a `/public` em ambiente local.
6. Garantir permissões de escrita em `storage/logs` e `storage/private`.

## Segurança
- Nunca publicar `.env`, credenciais, uploads privados ou logs.
- O primeiro Super Admin deve ser provisionado por procedimento seguro de instalação; não existe senha padrão.
- Integrações de pagamento, mensagens e IA permanecem desligadas até configuração e validação contratual.
- A interface pública não confirma reservas nem pagamentos automaticamente.

## Estado do projecto
Bootstrap técnico em desenvolvimento. Os módulos comerciais e operacionais serão implementados por fases, com migrations, testes e revisão antes de integração na `main`.
