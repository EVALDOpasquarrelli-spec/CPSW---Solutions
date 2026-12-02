# LIRANDZU — Resultados e critérios pendentes

> Estados: `[ ]` por implementar; só alterar para `[x]` com evidência verificável do resultado. O sistema não se considera concluído enquanto os critérios aplicáveis continuarem pendentes.

## [ ] Portal público, catálogo, fornecedores e pedidos sem conta
- A página inicial apresenta a LIRANDZU, a proposta de valor, a intermediação, as categorias, fornecedores em destaque, galeria, chamadas para ação e formulário de pedido.
- O catálogo e as categorias são administráveis; incluir vestidos/fatos, fotografia/vídeo, decoração, catering/alimentação, bolos/pastelaria, espaços, música/DJ, beleza/maquilhagem, floristas, convites/papelaria, transporte e organização/assessoria.
- Perfis públicos mostram nome comercial, logótipo/fotografia, descrição, categoria, serviços, portefólio, localização geral, informação autorizada e avaliações apenas se implementadas. Só fornecedores aprovados aparecem. Não exibir contacto privado, morada pessoal ou link direto.
- O pedido público recolhe nome, e-mail, telefone, categoria, descrição, localização, data, orçamento opcional, anexos opcionais, consentimento/aceitação dos termos e política; gera referência única e permite consultar estado sem conta com verificação adicional.
- A interface é responsiva, em português, com a paleta indicada no requisito e sem afirmar fornecedor/dado de demonstração como real.

## [ ] Conta, aprovação e painel do fornecedor
- Registo direto e registo assistido pela equipa cobrem empresa/profissional, representante, NUIT quando aplicável, e-mail, telefone, localização, categoria, descrição, experiência, portefólio, imagem/logótipo e documentos comerciais/identificação quando necessários. Cada novo fornecedor começa `PENDENTE`; apenas aprovados surgem no catálogo.
- Autenticação e gestão de conta permitem ao fornecedor consultar estado, gerir perfil, serviços e portefólio; alterações sensíveis podem aguardar aprovação administrativa.
- Painel mostra resumo/estado, perfil/serviços/portefólio, atribuições recebidas, propostas, negócios confirmados, histórico, obrigações financeiras e notificações.
- O fornecedor só consulta pedidos atribuídos e os dados operacionais autorizados; pode declarar disponibilidade, recusar com justificação, submeter/atualizar proposta quando permitido e consultar seu estado. Não vê contactos privados do cliente e não o contacta diretamente.
- A área financeira mostra negócios confirmados, comissões/taxas aplicáveis, pagamentos, pendências e histórico; condições comerciais são configuráveis pela administração.

## [ ] Administração, pessoas, categorias e pedidos
- Área administrativa protegida aplica funções/permissões e apresenta indicadores: pedidos recebidos/novos/em análise/encaminhados, propostas, negociações, negócios, fornecedores registados/pendentes, volume, comissões previstas e receitas recebidas, além de gráficos/estatísticas.
- Administração pesquisa/filtra pedidos, valida dados, pede esclarecimentos ao cliente, atribui a um ou mais fornecedores, altera atribuições, acompanha respostas, encerra pedido e guarda observações internas.
- Gestão de fornecedores permite consultar, aprovar/rejeitar, suspender/reativar, editar, gerir categorias/documentos/portefólios e aprovar alterações pendentes, consultar histórico/desempenho.
- Administração gere categorias e contas/permissões; regista ações administrativas auditáveis.

## [ ] Intermediação, propostas, negociações e comunicação segregada
- Fluxo: cliente submete; sistema cria referência; equipa analisa; equipa seleciona e encaminha a fornecedores; fornecedores declaram disponibilidade/recusa e enviam proposta à LIRANDZU; a equipa revê/ajusta e encaminha ao cliente; cliente aceita/recusa/contrapropõe; equipa transmite resposta ao fornecedor; o ciclo termina em decisão final e acordo ou encerramento. Cada etapa tem estado/histórico.
- Não há chat direto cliente–fornecedor, acesso a contactos privados nem botões de WhatsApp/telefone/e-mail diretos. Toda comunicação é mediada.
- Administração envia mensagens separadas a cliente e fornecedor, recebe respostas, associa mensagens a pedidos e consulta histórico; notas internas são privadas e nunca encaminhadas automaticamente à outra parte.
- Cliente consulta proposta/estado e aceita, recusa ou contrapropõe através da experiência segura de acompanhamento; a resposta aguarda mediação da LIRANDZU. Notificações automáticas não abrem canal direto.

