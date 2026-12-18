/*!
 * Universal Voice Search 3.2.0 - speak2web - GPLv2 or later
 *
 * Adds mic buttons to search boxes and an optional floating voice search box.
 * Uses only the browser's own SpeechRecognition API; this script makes no network requests.
 * In browsers without speech recognition (or on non-HTTPS pages) it adds nothing.
 */
( function () {
	'use strict';

	var cfg = window.spkwbUvsConfig;
	var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
	var root = document.documentElement;
	var ua = navigator.userAgent || '';

	// Browsers that expose the API but cannot use it (no speech service behind it).
	var exposedButBroken = !! navigator.brave || /\bOPR\//.test( ua );

	if ( ! cfg || ! SR || ! window.isSecureContext || exposedButBroken ) {
		root.classList.add( 'spkwb-uvs-unsupported' );
		return;
	}

	root.classList.add( 'spkwb-uvs-supported' );

	var t = cfg.i18n || {};
	var MIC_SVG = '<svg viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 15a3 3 0 0 0 3-3V6a3 3 0 1 0-6 0v6a3 3 0 0 0 3 3zm5-3a5 5 0 0 1-10 0H5a7 7 0 0 0 6 6.92V21h2v-2.08A7 7 0 0 0 19 12h-2z"/></svg>';
	var SEARCH_INPUTS = 'input[type="search"], input[name="s"], input.search-field, input.wp-block-search__input';

	var session = null; // Active recognition: { rec, input, btn, text, error, timer }.
	var pairs = []; // Search inputs with their mic button: [ { input, btn } ].
	var fab = null;
	var panel = null;
	var panelInput = null;
	var panelMic = null;
	var panelOpener = null;
	var toast = null;

	function el( tag, className ) {
		var node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		return node;
	}

	function micButton( className ) {
		var btn = el( 'button', 'spkwb-uvs-btn ' + className );
		btn.type = 'button';
		btn.innerHTML = MIC_SVG;
		btn.setAttribute( 'aria-label', t.mic || 'Search by voice' );
		btn.setAttribute( 'aria-pressed', 'false' );
		return btn;
	}

	function say( message, sticky ) {
		if ( ! toast ) {
			toast = el( 'div', 'spkwb-uvs-toast' );
			toast.setAttribute( 'role', 'status' );
			toast.setAttribute( 'aria-live', 'polite' );
			document.body.appendChild( toast );
		}
		window.clearTimeout( toast.spkwbTimer );
		toast.textContent = message || '';
		toast.classList.toggle( 'is-visible', !! message );
		if ( message && ! sticky ) {
			toast.spkwbTimer = window.setTimeout( function () {
				say( '' );
			}, 4000 );
		}
	}

	function setListening( btn, on ) {
		var targets = [ btn ];
		if ( btn === panelMic ) {
			targets.push( fab, panelOpener );
		}
		targets.forEach( function ( node ) {
			if ( ! node ) {
				return;
			}
			node.classList.toggle( 'is-listening', on );
			if ( node.hasAttribute( 'aria-pressed' ) ) {
				node.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				node.setAttribute( 'aria-label', on ? ( t.stop || 'Stop listening' ) : ( t.mic || 'Search by voice' ) );
			}
		} );
	}

	/*
	 * Some engines (Edge, Safari) punctuate dictation like a sentence:
	 * "Chief Executive officer." A trailing period makes WordPress search
	 * for "officer." and find nothing, so drop sentence punctuation at the
	 * ends. Punctuation inside the phrase is kept.
	 */
	function cleanTranscript( text ) {
		return String( text )
			.replace( /^[\s¿¡"'“‘«]+/, '' )
			.replace( /[\s.。．!！?？,，、;；:：…"'”’»]+$/, '' );
	}

	function setValue( input, value ) {
		input.value = value;
		input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	}

	/*
	 * Say the spoken reply ("Let me look this up for you.") with the browser's
	 * own voice, then call done. Nothing is downloaded. done always runs once:
	 * when speech ends, fails, is unsupported, or after a safety timeout.
	 */
	function speakThen( text, done ) {
		var synth = window.speechSynthesis;
		var finished = false;
		function finish() {
			if ( ! finished ) {
				finished = true;
				window.clearTimeout( guard );
				done();
			}
		}
		if ( ! text || ! synth || ! window.SpeechSynthesisUtterance ) {
			done();
			return;
		}
		var guard = window.setTimeout( finish, 4000 );
		try {
			if ( synth.speaking || synth.pending ) {
				synth.cancel();
			}
			var utterance = new window.SpeechSynthesisUtterance( text );
			utterance.lang = cfg.lang || document.documentElement.lang || 'en-US';
			utterance.onend = finish;
			utterance.onerror = finish;
			synth.speak( utterance );
		} catch ( e ) {
			finish();
		}
	}

	function submitSearch( input ) {
		var form = input.form;
		if ( form ) {
			if ( typeof form.requestSubmit === 'function' ) {
				form.requestSubmit();
			} else {
				form.submit();
			}
			return;
		}
		var base = cfg.searchUrl || '/';
		window.location.href = base + ( base.indexOf( '?' ) === -1 ? '?' : '&' ) + 's=' + encodeURIComponent( input.value );
	}

	function stop() {
		if ( session ) {
			try {
				session.rec.stop();
			} catch ( e ) {
				// Already stopped.
			}
		}
	}

	function errorMessage( code ) {
		switch ( code ) {
			case 'not-allowed':
				return t.denied;
			case 'no-speech':
				return t.noSpeech;
			case 'network':
			case 'service-not-allowed':
			case 'language-not-supported':
			case 'audio-capture':
				return t.unavailable;
			default:
				return t.error;
		}
	}

	function listen( input, btn ) {
		if ( session ) {
			stop();
			return;
		}

		var rec;
		try {
			rec = new SR();
		} catch ( e ) {
			say( t.unavailable );
			return;
		}

		rec.lang = cfg.lang || document.documentElement.lang || 'en-US';
		rec.interimResults = true;
		rec.continuous = false;
		rec.maxAlternatives = 1;

		var s = { rec: rec, input: input, btn: btn, text: '', error: null, timer: null };
		session = s;

		rec.onstart = function () {
			setListening( btn, true );
			say( t.listening, true );
		};

		rec.onresult = function ( event ) {
			var text = '';
			for ( var i = 0; i < event.results.length; i++ ) {
				text += event.results[ i ][ 0 ].transcript;
			}
			s.text = cleanTranscript( text );
			setValue( input, s.text );
		};

		rec.onerror = function ( event ) {
			s.error = event.error || 'error';
		};

		rec.onend = function () {
			window.clearTimeout( s.timer );
			session = null;
			setListening( btn, false );

			if ( s.error && 'aborted' !== s.error && ! s.text ) {
				say( errorMessage( s.error ) );
				return;
			}
			if ( ! s.text ) {
				say( t.noSpeech );
				return;
			}
			say( '' );
			setValue( input, s.text );
			input.focus();
			if ( cfg.autoSubmit ) {
				speakThen( cfg.spokenReply, function () {
					submitSearch( input );
				} );
			}
		};

		s.timer = window.setTimeout( stop, Math.max( 5, parseInt( cfg.timeout, 10 ) || 8 ) * 1000 );

		try {
			rec.start();
		} catch ( e ) {
			window.clearTimeout( s.timer );
			session = null;
			say( t.error );
		}
	}

	/* ---------- Mics inside search boxes ---------- */

	function placeMic( pair ) {
		var input = pair.input;
		var btn = pair.btn;
		if ( ! input.offsetParent || input.offsetWidth < 60 ) {
			btn.hidden = true;
			return;
		}
		btn.hidden = false;
		var size = Math.round( Math.min( 34, Math.max( 22, input.offsetHeight - 8 ) ) );
		var rtl = window.getComputedStyle( input ).direction === 'rtl';
		btn.style.width = size + 'px';
		btn.style.height = size + 'px';
		btn.style.top = Math.round( input.offsetTop + ( input.offsetHeight - size ) / 2 ) + 'px';
		btn.style.left = Math.round( rtl ? input.offsetLeft + 4 : input.offsetLeft + input.offsetWidth - size - 4 ) + 'px';
	}

	function placeAll() {
		pairs.forEach( placeMic );
	}

	var resizeObserver = window.ResizeObserver ? new window.ResizeObserver( placeAll ) : null;

	function addSearchMic( input ) {
		var parent = input.parentNode;
		if ( ! parent || parent.nodeType !== 1 ) {
			return;
		}
		if ( window.getComputedStyle( parent ).position === 'static' ) {
			parent.style.position = 'relative';
		}

		var style = window.getComputedStyle( input );
		var side = style.direction === 'rtl' ? 'paddingLeft' : 'paddingRight';
		if ( ( parseFloat( style[ side ] ) || 0 ) < 40 ) {
			input.style[ side ] = '40px';
		}

		var btn = micButton( 'spkwb-uvs-mic' );
		parent.insertBefore( btn, input.nextSibling );
		btn.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			event.stopPropagation();
			listen( input, btn );
		} );

		var pair = { input: input, btn: btn };
		pairs.push( pair );
		placeMic( pair );
		input.addEventListener( 'focus', function () {
			placeMic( pair );
		} );
		if ( resizeObserver ) {
			resizeObserver.observe( input );
		}
	}

	function scanSearchInputs() {
		var inputs = document.querySelectorAll( SEARCH_INPUTS );
		for ( var i = 0; i < inputs.length; i++ ) {
			var input = inputs[ i ];
			if (
				input.getAttribute( 'data-spkwb-uvs' ) ||
				input.type === 'hidden' ||
				input.disabled ||
				input.readOnly ||
				input.closest( '.spkwb-uvs-panel, #wpadminbar, [data-spkwb-uvs-ignore]' )
			) {
				continue;
			}
			input.setAttribute( 'data-spkwb-uvs', '1' );
			addSearchMic( input );
		}
	}

	/* ---------- Floating mic and voice search box ---------- */

	function buildPanel() {
		panel = el( 'div', 'spkwb-uvs-panel spkwb-uvs-pos-' + cfg.position );
		panel.id = 'spkwb-uvs-panel';
		panel.setAttribute( 'role', 'dialog' );
		panel.setAttribute( 'aria-label', t.panelTitle || 'Voice search' );
		panel.hidden = true;

		var title = el( 'p', 'spkwb-uvs-panel-title' );
		title.textContent = t.panelTitle || 'Voice search';

		var close = el( 'button', 'spkwb-uvs-btn spkwb-uvs-panel-close' );
		close.type = 'button';
		close.setAttribute( 'aria-label', t.close || 'Close' );
		close.textContent = '×';
		close.addEventListener( 'click', closePanel );

		var form = el( 'form', 'spkwb-uvs-panel-form' );
		form.setAttribute( 'role', 'search' );
		form.method = 'get';
		form.action = cfg.searchUrl || '/';

		panelInput = el( 'input', 'spkwb-uvs-panel-input' );
		panelInput.type = 'search';
		panelInput.name = 's';
		panelInput.placeholder = t.placeholder || '';
		panelInput.setAttribute( 'aria-label', t.placeholder || 'Search' );

		panelMic = micButton( 'spkwb-uvs-panel-mic' );
		panelMic.addEventListener( 'click', function () {
			listen( panelInput, panelMic );
		} );

		var submit = el( 'button', 'spkwb-uvs-btn spkwb-uvs-panel-submit' );
		submit.type = 'submit';
		submit.textContent = t.search || 'Search';

		form.appendChild( panelInput );
		form.appendChild( panelMic );
		form.appendChild( submit );
		panel.appendChild( close );
		panel.appendChild( title );
		panel.appendChild( form );

		if ( cfg.credit && cfg.credit.url ) {
			var credit = el( 'a', 'spkwb-uvs-credit' );
			credit.href = cfg.credit.url;
			credit.target = '_blank';
			credit.rel = 'noopener';
			credit.textContent = cfg.credit.text;
			panel.appendChild( credit );
		}

		document.body.appendChild( panel );
	}

	function openPanel( startListening, opener ) {
		if ( ! panel ) {
			buildPanel();
		}
		panelOpener = opener && opener !== fab ? opener : null;
		panel.hidden = false;
		if ( fab ) {
			fab.setAttribute( 'aria-expanded', 'true' );
		}
		panelInput.focus();
		if ( startListening && ! session ) {
			listen( panelInput, panelMic );
		}
	}

	function closePanel() {
		if ( ! panel || panel.hidden ) {
			return;
		}
		stop();
		panel.hidden = true;
		if ( fab ) {
			fab.setAttribute( 'aria-expanded', 'false' );
			fab.focus();
		}
	}

	function buildFab() {
		fab = micButton( 'spkwb-uvs-fab spkwb-uvs-pos-' + cfg.position );
		fab.removeAttribute( 'aria-pressed' );
		fab.setAttribute( 'aria-expanded', 'false' );
		fab.setAttribute( 'aria-controls', 'spkwb-uvs-panel' );
		fab.addEventListener( 'click', function () {
			if ( panel && ! panel.hidden ) {
				closePanel();
			} else {
				openPanel( !! cfg.singleClick, fab );
			}
		} );
		document.body.appendChild( fab );
	}

	/*
	 * A speak2web AI Navigator (free or Pro) or AI Concierge chat widget has
	 * its own mic, and two floating mics confuse visitors. Their loaders
	 * append these roots to <body>, sometimes after this script runs, so
	 * watch body's direct children and step aside when one shows up.
	 * Mics inside search boxes are not affected.
	 */
	var CHAT_WIDGETS = '#ain-widget-root, #aic-widget-root';

	function chatWidgetPresent() {
		return !! document.querySelector( CHAT_WIDGETS );
	}

	function removeFab() {
		if ( panel && ! panel.hidden ) {
			closePanel();
		}
		if ( fab && fab.parentNode ) {
			fab.parentNode.removeChild( fab );
		}
		fab = null;
	}

	function startFloatingMic() {
		if ( chatWidgetPresent() ) {
			return;
		}
		buildFab();
		if ( ! window.MutationObserver ) {
			return;
		}
		var watcher = new window.MutationObserver( function () {
			if ( chatWidgetPresent() ) {
				watcher.disconnect();
				removeFab();
			}
		} );
		watcher.observe( document.body, { childList: true } );
	}

	/* ---------- Keyboard shortcut: press the key twice ---------- */

	function isEditable( node ) {
		return !! node && ( node.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test( node.tagName ) );
	}

	function bindKeyboard() {
		var key = cfg.keyboardKey;
		var last = 0;
		if ( ! key ) {
			return;
		}
		document.addEventListener( 'keyup', function ( event ) {
			var letter = key.length === 1;
			var hit = letter
				? ( event.key || '' ).toLowerCase() === key && ! event.ctrlKey && ! event.altKey && ! event.metaKey
				: event.key === key;
			if ( ! hit || ( letter && isEditable( event.target ) ) ) {
				last = 0;
				return;
			}
			var now = Date.now();
			if ( now - last < 450 ) {
				last = 0;
				openPanel( true, null );
			} else {
				last = now;
			}
		} );
	}

	/* ---------- Start ---------- */

	function start() {
		if ( cfg.searchMics ) {
			scanSearchInputs();
			window.addEventListener( 'resize', placeAll );
			if ( window.MutationObserver ) {
				var pending = null;
				new window.MutationObserver( function () {
					window.clearTimeout( pending );
					pending = window.setTimeout( scanSearchInputs, 300 );
				} ).observe( document.body, { childList: true, subtree: true } );
			}
		}

		if ( cfg.floatingMic ) {
			startFloatingMic();
		}

		bindKeyboard();

		// Elementor "Voice Mic" widgets (and any element with this class).
		document.addEventListener( 'click', function ( event ) {
			var trigger = event.target.closest ? event.target.closest( '.spkwb-uvs-trigger' ) : null;
			if ( trigger ) {
				event.preventDefault();
				openPanel( true, trigger );
			}
		} );

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key ) {
				closePanel();
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
