# Savitri Leads

Plugin WordPress que coloca um formulário de captação nas landing pages da Savitri e guarda
cada lead numa **planilha própria dentro do WordPress** — sem Google Sheets, sem Apps Script,
sem webhook e sem credencial de terceiros.

Cada envio passa por três etapas, nesta ordem:

1. **Grava na planilha do WordPress** (tabela `wp_sv_leads`). Feita essa etapa, o lead está salvo.
2. **Envia e-mail** para o endereço configurado, com o lead no assunto e no `Reply-To`.
3. Se a gravação falhar, o e-mail ainda sai e o lead fica numa fila de emergência.

Falha no e-mail não invalida o envio para o visitante: ele já está na planilha.

## O formulário

Colocado em qualquer página pelo shortcode:

```
[savitri_leads]
```

Parâmetros opcionais:

```
[savitri_leads source="planilhas-inteligentes-form-topo" titulo="Receba seu diagnóstico" subtitulo="Preencha os dados."]
```

Campos: nome, e-mail, WhatsApp, empresa, faturamento anual, indicador de interesse e uma
mensagem opcional. O `source` é gravado junto com o lead, então dá para saber de qual
formulário da página ele veio.

Proteções: nonce, honeypot invisível (robô recebe "sucesso falso" e nada é gravado), limite de
5 envios por IP a cada 10 minutos e sanitização campo por campo, com validação de e-mail e de
WhatsApp com DDD.

O CSS do formulário só é carregado em páginas que realmente têm o shortcode.

## A planilha

Um menu **Leads** no wp-admin. Tabela própria em vez de posts: aguenta milhares de linhas e
mantém a listagem rápida.

- Cartões com a contagem por situação: novo, contatado, qualificado, ganho, perdido
- Busca por nome, e-mail, empresa ou telefone
- Filtro por período (de/até)
- Detalhe do lead com tudo que foi enviado, WhatsApp como link direto e anotação interna
- Exportação em CSV respeitando o filtro ativo (separador `;` e BOM, para o Excel abrir os acentos)

## Instalação

1. Instale o zip em Plugins → Adicionar novo → Enviar plugin, ou copie a pasta para `wp-content/plugins`
2. Ative. A tabela é criada na ativação e recriada quando a versão do esquema muda
3. Em **Configurações → Savitri Leads**, informe o e-mail que recebe cada lead
4. Cole `[savitri_leads]` na página

## Estrutura

```
savitri-leads.php                  cabeçalho, ativação e upgrade do esquema
includes/class-sv-leads-store.php  tabela, consultas, paginação e exportação
includes/class-sv-leads-fields.php definição, sanitização e validação dos campos
includes/class-sv-leads-handler.php recebimento do POST: nonce, honeypot, limite, gravação
includes/class-sv-leads-notify.php e-mail de notificação
includes/class-sv-leads-form.php   shortcode e HTML do formulário
includes/class-sv-leads-admin.php  tela de leads e configurações
assets/                            CSS do formulário e do admin
landing/                           landing page da Savitri (HTML, CSS e template)
tests/                             suíte sem dependência de WordPress
```

A pasta `landing/` é o material da landing page *Planilhas Inteligentes* que usa este plugin:
o HTML do conteúdo, o CSS e o template `landing.php` do tema filho (página sem cabeçalho e
rodapé, em largura total).

## Desenvolvimento

```bash
php tests/run.php     # 161 asserções, sem WordPress instalado
./build.sh            # gera o zip de instalação em artifacts/
```

Os testes usam stubs mínimos do WordPress e um `$wpdb` falso que confere a contagem de
parâmetros de cada `prepare()`. Cobrem:

- validação de campos (obrigatórios, e-mail, WhatsApp com DDD, XSS, truncamento, select fora da lista)
- segurança do SQL: escape da busca, `orderby`/`order` por lista branca, paginação, situação inválida
- o envio completo: redirecionamento, gravação, e-mail, honeypot, nonce, limite por IP
- falha da tabela (lead não se perde) e falha do e-mail (envio continua válido)
- o HTML do formulário e as mensagens de status

## Banco de dados

Tabela `wp_sv_leads`:

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | bigint unsigned | chave primária |
| `created_at` | datetime | UTC |
| `name` | varchar(190) | |
| `email` | varchar(190) | indexado |
| `phone` | varchar(40) | |
| `company` | varchar(190) | |
| `size` | varchar(40) | faixa de faturamento |
| `interest` | varchar(40) | indicador escolhido |
| `message` | text | opcional |
| `source` | varchar(120) | qual formulário da página |
| `page_url` | varchar(255) | |
| `ip` | varchar(64) | |
| `agent` | varchar(255) | user agent |
| `status` | varchar(20) | `novo` por padrão, indexado |
| `notes` | text | anotação interna |

## Licença

GPL-3.0-or-later.
