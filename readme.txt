=== Savitri Leads ===
Contributors: anderson
Tags: leads, form, landing page, crm, planilha
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 2.4.2
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Formulário de captação que guarda cada lead numa planilha própria dentro do WordPress,
com envio de e-mail, quadro por situação, busca, filtro por data e exportação para CSV.

== Descrição ==

Plugin de uso próprio para as landing pages da Savitri. O formulário é colocado em qualquer
página pelo shortcode `[savitri_leads]` e cada envio passa por três etapas, nesta ordem:

1. **Grava na planilha do WordPress** (tabela `wp_sv_leads`). Feita essa etapa, o lead está salvo.
2. **Envia um e-mail** para o endereço configurado, com o lead no assunto e no `Reply-To`.
3. Se a gravação falhar, o e-mail ainda é enviado e o lead fica numa fila de emergência.

Falha no e-mail não invalida o envio para o visitante: ele já está na planilha.

Nada de serviço externo — não há dependência de Google Sheets, Apps Script, webhook ou
credencial de terceiros. O e-mail sai pelo `wp_mail()` e usa o provedor que o site já tiver.

== A planilha ==

Um menu **Leads** no wp-admin. A tabela é própria (e não posts), o que mantém a listagem rápida
com milhares de linhas e permite ordenar, filtrar e exportar sem pesar o site.

- Cartões com a contagem por situação: novo, contatado, qualificado, ganho, perdido
- Busca por nome, e-mail, empresa ou telefone
- Filtro por período (de/até)
- Detalhe do lead com tudo que foi enviado, WhatsApp como link direto e anotação interna
- Exportação em CSV respeitando o filtro ativo (separador `;` e BOM, para o Excel abrir os acentos)

== Instalação ==

1. Envie a pasta `savitri-leads` para `wp-content/plugins` (ou instale o zip em Plugins → Adicionar novo → Enviar plugin)
2. Ative o plugin. A tabela é criada na ativação e recriada automaticamente quando a versão do esquema muda
3. Em Configurações → Savitri Leads, informe o e-mail que recebe cada lead
4. Cole `[savitri_leads]` na página desejada

Parâmetros do shortcode: `source` (origem do lead), `titulo` e `subtitulo`.

== Desenvolvimento ==

```bash
php tests/run.php     # 161 asserções, sem precisar de WordPress instalado
./build.sh            # gera o zip de instalação em artifacts/
```

Os testes rodam contra stubs mínimos do WordPress e um `$wpdb` falso que valida a contagem de
parâmetros de cada `prepare()`. Cobrem validação de campos, segurança do SQL (escape da busca,
lista branca de `orderby`, paginação), o envio completo, honeypot, limite por IP, falha da tabela
e o HTML do formulário.

== Changelog ==

= 2.4.2 =
* Atualização pelo GitHub: o plugin passa a conferir o nome da pasta dentro do .zip antes de instalar e a substituir a pasta do plugin instalado, em vez de criar uma nova. Era o que fazia a versão nova aparecer ao lado da antiga, obrigando a desativar e excluir à mão quando o zip vinha com outro nome de pasta.

= 2.4.1 =
* Ícone do menu Savitri: a logo entra como máscara pintada com a cor do item, em 20px, do tamanho dos outros ícones do painel. Antes, quando quem registrava o menu era outro plugin, a logo aparecia grande e escura.

= 2.4.0 =
* O formulário passou a ser editável: tela Savitri > Leads > Formulário, com campos, ordem, textos, máscaras (CPF, CNPJ, telefone, CEP, data, moeda), obrigatoriedade e prévia ao vivo no padrão do painel.
* Campos criados além das colunas da planilha vão para a coluna "extra" da tabela e aparecem no detalhe do lead.

= 2.3.4 =
* Avisos do painel no mesmo desenho do Bridge: os recados de outros plugins (cache, atualizações) sobem para o topo da tela, com X para fechar.
* Pílula de versão no cabeçalho: "Atualizado" / "Atualização pendente" / "Sem verificação" e o botão de verificar agora.

= 2.3.3 =
* Atualização automática pelo GitHub: o painel passa a avisar quando sai versão nova, com o changelog e o botão de atualizar.

= 2.1.1 =
* Nova situação "Desqualificado", entre Qualificado e Ganho: indicador próprio na
  tela de leads, etiqueta própria e opção no seletor do detalhe
* 243 asserções de teste

= 2.1.0 =
* Painel redesenhado na mesma linguagem visual do Savitri Bridge: cabeçalho escuro,
  pills de estado, indicadores por situação, cards com cabeçalho e tabela própria
* Configurações em duas colunas, com shortcode e proteções à vista
* Ícone próprio no menu do wp-admin
* 227 asserções de teste, incluindo a marcação das telas

= 2.0.0 =
* Planilha própria no WordPress (tabela `wp_sv_leads`), com tela de leads completa
* Removida toda a integração com Google Sheets e Apps Script
* Situação do lead, anotação interna e exportação para CSV

= 1.0.0 =
* Primeira versão: formulário, e-mail e gravação em planilha externa
