/**
 * Gawao Code Snippets & Safe Header/Footer — Interactive Admin UI Controller
 *
 * Handles:
 * - 4-tab switching with URL hash/query persistence
 * - Instant client-side snippet filtering (All / PHP / JS / CSS / HTML) & live search
 * - Instant AJAX active/inactive toggle with pre-activation PHP syntax error display
 * - Add/Edit Snippet drawer with 0-ms JSON hydration, line numbers gutter, Tab indentation, & Ctrl/Cmd+S save
 * - Live AJAX PHP syntax verification & 1-Click Code Snippets / WPCode migration
 */
( function () {
	'use strict';

	var cfg = window.GawaoSnippetsAdmin || { ajaxUrl: '', nonce: '', i18n: {} };
	var i18n = cfg.i18n || {};

	function postAjax( action, data, callback ) {
		var body = new URLSearchParams();
		body.append( 'action', action );
		body.append( 'nonce', cfg.nonce );
		Object.keys( data || {} ).forEach( function ( k ) {
			body.append( k, data[ k ] );
		} );

		fetch( cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString(),
		} )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( json ) {
				callback( null, json );
			} )
			.catch( function ( err ) {
				callback( err, null );
			} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var snippetsDataEl = document.getElementById( 'gawao-cs-snippets-json' );
		var snippetsMap = {};
		if ( snippetsDataEl ) {
			try {
				snippetsMap = JSON.parse( snippetsDataEl.textContent || '{}' ) || {};
			} catch ( e ) {
				snippetsMap = {};
			}
		}

		// 1. Main 4-Tab Navigation
		var tabs = document.querySelectorAll( '.gawao-cs-tab' );
		var panels = document.querySelectorAll( '.gawao-cs-panel' );

		function activateTab( tabSlug ) {
			tabs.forEach( function ( btn ) {
				btn.classList.toggle( 'is-active', btn.getAttribute( 'data-tab' ) === tabSlug );
			} );
			panels.forEach( function ( panel ) {
				panel.classList.toggle( 'is-active', panel.getAttribute( 'data-panel' ) === tabSlug );
			} );
		}

		tabs.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var target = btn.getAttribute( 'data-tab' );
				if ( target ) {
					activateTab( target );
				}
			} );
		} );

		// 2. Monospace Editor Line Gutter + Tab Key Indentation + Ctrl/Cmd+S
		var mainCodeArea = document.getElementById( 'gawao-cs-f-code' );
		var lineGutter = document.getElementById( 'gawao-cs-line-gutter' );

		function syncLineNumbers() {
			if ( ! mainCodeArea || ! lineGutter ) {
				return;
			}
			var lines = ( mainCodeArea.value || '' ).split( '\n' ).length;
			var count = Math.max( 1, lines );
			var nums = [];
			for ( var idx = 1; idx <= count; idx++ ) {
				nums.push( idx );
			}
			lineGutter.textContent = nums.join( '\n' );
			lineGutter.scrollTop = mainCodeArea.scrollTop;
		}

		if ( mainCodeArea ) {
			mainCodeArea.addEventListener( 'input', syncLineNumbers );
			mainCodeArea.addEventListener( 'scroll', function () {
				if ( lineGutter ) {
					lineGutter.scrollTop = mainCodeArea.scrollTop;
				}
			} );
			syncLineNumbers();
		}

		document.querySelectorAll( '.gawao-cs-tab-editor' ).forEach( function ( editor ) {
			editor.addEventListener( 'keydown', function ( e ) {
				// Tab / Shift+Tab indentation
				if ( 'Tab' === e.key ) {
					e.preventDefault();
					var start = editor.selectionStart;
					var end = editor.selectionEnd;
					var val = editor.value;

					if ( e.shiftKey ) {
						if ( start > 0 && '\t' === val.substring( start - 1, start ) ) {
							editor.value = val.substring( 0, start - 1 ) + val.substring( end );
							editor.selectionStart = editor.selectionEnd = start - 1;
						} else if ( start >= 4 && '    ' === val.substring( start - 4, start ) ) {
							editor.value = val.substring( 0, start - 4 ) + val.substring( end );
							editor.selectionStart = editor.selectionEnd = start - 4;
						}
					} else {
						editor.value = val.substring( 0, start ) + '\t' + val.substring( end );
						editor.selectionStart = editor.selectionEnd = start + 1;
					}
					if ( editor === mainCodeArea ) {
						syncLineNumbers();
					}
				}

				// Ctrl+S / Cmd+S quick form submit
				if ( ( e.ctrlKey || e.metaKey ) && 's' === e.key.toLowerCase() ) {
					var form = editor.closest( 'form' );
					if ( form ) {
						e.preventDefault();
						form.submit();
					}
				}
			} );
		} );

		// 3. Add / Edit Snippet Drawer Hydration
		var drawer = document.getElementById( 'gawao-cs-editor-drawer' );
		var headingSpan = document.querySelector( '#gawao-cs-editor-heading span:last-child' );
		var scWrap = document.getElementById( 'gawao-cs-editor-sc-wrap' );
		var scCode = document.getElementById( 'gawao-cs-editor-sc' );
		var fId = document.getElementById( 'gawao-cs-f-id' );
		var fTitle = document.getElementById( 'gawao-cs-f-title' );
		var fType = document.getElementById( 'gawao-cs-f-type' );
		var fLoc = document.getElementById( 'gawao-cs-f-location' );
		var fPrio = document.getElementById( 'gawao-cs-f-priority' );
		var fDesc = document.getElementById( 'gawao-cs-f-desc' );
		var fUrl = document.getElementById( 'gawao-cs-f-url' );
		var fNoAdmin = document.getElementById( 'gawao-cs-f-noadmin' );
		var fActive = document.getElementById( 'gawao-cs-f-active' );
		var typeHint = document.getElementById( 'gawao-cs-type-hint' );
		var checkSyntaxBtn = document.getElementById( 'gawao-cs-check-syntax-btn' );
		var syntaxResult = document.getElementById( 'gawao-cs-syntax-result' );

		function updateTypeUI() {
			if ( ! fType ) {
				return;
			}
			var t = fType.value || 'php';
			if ( typeHint ) {
				var msg = typeHint.getAttribute( 'data-hint-' + t );
				if ( msg ) {
					typeHint.textContent = msg;
				}
			}
			if ( checkSyntaxBtn ) {
				checkSyntaxBtn.classList.toggle( 'is-hidden', 'php' !== t );
			}
			if ( syntaxResult ) {
				syntaxResult.classList.add( 'is-hidden' );
			}
		}

		if ( fType ) {
			fType.addEventListener( 'change', updateTypeUI );
			updateTypeUI();
		}

		function openEditorForSnippet( data ) {
			activateTab( 'snippets' );
			if ( ! drawer ) {
				return;
			}

			var isEdit = Boolean( data && data.id );
			fId.value = isEdit ? String( data.id ) : '0';
			fTitle.value = isEdit ? data.title || '' : '';
			fType.value = isEdit ? data.code_type || 'php' : 'php';
			fLoc.value = isEdit ? data.location || 'everywhere' : 'everywhere';
			fPrio.value = isEdit ? String( data.priority ) : '10';
			fDesc.value = isEdit ? data.description || '' : '';
			if ( mainCodeArea ) {
				mainCodeArea.value = isEdit ? data.code || '' : '';
			}

			var cond = ( isEdit && data.conditions ) || { post_types: [], url_pattern: '', exclude_admins: false };
			var pts = Array.isArray( cond.post_types ) ? cond.post_types : [];
			document.querySelectorAll( '.gawao-cs-f-pt' ).forEach( function ( cb ) {
				cb.checked = pts.indexOf( cb.value ) !== -1;
			} );
			if ( fUrl ) {
				fUrl.value = cond.url_pattern || '';
			}
			if ( fNoAdmin ) {
				fNoAdmin.checked = Boolean( cond.exclude_admins );
			}
			if ( fActive ) {
				fActive.checked = isEdit ? 1 === Number( data.is_active ) : true;
			}

			if ( headingSpan ) {
				headingSpan.textContent = isEdit
					? ( i18n.editor_edit_title || 'Edit Code Snippet' ) + ' #' + data.id
					: i18n.editor_add_title || 'Create New Code Snippet';
			}

			if ( scWrap && scCode ) {
				if ( isEdit ) {
					scCode.textContent = '[gawao_snippet id="' + data.id + '"]';
					scWrap.classList.remove( 'is-hidden' );
				} else {
					scWrap.classList.add( 'is-hidden' );
				}
			}

			updateTypeUI();
			syncLineNumbers();

			drawer.classList.add( 'is-open' );
			drawer.scrollIntoView( { behavior: 'smooth', block: 'start' } );
			setTimeout( function () {
				if ( fTitle ) {
					fTitle.focus();
				}
			}, 120 );
		}

		var openNewBtn = document.getElementById( 'gawao-cs-open-new' );
		if ( openNewBtn ) {
			openNewBtn.addEventListener( 'click', function () {
				openEditorForSnippet( null );
			} );
		}

		var cancelEditBtn = document.getElementById( 'gawao-cs-cancel-edit' );
		if ( cancelEditBtn && drawer ) {
			cancelEditBtn.addEventListener( 'click', function () {
				drawer.classList.remove( 'is-open' );
			} );
		}

		document.querySelectorAll( '.gawao-cs-edit-trigger' ).forEach( function ( el ) {
			el.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				var id = Number( el.getAttribute( 'data-id' ) || 0 );
				if ( id && snippetsMap[ id ] ) {
					openEditorForSnippet( snippetsMap[ id ] );
				}
			} );
		} );

		// 4. Live PHP Syntax Check AJAX Button
		if ( checkSyntaxBtn && mainCodeArea && syntaxResult ) {
			checkSyntaxBtn.addEventListener( 'click', function () {
				syntaxResult.className = 'gawao-cs-syntax-result';
				syntaxResult.textContent = i18n.syntax_checking || 'Checking PHP syntax...';

				postAjax( 'gawao_snippets_check_syntax', { code: mainCodeArea.value }, function ( err, res ) {
					if ( ! err && res && res.success ) {
						syntaxResult.className = 'gawao-cs-syntax-result is-ok';
						syntaxResult.textContent = i18n.syntax_valid || 'PHP syntax OK — 0 parse errors detected.';
					} else {
						var msg = ( res && res.data && res.data.message ) || 'PHP syntax error detected.';
						syntaxResult.className = 'gawao-cs-syntax-result is-err';
						syntaxResult.textContent = msg;
					}
				} );
			} );
		}

		// 5. Instant Client-Side Filter Pills & Live Search
		var activeTypeFilter = 'all';
		var filterPills = document.querySelectorAll( '.gawao-cs-filter-pill' );
		var searchInput = document.getElementById( 'gawao-cs-search-input' );
		var rows = document.querySelectorAll( '.gawao-cs-row' );
		var noMatchBox = document.getElementById( 'gawao-cs-no-match' );

		function applyTableFilters() {
			if ( ! rows.length ) {
				return;
			}
			var q = searchInput ? ( searchInput.value || '' ).trim().toLowerCase() : '';
			var visible = 0;

			rows.forEach( function ( tr ) {
				var rType = tr.getAttribute( 'data-type' ) || '';
				var rSearch = tr.getAttribute( 'data-search' ) || '';
				var typeOk = 'all' === activeTypeFilter || rType === activeTypeFilter;
				var searchOk = '' === q || rSearch.indexOf( q ) !== -1;
				var show = typeOk && searchOk;

				tr.style.display = show ? '' : 'none';
				if ( show ) {
					visible++;
				}
			} );

			if ( noMatchBox ) {
				noMatchBox.classList.toggle( 'is-hidden', visible > 0 );
			}
		}

		filterPills.forEach( function ( pill ) {
			pill.addEventListener( 'click', function () {
				activeTypeFilter = pill.getAttribute( 'data-filter-type' ) || 'all';
				filterPills.forEach( function ( p ) {
					p.classList.toggle( 'is-active', p === pill );
				} );
				applyTableFilters();
			} );
		} );

		if ( searchInput ) {
			searchInput.addEventListener( 'input', applyTableFilters );
		}

		// 6. Instant AJAX Snippet Active/Inactive Toggle
		var kpiActiveEl = document.getElementById( 'gawao-cs-kpi-active' );

		document.querySelectorAll( '.gawao-cs-ajax-toggle' ).forEach( function ( toggle ) {
			toggle.addEventListener( 'change', function () {
				var id = Number( toggle.getAttribute( 'data-id' ) || 0 );
				var desired = toggle.checked ? 1 : 0;
				var tr = toggle.closest( '.gawao-cs-row' );
				toggle.disabled = true;

				postAjax( 'gawao_snippets_toggle', { id: id, is_active: desired }, function ( err, res ) {
					toggle.disabled = false;
					if ( ! err && res && res.success ) {
						if ( snippetsMap[ id ] ) {
							snippetsMap[ id ].is_active = desired;
						}
						if ( kpiActiveEl && typeof res.data.active_count !== 'undefined' ) {
							kpiActiveEl.textContent = String( res.data.active_count );
						}
						if ( desired && tr ) {
							tr.classList.remove( 'has-error' );
							var errBox = tr.querySelector( '.gawao-cs-row-err' );
							if ( errBox ) {
								errBox.classList.add( 'is-hidden' );
							}
						}
					} else {
						toggle.checked = ! desired;
						var errMsg = ( res && res.data && res.data.message ) || i18n.toggle_failed || 'Toggle failed.';
						if ( tr && res && res.data && res.data.last_error ) {
							tr.classList.add( 'has-error' );
							var rowErr = tr.querySelector( '.gawao-cs-row-err' );
							var rowErrTxt = tr.querySelector( '.gawao-cs-row-err-text' );
							if ( rowErr && rowErrTxt ) {
								rowErrTxt.textContent = res.data.last_error;
								rowErr.classList.remove( 'is-hidden' );
							}
						}
						window.alert( errMsg );
					}
				} );
			} );
		} );

		// 7. AJAX Delete Snippet
		document.querySelectorAll( '.gawao-cs-delete-btn' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				if ( ! window.confirm( i18n.confirm_delete || 'Delete this snippet permanently?' ) ) {
					return;
				}
				var id = Number( btn.getAttribute( 'data-id' ) || 0 );
				var tr = btn.closest( '.gawao-cs-row' );
				btn.disabled = true;

				postAjax( 'gawao_snippets_delete', { id: id }, function ( err, res ) {
					if ( ! err && res && res.success ) {
						delete snippetsMap[ id ];
						if ( tr && tr.parentNode ) {
							tr.parentNode.removeChild( tr );
						}
						if ( kpiActiveEl && typeof res.data.active_count !== 'undefined' ) {
							kpiActiveEl.textContent = String( res.data.active_count );
						}
					} else {
						btn.disabled = false;
						window.alert( ( res && res.data && res.data.message ) || 'Could not delete snippet.' );
					}
				} );
			} );
		} );

		// 8. Clear Auto-Paused Error Banner Item
		document.querySelectorAll( '.gawao-cs-clear-err-btn' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var id = Number( btn.getAttribute( 'data-id' ) || 0 );
				postAjax( 'gawao_snippets_clear_error', { id: id }, function ( err, res ) {
					if ( ! err && res && res.success ) {
						var li = document.querySelector( '[data-error-row="' + id + '"]' );
						if ( li && li.parentNode ) {
							li.parentNode.removeChild( li );
						}
						var remaining = document.querySelectorAll( '.gawao-cs-paused-list li' );
						var banner = document.getElementById( 'gawao-cs-paused-banner' );
						if ( ! remaining.length && banner ) {
							banner.classList.add( 'is-hidden' );
						}
						var tr = document.querySelector( '.gawao-cs-row[data-row-id="' + id + '"]' );
						if ( tr ) {
							tr.classList.remove( 'has-error' );
							var errBadge = tr.querySelector( '.gawao-cs-row-err' );
							if ( errBadge ) {
								errBadge.classList.add( 'is-hidden' );
							}
						}
					}
				} );
			} );
		} );

		// 9. Copy Shortcode & Safe-Mode URL Helpers
		function copyText( text, feedbackEl ) {
			if ( ! text ) {
				return;
			}
			var done = function () {
				if ( feedbackEl ) {
					var orig = feedbackEl.textContent;
					feedbackEl.textContent = i18n.copied || 'Copied!';
					setTimeout( function () {
						feedbackEl.textContent = orig;
					}, 1400 );
				}
			};
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( text ).then( done );
			} else {
				var temp = document.createElement( 'textarea' );
				temp.value = text;
				document.body.appendChild( temp );
				temp.select();
				document.execCommand( 'copy' );
				document.body.removeChild( temp );
				done();
			}
		}

		document.querySelectorAll( '.gawao-cs-copy-btn' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var sel = btn.getAttribute( 'data-copy-target' );
				var target = sel ? document.querySelector( sel ) : null;
				if ( target ) {
					copyText( target.textContent.trim(), btn );
				}
			} );
		} );

		document.querySelectorAll( '.gawao-cs-copy-inline' ).forEach( function ( chip ) {
			chip.addEventListener( 'click', function () {
				copyText( chip.getAttribute( 'data-copy' ) || chip.textContent.trim(), chip );
			} );
		} );

		// 10. Zero-Bloat Tweaks Card Highlighting & Recommended Preset
		document.querySelectorAll( '.gawao-cs-tweak-cb' ).forEach( function ( cb ) {
			cb.addEventListener( 'change', function () {
				var card = cb.closest( '.gawao-cs-tweak-card' );
				if ( card ) {
					card.classList.toggle( 'is-enabled', cb.checked );
				}
			} );
		} );

		var presetBtn = document.getElementById( 'gawao-cs-preset-recommended' );
		if ( presetBtn ) {
			presetBtn.addEventListener( 'click', function () {
				document.querySelectorAll( '.gawao-cs-tweak-cb' ).forEach( function ( cb ) {
					if ( '1' === cb.getAttribute( 'data-recommended' ) ) {
						cb.checked = true;
						var card = cb.closest( '.gawao-cs-tweak-card' );
						if ( card ) {
							card.classList.add( 'is-enabled' );
						}
					}
				} );
			} );
		}

		// 11. 1-Click Migration AJAX (Code Snippets & WPCode)
		var migResultBox = document.getElementById( 'gawao-cs-mig-result' );
		document.querySelectorAll( '.gawao-cs-migrate-btn' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var src = btn.getAttribute( 'data-source' ) || '';
				var labelSpan = btn.querySelector( 'span:last-child' );
				var origTxt = labelSpan ? labelSpan.textContent : '';
				btn.disabled = true;
				if ( labelSpan ) {
					labelSpan.textContent = i18n.migrating || 'Importing...';
				}

				postAjax( 'gawao_snippets_migrate', { source: src }, function ( err, res ) {
					if ( ! err && res && res.success ) {
						if ( migResultBox ) {
							migResultBox.textContent = res.data.message || i18n.migrate_done || 'Import complete!';
							migResultBox.classList.remove( 'is-hidden' );
						}
						setTimeout( function () {
							window.location.href = window.location.pathname + '?page=gawao-code-snippets&tab=snippets';
						}, 1100 );
					} else {
						btn.disabled = false;
						if ( labelSpan ) {
							labelSpan.textContent = origTxt;
						}
						window.alert( ( res && res.data && res.data.message ) || 'Migration failed.' );
					}
				} );
			} );
		} );
	} );
} )();
