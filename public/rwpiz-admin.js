/**
 * Reinvent Image Zoom settings page: the Reinvent WP Assistant (bot.js) page tools. They read and change the settings
 * listed in includes/assistant-settings.json (cfg.assistant). The same two tools are WordPress abilities
 * (includes/class-rwpiz-abilities.php), which AI Agent offers on every wp-admin page; on this page these win, because
 * they show the change on the page. Plain JS, no build step.
 */
( function () {
	'use strict';

	var cfg = window.rwpizAdmin;
	var form = document.querySelector( '.rwpiz-admin-grid form[action="options.php"]' );
	if ( ! cfg || ! cfg.assistant || ! form || ! window.fetch || ! window.FormData ) {
		return;
	}
	var assistant = cfg.assistant;

	// One change the assistant asks for: the value to save, or an Error with a short reason (the assistant is told it).
	function checkChange( key, value ) {
		var setting = assistant.settings.filter( function ( item ) {
			return item.key === key;
		} )[ 0 ];
		if ( ! setting ) {
			throw new Error( '"' + String( key ) + '" isn\'t a setting the assistant can change.' );
		}
		var ok = false;
		switch ( setting.type ) {
			case 'boolean':
				ok = typeof value === 'boolean';
				break;
			case 'number':
				var steps = typeof value === 'number' ? ( value - setting.min ) / ( setting.step || 1 ) : -1;
				ok = steps >= 0 && value <= setting.max && Math.abs( steps - Math.round( steps ) ) < 1e-9;
				break;
			case 'choice':
				ok = setting.options.indexOf( value ) !== -1;
				break;
		}
		if ( ! ok ) {
			var need = {
				boolean: 'true or false',
				number: 'a number from ' + setting.min + ' to ' + setting.max + ' in steps of ' + ( setting.step || 1 ),
				choice: 'one of: ' + ( setting.options || [] ).join( ', ' ),
			};
			throw new Error( setting.key + ' needs ' + ( need[ setting.type ] || 'a known type' ) + '.' );
		}
		return { setting: setting, value: value };
	}

	// The changes as a list (the assistant may send one change on its own).
	function changesOf( input ) {
		var raw = input && input.changes;
		var list = Array.isArray( raw ) ? raw : ( input && typeof input === 'object' && 'key' in input ? [ input ] : [] );
		return list.filter( function ( item ) {
			return item && typeof item === 'object' && 'key' in item;
		} );
	}

	function showValue( value ) {
		if ( typeof value === 'boolean' ) {
			return value ? 'on' : 'off';
		}
		return value === null || value === undefined || value === '' ? 'not set' : String( value );
	}

	// Saves through the Save button's own path (options.php with the form's nonce and the plugin's sanitizing), with the
	// saved settings plus only these changes, so edits the admin hasn't saved yet stay as they are. The site report box
	// shares this form, so its saved choice is sent as it is (leaving it out would turn the report off).
	function saveChanges( changes ) {
		var next = Object.assign( {}, assistant.saved, changes );
		var data = new FormData();
		[ 'option_page', 'action', '_wpnonce', '_wp_http_referer' ].forEach( function ( name ) {
			var field = form.querySelector( 'input[name="' + name + '"]' );
			if ( field ) {
				data.append( name, field.value );
			}
		} );
		Object.keys( next ).forEach( function ( key ) {
			var value = next[ key ];
			if ( typeof value !== 'boolean' || value ) {
				data.append( cfg.option + '[' + key + ']', value === true ? '1' : String( value ) );
			}
		} );
		if ( assistant.report ) {
			data.append( cfg.reportOption, '1' );
		}
		// options.php answers a save with a redirect back to this page; a refused nonce or capability is an error page.
		return window.fetch( form.getAttribute( 'action' ), { method: 'POST', body: data, credentials: 'same-origin', redirect: 'manual' } ).then( function ( res ) {
			if ( res.type !== 'opaqueredirect' ) {
				throw new Error( 'Saving the settings failed.' );
			}
			assistant.saved = next;
		} );
	}

	// Shows a saved value in its form field.
	function showOnPage( key, value ) {
		form.querySelectorAll( '[name="' + cfg.option + '[' + key + ']"]' ).forEach( function ( field ) {
			if ( field.type === 'radio' ) {
				field.checked = field.value === value;
			} else if ( field.type === 'checkbox' ) {
				field.checked = !! value;
			} else if ( field.type === 'hidden' ) {
				field.value = value ? '1' : '';
			} else {
				field.value = value;
				if ( field.nextElementSibling && field.nextElementSibling.tagName === 'OUTPUT' ) {
					field.nextElementSibling.value = value + '×';
				}
			}
		} );
	}

	var tools = [
		{
			name: 'reinvent-image-zoom/get-settings',
			label: 'Get Image Zoom settings',
			description: 'Image Zoom settings on this site that you can change: each with its key, label, what it does (about), where it is on this page, current saved value and allowed values. Call this before set-settings; once you know the keys, pass `keys` to get only those (smaller).',
			input_schema: {
				type: 'object',
				properties: { keys: { type: 'array', items: { type: 'string' }, description: 'Only these settings (keys from an earlier get-settings). Leave out for all.' } },
			},
			readonly: true,
			destructive: false,
			run: function ( input ) {
				var only = input && Array.isArray( input.keys ) ? input.keys : [];
				return {
					settings: assistant.settings.filter( function ( setting ) {
						return ! only.length || only.indexOf( setting.key ) !== -1;
					} ).map( function ( setting ) {
						var item = { key: setting.key, label: setting.label, about: setting.about };
						if ( setting.where ) {
							item.where = setting.where;
						}
						item.type = setting.type;
						item.value = assistant.values[ setting.key ];
						[ 'options', 'option_info', 'min', 'max', 'step' ].forEach( function ( field ) {
							if ( setting[ field ] !== undefined ) {
								item[ field ] = setting[ field ];
							}
						} );
						return item;
					} ),
				};
			},
		},
		{
			name: 'reinvent-image-zoom/set-settings',
			label: 'Set Image Zoom settings',
			description: 'Change Image Zoom settings and save them. Send every change in `changes`: a key from get-settings and its new value (true/false, a number in range and step, or one of the options). Changes apply to the whole site at once. The admin approves first; this page shows the change at once.',
			input_schema: {
				type: 'object',
				properties: {
					changes: {
						type: 'array',
						items: {
							type: 'object',
							properties: {
								key: { type: 'string', description: 'A key from get-settings.' },
								value: { type: [ 'boolean', 'number', 'string' ], description: 'The new value.' },
							},
							required: [ 'key', 'value' ],
						},
					},
				},
				required: [ 'changes' ],
			},
			readonly: false,
			destructive: false,
			// The Approve card: each setting, from its value now to the new one.
			approval: function ( input ) {
				return [ 'Change and save these Image Zoom settings:' ].concat( changesOf( input ).map( function ( change ) {
					try {
						var checked = checkChange( change.key, change.value );
						return '• ' + checked.setting.label + ': ' + showValue( assistant.values[ checked.setting.key ] ) + ' → ' + showValue( checked.value );
					} catch ( e ) {
						return '• ' + String( change.key ) + ': ' + showValue( change.value );
					}
				} ) ).join( '\n' );
			},
			run: function ( input ) {
				var asked = changesOf( input );
				if ( ! asked.length ) {
					return Promise.reject( new Error( 'No changes were given.' ) );
				}
				var checked;
				try {
					checked = asked.map( function ( change ) {
						return checkChange( change.key, change.value );
					} );
				} catch ( e ) {
					return Promise.reject( e );
				}
				var changes = {};
				checked.forEach( function ( item ) {
					changes[ item.setting.key ] = item.value;
				} );
				return saveChanges( changes ).then( function () {
					var changed = Object.keys( changes ).map( function ( key ) {
						var from = assistant.values[ key ];
						assistant.values[ key ] = changes[ key ];
						showOnPage( key, changes[ key ] );
						return { key: key, from: from, to: changes[ key ] };
					} );
					return { saved: true, changed: changed };
				} );
			},
		},
	];

	// bot.js may load before or after this script.
	var registered = false;
	function registerTools() {
		var api = window.reinventwpBotApi;
		if ( registered || ! api || ! api.registerPage ) {
			return;
		}
		api.registerPage( { app: 'reinvent-image-zoom', tools: tools } );
		registered = true;
	}
	registerTools();
	window.addEventListener( 'reinventwp-bot:ready', registerTools );
}() );
