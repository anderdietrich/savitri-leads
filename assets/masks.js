/**
 * Máscaras do formulário de captação.
 *
 * Mesmas regras do construtor do painel. Escrever sem depender de nome de
 * evento é de propósito: o combinador do LiteSpeed reescreve DOMContentLoaded
 * no bundle e a inicialização se perde.
 *
 * @package savitri-leads
 */
( function () {
	'use strict';

	var mascaras = {
		cpf: function ( v ) {
			return v.replace( /\D/g, '' ).slice( 0, 11 )
				.replace( /(\d{3})(\d)/, '$1.$2' )
				.replace( /(\d{3})(\d)/, '$1.$2' )
				.replace( /(\d{3})(\d{1,2})$/, '$1-$2' );
		},
		cnpj: function ( v ) {
			return v.replace( /\D/g, '' ).slice( 0, 14 )
				.replace( /^(\d{2})(\d)/, '$1.$2' )
				.replace( /^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3' )
				.replace( /\.(\d{3})(\d)/, '.$1/$2' )
				.replace( /(\d{4})(\d)/, '$1-$2' );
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
			return v.replace( /\D/g, '' ).slice( 0, 8 )
				.replace( /(\d{2})(\d)/, '$1/$2' )
				.replace( /(\d{2})(\d)/, '$1/$2' );
		},
		moeda: function ( v ) {
			v = v.replace( /\D/g, '' );

			if ( ! v ) { return ''; }

			v = ( parseInt( v, 10 ) / 100 ).toFixed( 2 ) + '';
			v = v.replace( '.', ',' );
			v = v.replace( /(\d)(?=(\d{3})+(?!\d))/g, '$1.' );

			return 'R$ ' + v;
		}
	};

	function aplicar( raiz ) {
		var campos = ( raiz || document ).querySelectorAll( '[data-mask]:not([data-mask-pronto])' );

		Array.prototype.forEach.call( campos, function ( el ) {
			var tipo = el.getAttribute( 'data-mask' );

			if ( ! mascaras[ tipo ] ) { return; }

			el.setAttribute( 'data-mask-pronto', '1' );

			el.addEventListener( 'input', function ( e ) {
				e.target.value = mascaras[ tipo ]( e.target.value );
			} );
		} );
	}

	function iniciar() {
		aplicar( document );

		if ( window.MutationObserver ) {
			var obs = new MutationObserver( function () { aplicar( document ); } );
			obs.observe( document.body, { childList: true, subtree: true } );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', iniciar );
		window.setTimeout( iniciar, 1200 );
	} else {
		iniciar();
	}
}() );