## [ ] Negócios, documentos, reclamações e obrigações financeiras
- Confirmar acordo cria registo de negócio associado a pedido/fornecedor com valor, datas, estado, condições, contrato/anexos quando existirem, histórico, cancelamentos e reclamações. Prever geração de PDF quando configurada.
- Administração configura percentagem, taxa fixa de adesão/negócio, modelos alternativos e exceções por categoria/fornecedor; cada regra pode ser ativada/desativada. 10% e 1.000 MZN são referências ainda não aprovadas, não podem ser regra definitiva. Guardar a regra/cálculo aplicado em cada negócio sem recalcular negócios antigos ao editar configurações; suportar cancelamento, reembolso e ajuste.
- Registar pagamentos/despesas quando aplicável, consultar pendências/receitas, relatórios e exportação financeira; nenhum pagamento ou integração real é simulado.

## [ ] Segurança, dados, base de dados e uploads
- Criar modelo relacional normalizado, chaves estrangeiras, índices, migrations e scripts de instalação/atualização para users, roles/permissões, fornecedores/documentos/serviços/categorias/portfólio, pedidos/atribuições/propostas/negociações, mensagens/notas, negócios/contratos/pagamentos/regras/transações, notificações/avaliações/auditoria/configuração ou equivalentes justificados.
- `password_hash`/`password_verify`; PDO/prepared statements; escapar saída contra XSS; CSRF; validação em servidor; sessões controladas e regeneradas após login; limitação de tentativas; RBAC e proteção de rotas; upload com validação de extensão/MIME, nomes seguros e armazenamento protegido; erros sem dados sensíveis; segredos somente em ambiente; não expor dados pessoais/financeiros; trilho de auditoria.
- Proteção crítica: cliente não consegue aceder a contactos privados de fornecedor; fornecedor não consegue aceder a contactos privados de cliente; manipular URL/API/formulário não permite canal nem acesso direto entre as partes.

> Progresso parcial verificado (2026-11-24): o código bloqueia formatos comuns de e-mail, telefone, domínio/URL, redes sociais e morada em campos públicos ou mensagens encaminhadas; diretório/perfil públicos ocultam texto inseguro; rotas do fornecedor filtram por identidade e atribuição, a morada detalhada do evento não é enviada ao fornecedor, uploads são verificados por origem/MIME e armazenados fora do document root, e os 15 endpoints POST passam por verificação CSRF estática. `composer check` passou e `composer test` executou 20 verificações sem base de dados; GET público de Preview respondeu 200. Isto não prova isolamento ponta a ponta: continuam pendentes testes de integração entre contas, tentativa de manipulação de IDs, validação das migrations e controlo real de acesso a anexos. Nenhuma migration nem dado foi escrito na base partilhada.

## [ ] Notificações, relatórios, instalação e documentação
- Preparar notificação de e-mail e notificação interna/alertas para pedido, proposta, aprovação, pagamento e mudança de estado. Preparar ponto de integração WhatsApp Business API sem afirmar integração real sem credenciais válidas; nunca permitir chat direto entre as partes.
- Relatórios de pedidos por período/categoria, fornecedores por categoria/estado, propostas, negócios, comissões, pagamentos e desempenho da intermediação; exportação PDF/Excel onde tecnicamente adequado.
- Entregar fonte, SQL/migrations, `.env.example`, instalação XAMPP, Docker opcional, método seguro de primeiro administrador, manual dos três portais, documentação técnica, relatório de testes, funcionalidades realmente concluídas e dependências/credenciais externas pendentes. Não publicar segredos nem credenciais comuns.

> Progresso parcial de integracao local (2026-11-30): foi criada a base isolada `lirandzu_test` em MariaDB 10.4.32; a migration `001_initial` aplicou. No fluxo HTTP com dados sinteticos, o fornecedor autenticado viu apenas o pedido atribuido e sem contactos do cliente; a resposta valida gravou estado, mensagem mediada, notificacao e auditoria; uma mensagem com e-mail privado foi rejeitada sem gravacao. A base de teste permanece local para inspecao. O teste nao cobre concorrencia simultanea nem os restantes fluxos ponta a ponta.

## [ ] Garantia de qualidade e prontidão limitada
- Executar e documentar testes de registo/aprovação/login/logout/recuperação de palavra-passe, pedido público e consulta segura, atribuição, proposta, negociação, confirmação, finanças, permissões, upload, responsividade, segurança e integridade relacional; criar automação quando possível e corrigir defeitos reproduzíveis.
- Validar isolamento de contactos e impossibilidade de comunicação direta por URLs, APIs, formulários e pedidos manipulados. Relatar distintamente testes realmente executados, dependências não configuradas e limitações; não declarar produção ou segurança certificada sem evidência.
