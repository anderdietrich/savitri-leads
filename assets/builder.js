/**
 * Construtor do formulário: adicionar, mover, remover e prévia ao vivo.
 *
 * Sem depender de nome de evento, como o resto dos scripts deste site: o
 * combinador do LiteSpeed reescreve DOMContentLoaded no bundle.
 *
 * @package savitri-leads
 */
( function () {
	'use strict';

	var lista, modelo, contador;

	function tiposComOpcoes() {
		return [ 'select', 'radio', 'checkbox-group' ];
	}

	function tiposComMascara() {
		return [ 'text', 'tel' ];
	}

	function tiposComExemplo() {
		return [ 'text', 'email', 'tel', 'number', 'date', 'url', 'textarea' ];
	}

	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s == null ? '' : s;
		return d.innerHTML;
	}

	/* ---------- pr��via ---------- */

	function renderPreview() {
		var alvo = document.getElementById( 'sv-bp-campos' );
		if ( ! alvo ) { return; }

		var html = '';

		Array.prototype.forEach.call( lista.querySelectorAll( '.sv-builder-item' ), function ( item ) {
			var rotulo = item.querySelector( '[data-campo-rotulo]' ).value.trim() || 'Campo';
			var tipo = item.querySelector( '[data-campo-tipo]' ).value;
			var exemplo = ( item.querySelector( '[name$="[exemplo]"]' ) || {} ).value || '';
			var mascara = ( item.querySelector( '[name$="[mascara]"]' ) || {} ).value || '';
			var opcoes = ( item.querySelector( '[name$="[opcoes_txt]"]' ) || {} ).value || '';
			var obrigado = ( item.querySelector( '[name$="[obrigado]"]' ) || {} ).checked;
			var ajuda = ( item.querySelector( '[name$="[ajuda]"]' ) || {} ).value || '';
			var full = ( item.querySelector( '[name$="[tamanho]"]' ) || {} ).value === 'cheio';
			var estrela = obrigado ? ' <span class="sv-lead__req">*</span>' : '';
			var mask = mascara ? ' data-mask="' + esc( mascara ) + '"' : '';
			var ph = exemplo ? ' placeholder="' + esc( exemplo ) + '"' : '';
			var req = obrigado ? ' required' : '';

			html += '<div class="sv-field' + ( full ? ' sv-field--full' : '' ) + '">';

			if ( tipo === 'checkbox' ) {
				html += '<label class="sv-bp-opcao"><input type="checkbox"' + req + '> ' + esc( rotulo ) + estrela + '</label>';
			} else {
				html += '<label>' + esc( rotulo ) + estrela + '</label>';

				if ( tipo === 'select' ) {
					html += '<select><option>Selecione…</option>';
					opcoes.split( ',' ).forEach( function ( o ) {
						o = o.trim();
						if ( o ) { html += '<option>' + esc( o ) + '</option>'; }
					} );
					html += '</select>';
				} else if ( tipo === 'radio' || tipo === 'checkbox-group' ) {
					html += '<span class="sv-bp-opcoes">';
					opcoes.split( ',' ).forEach( function ( o ) {
						o = o.trim();
						if ( o ) {
							html += '<label class="sv-bp-opcao"><input type="' + ( tipo === 'radio' ? 'radio' : 'checkbox' ) + '"> ' + esc( o ) + '</label>';
						}
					} );
					html += '</span>';
				} else if ( tipo === 'textarea' ) {
					html += '<textarea rows="3"' + ph + req + '></textarea>';
				} else {
					var t = [ 'number', 'date', 'url', 'email', 'tel' ].indexOf( tipo ) >= 0 ? tipo : 'text';
					html += '<input type="' + t + '"' + ph + mask + req + '>';
				}
			}

			if ( ajuda ) {
				html += '<span class="sv-lead__help">' + esc( ajuda ) + '</span>';
			}

			html += '</div>';
		} );

		alvo.innerHTML = html;
		aplicarMascaras( alvo );
	}

	/* ---------- máscaras na prévia ---------- */

	var mascaras = {
		cpf: function ( v ) {
			return v.replace( /\D/g, '' ).slice( 0, 11 ).replace( /(\d{3})(\d)/, '$1.$2' ).replace( /(\d{3})(\d)/, '$1.$2' ).replace( /(\d{3})(\d{1,2})$/, '$1-$2' );
		},
		cnpj: function ( v ) {
			return v.replace( /\D/g, '' ).slice( 0, 14 ).replace( /^(\d{2})(\d)/, '$1.$2' ).replace( /^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3' ).replace( /\.(\d{3})(\d)/, '.$1/$2' ).replace( /(\d{4})(\d)/, '$1-$2' );
		},
		tel: function ( v ) {
			v = v.replace( /\D/g, '' ).slice( 0, 11 );
			if ( v.length <= 10 ) {
				return v.replace( /(\d{2})(\d)/, '($1) $2' ).replace( /(\d{4})(\d)/, '$1-$2' );
			}
			return v.replace( /(\d{2})(\d)/, '($1) $2' ).replace( /(\d{5})(\d)/, '$1-$2' );
		},
		cep: function ( v ) {
			return v.replace( /\D/g, '' ).slice( 0, 8 ).replace( /(\d{5})(\d)/, '$1-$2' );
		},
		data: function ( v ) {
			return v.replace( /\D/g, '' ).slice( 0, 8 ).replace( /(\d{2})(\d)/, '$1/$2' ).replace( /(\d{2})(\d)/, '$1/$2' );
		},
		moeda: function ( v ) {
			v = v.replace( /\D/g, '' );
			if ( ! v ) { return ''; }
			v = ( parseInt( v, 10 ) / 100 ).toFixed( 2 ) + '';
			v = v.replace( '.', ',' ).replace( /(\d)(?=(\d{3})+(?!\d))/g, '$1.' );
			return 'R$ ' + v;
		}
	};

	function aplicarMascaras( raiz ) {
		Array.prototype.forEach.call( raiz.querySelectorAll( '[data-mask]:not([data-mask-ok])' ), function ( el ) {
			var tipo = el.getAttribute( 'data-mask' );
			if ( ! mascaras[ tipo ] ) { return; }
			el.setAttribute( 'data-mask-ok', '1' );
			el.addEventListener( 'input', function ( e ) {
				e.target.value = mascaras[ tipo ]( e.target.value );
			} );
		} );
	}

	/* ---------- linhas que dependem do tipo ---------- */

	function ajustarLinhas( item ) {
		var tipo = item.querySelector( '[data-campo-tipo]' ).value;
		var opc = tiposComOpcoes().indexOf( tipo ) >= 0;
		var mask = tiposComMascara().indexOf( tipo ) >= 0;
		var ph = tiposComExemplo().indexOf( tipo ) >= 0;

		[ [ 'opcoes', opc ], [ 'mascara', mask ], [ 'exemplo', ph ] ].forEach( function ( par ) {
			var linha = item.querySelector( '[data-linha="' + par[ 0 ] + '"]' );
			if ( linha ) { linha.hidden = ! par[ 1 ]; }
		} );

		var nome = item.querySelector( '.sv-builder-item__nome' );
		var rotulo = item.querySelector( '[data-campo-rotulo]' ).value.trim();
		if ( nome ) { nome.textContent = rotulo || 'Novo campo'; }

		var tag = item.querySelector( '.sv-tag' );
		if ( tag && ! tag.classList.contains( 'sv-tag--fixo' ) ) {
			var sel = item.querySelector( '[data-campo-tipo]' );
			tag.textContent = sel.options[ sel.selectedIndex ] ? sel.options[ sel.selectedIndex ].text : tipo;
		}
	}

	/* ---------- ações ---------- */

	function novoCampo() {
		if ( ! modelo ) { return; }

		var i = '__i__' + ( contador++ );
		var html = modelo.innerHTML.replace( /__i__/g, i );

		var caixa = document.createElement( 'div' );
		caixa.innerHTML = html.trim();

		var item = caixa.firstElementChild;
		lista.appendChild( item );

		ajustarLinhas( item );
		renderPreview();

		var primeiro = item.querySelector( '[data-campo-rotulo]' );
		if ( primeiro ) { primeiro.focus(); }
	}

	function mover( item, dir ) {
		var irmao = dir < 0 ? item.previousElementSibling : item.nextElementSibling;
		if ( ! irmao ) { return; }

		if ( dir < 0 ) {
			lista.insertBefore( item, irmao );
		} else {
			lista.insertBefore( irmao, item );
		}

		renderPreview();
	}

	/* ---------- inicialização ---------- */

	function iniciar() {
		lista = document.getElementById( 'sv-builder-list' );
		modelo = document.getElementById( 'sv-builder-modelo' );

		if ( ! lista || lista.dataset.svPronto ) { return; }
		lista.dataset.svPronto = '1';
		contador = lista.querySelectorAll( '.sv-builder-item' ).length + 1;

		var botao = document.getElementById( 'sv-builder-novo' );

		if ( botao ) {
			botao.addEventListener( 'click', novoCampo );
		}

		lista.addEventListener( 'click', function ( e ) {
			var alvo = e.target.closest( '[data-acao]' );
			if ( ! alvo ) { return; }

			var item = alvo.closest( '.sv-builder-item' );
			if ( ! item ) { return; }

			var acao = alvo.getAttribute( 'data-acao' );

			if ( 'remover' === acao ) {
				if ( lista.querySelectorAll( '.sv-builder-item' ).length < 2 ) {
					window.alert( 'O formulário precisa de pelo menos um campo.' );
					return;
				}
				item.parentNode.removeChild( item );
				renderPreview();
			} else if ( 'subir' === acao ) {
				mover( item, -1 );
			} else if ( 'descer' === acao ) {
				mover( item, 1 );
			}
		} );

		lista.addEventListener( 'input', function ( e ) {
			var item = e.target.closest( '.sv-builder-item' );
			if ( ! item ) { return; }

			if ( e.target.matches( '[data-campo-rotulo]' ) ) {
				ajustarLinhas( item );
			}

			renderPreview();
		} );

		lista.addEventListener( 'change', function ( e ) {
			var item = e.target.closest( '.sv-builder-item' );
			if ( ! item ) { return; }

			if ( e.target.matches( '[data-campo-tipo]' ) ) {
				ajustarLinhas( item );
			}

			renderPreview();
		} );

		// Textos do topo espelhados na prévia.
		Array.prototype.forEach.call( document.querySelectorAll( '[data-espelha]' ), function ( campo ) {
			var espelho = document.querySelector( '.sv-bp-' + ( campo.getAttribute( 'data-espelha' ) === 'titulo' ? 'titulo' : ( campo.getAttribute( 'data-espelha' ) === 'subtitulo' ? 'sub' : 'botao' ) ) );
			if ( ! espelho ) { return; }

			campo.addEventListener( 'input', function () {
				espelho.textContent = campo.value;
			} );
		} );

		Array.prototype.forEach.call( lista.querySelectorAll( '.sv-builder-item' ), ajustarLinhas );
		renderPreview();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', iniciar );
		window.setTimeout( iniciar, 1200 );
	} else {
		iniciar();
	}
}() );
