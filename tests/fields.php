<?php
/**
 * Casos de validação de campos.
 */

group( 'Validação de campos' );

$r = sv_leads_clean( $valid );
ok( ! $r['errors'], 'lead completo passa sem erros', print_r( $r['errors'], true ) );
eq( 'anderson@empresa.com.br', $r['data']['email'], 'e-mail normalizado em minúsculas' );
eq( '(41) 99999-9999', $r['data']['phone'], 'telefone preservado' );

$r = sv_leads_clean( array_merge( $valid, array( 'email' => 'nao-e-email' ) ) );
ok( isset( $r['errors']['email'] ), 'e-mail inválido é recusado' );

$r = sv_leads_clean( array_merge( $valid, array( 'phone' => '9999' ) ) );
ok( isset( $r['errors']['phone'] ), 'telefone sem DDD é recusado' );

$r = sv_leads_clean( array_merge( $valid, array( 'phone' => '4199999999' ) ) );
ok( ! isset( $r['errors']['phone'] ), 'telefone com 10 dígitos passa' );

$r = sv_leads_clean( array_merge( $valid, array( 'name' => '   ' ) ) );
ok( isset( $r['errors']['name'] ), 'nome vazio é recusado' );

$r = sv_leads_clean( array_merge( $valid, array( 'company' => '' ) ) );
ok( isset( $r['errors']['company'] ), 'empresa vazia é recusada' );

$r = sv_leads_clean( array_merge( $valid, array( 'size' => '' ) ) );
ok( isset( $r['errors']['size'] ), 'faturamento vazio é recusado' );

$r = sv_leads_clean( array_merge( $valid, array( 'interest' => '' ) ) );
ok( isset( $r['errors']['interest'] ), 'interesse vazio é recusado' );

$r = sv_leads_clean( array_merge( $valid, array( 'message' => '' ) ) );
ok( ! isset( $r['errors']['message'] ), 'mensagem é opcional' );

// Valor de select que não existe é descartado (não entra lixo no banco).
$r = sv_leads_clean( array_merge( $valid, array( 'interest' => 'inventado' ) ) );
eq( '', $r['data']['interest'], 'opção inventada no select é zerada' );
ok( isset( $r['errors']['interest'] ), 'opção inventada vira campo obrigatório vazio' );

// XSS e HTML.
$r = sv_leads_clean( array_merge( $valid, array( 'name' => '<script>alert(1)</script>João' ) ) );
ok( false === strpos( $r['data']['name'], '<script' ), 'tag script removida do nome' );
ok( false !== strpos( $r['data']['name'], 'João' ), 'texto legítimo preservado' );

$r = sv_leads_clean( array_merge( $valid, array( 'message' => "linha 1\n<b>linha 2</b>" ) ) );
ok( false === strpos( $r['data']['message'], '<b>' ), 'tag removida da mensagem' );
ok( false !== strpos( $r['data']['message'], "\n" ), 'quebra de linha preservada na mensagem' );

$r = sv_leads_clean( array_merge( $valid, array( 'name' => str_repeat( 'a', 500 ) ) ) );
ok( mb_strlen( $r['data']['name'] ) <= 120, 'nome longo é truncado em 120' );

// Array no lugar de string (tentativa de injetar estrutura).
$r = sv_leads_clean( array_merge( $valid, array( 'name' => array( 'x' => 'y' ) ) ) );
eq( '', $r['data']['name'], 'array enviado como nome vira vazio' );
ok( isset( $r['errors']['name'] ), 'array no nome cai na obrigatoriedade' );

// Trim em todos os campos.
$r = sv_leads_clean( array_merge( $valid, array( 'company' => '  Empresa  ' ) ) );
eq( 'Empresa', $r['data']['company'], 'espaços nas pontas removidos' );

// Rótulos legíveis.
eq( 'Fluxo de caixa projetado', sv_leads_option_label( 'interest', 'fluxo-caixa' ), 'rótulo do interesse traduzido' );
eq( 'R$ 2 a 10 milhões', sv_leads_option_label( 'size', '2m-10m' ), 'rótulo do faturamento traduzido' );
eq( 'x', sv_leads_option_label( 'interest', 'x' ), 'valor desconhecido volta como veio' );

group( 'Rótulos do admin' );

eq( 'Nome', sv_leads_admin_label( 'name' ), 'rótulo curto do nome no admin' );
eq( 'Faturamento', sv_leads_admin_label( 'size' ), 'rótulo curto do faturamento no admin' );
eq( 'Mensagem', sv_leads_admin_label( 'message' ), 'rótulo curto da mensagem no admin' );
eq( 'WhatsApp', sv_leads_admin_label( 'phone' ), 'telefone aparece como WhatsApp' );
eq( 'inexistente', sv_leads_admin_label( 'inexistente' ), 'chave desconhecida volta como veio' );

// O formulário público continua com o texto conversacional.
$f = sv_leads_fields();
eq( 'Seu nome', $f['name']['label'], 'formulário mantém "Seu nome"' );
eq( 'Conte brevemente seu cenário', $f['message']['label'], 'formulário mantém a pergunta completa' );
