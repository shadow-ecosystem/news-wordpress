( function () {
	'use strict';

	var config = window.themeDemoLeadConfig || {};

	function postAjax( action, payload ) {
		var body = new URLSearchParams();
		body.append( 'action', action );
		body.append( 'nonce', config.nonce || '' );

		Object.keys( payload ).forEach( function ( key ) {
			var val = payload[ key ];
			if ( Array.isArray( val ) ) {
				val.forEach( function ( item ) {
					body.append( key + '[]', String( item ) );
				} );
			} else {
				body.append( key, String( val ) );
			}
		} );

		return fetch( config.ajaxUrl || '/wp-admin/admin-ajax.php', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString(),
		} ).then( function ( resp ) {
			return resp.json();
		} );
	}

	function bindDatasetImporter( options ) {
		var btn = document.getElementById( options.btnId );
		var selectEl = document.getElementById( options.selectId );
		var statusEl = document.getElementById( options.statusId );
		var logEl = document.getElementById( options.logId );

		if ( ! btn || ! statusEl ) {
			return;
		}

		function setStatus( msg ) {
			statusEl.textContent = msg;
		}

		function appendLog( msg ) {
			if ( ! logEl ) {
				return;
			}
			var li = document.createElement( 'li' );
			li.textContent = msg;
			logEl.appendChild( li );
		}

		btn.addEventListener( 'click', async function () {
			var total = Number( options.count || 0 );
			if ( total <= 0 ) {
				setStatus( 'No stories found in manifest.' );
				return;
			}

			btn.disabled = true;
			if ( logEl ) {
				logEl.innerHTML = '';
			}

			var importedPostIds = [];
			var titles = Array.isArray( options.titles ) ? options.titles : [];

			for ( var i = 0; i < total; i++ ) {
				var label = titles[ i ] ? titles[ i ].slice( 0, 60 ) : 'Story #' + ( i + 1 );
				setStatus( 'Importing ' + ( i + 1 ) + ' of ' + total + ': ' + label + '...' );

				try {
					var res = await postAjax( 'import_demo_lead_post', {
						dataset: options.dataset,
						index: i,
					} );
					if ( res && res.success && res.data && res.data.post_id ) {
						importedPostIds.push( res.data.post_id );
						appendLog(
							'[' + ( i + 1 ) + '/' + total + '] ' +
							res.data.status + ' post #' + res.data.post_id +
							' (image #' + res.data.image_id + '): ' + res.data.title
						);
					} else {
						var errMsg = ( res && res.data && res.data.message ) ? res.data.message : 'Unknown error';
						appendLog( '[' + ( i + 1 ) + '/' + total + '] Failed: ' + label + ' (' + errMsg + ')' );
					}
				} catch ( err ) {
					appendLog( '[' + ( i + 1 ) + '/' + total + '] Network error: ' + label );
				}
			}

			var targetColId = selectEl ? Number( selectEl.value || 0 ) : 0;
			setStatus( 'Syncing Collection order (' + importedPostIds.length + ' posts)...' );

			try {
				var syncRes = await postAjax( 'sync_demo_lead_collection', {
					dataset: options.dataset,
					collection_id: targetColId,
					post_ids: importedPostIds,
				} );
				if ( syncRes && syncRes.success && syncRes.data ) {
					setStatus(
						'Completed: Imported ' + importedPostIds.length + ' of ' + total +
						' posts into "' + syncRes.data.collection_title + '" (#' + syncRes.data.collection_id + ').'
					);
				} else {
					setStatus( 'Imported ' + importedPostIds.length + ' posts, but collection sync failed.' );
				}
			} catch ( err ) {
				setStatus( 'Imported ' + importedPostIds.length + ' posts, but collection sync hit a network error.' );
			}

			btn.disabled = false;
		} );
	}

	[
		{
			dataset: 'header-right',
			btnId: 'theme-import-header-right-btn',
			selectId: 'theme-import-header-right-collection',
			statusId: 'theme-import-header-right-status',
			logId: 'theme-import-header-right-log',
			count: config.headerRightCount,
			titles: config.headerRightTitles,
		},
		{
			dataset: 'lead',
			btnId: 'theme-import-lead-btn',
			selectId: 'theme-import-lead-collection',
			statusId: 'theme-import-lead-status',
			logId: 'theme-import-lead-log',
			count: config.count,
			titles: config.titles,
		},
		{
			dataset: 'video',
			btnId: 'theme-import-video-btn',
			selectId: 'theme-import-video-collection',
			statusId: 'theme-import-video-status',
			logId: 'theme-import-video-log',
			count: config.videoCount,
			titles: config.videoTitles,
		},
		{
			dataset: 'world',
			btnId: 'theme-import-world-btn',
			selectId: 'theme-import-world-collection',
			statusId: 'theme-import-world-status',
			logId: 'theme-import-world-log',
			count: config.worldCount,
			titles: config.worldTitles,
		},
		{
			dataset: 'entertainment',
			btnId: 'theme-import-entertainment-btn',
			selectId: 'theme-import-entertainment-collection',
			statusId: 'theme-import-entertainment-status',
			logId: 'theme-import-entertainment-log',
			count: config.entertainmentCount,
			titles: config.entertainmentTitles,
		},
		{
			dataset: 'lifestyle',
			btnId: 'theme-import-lifestyle-btn',
			selectId: 'theme-import-lifestyle-collection',
			statusId: 'theme-import-lifestyle-status',
			logId: 'theme-import-lifestyle-log',
			count: config.lifestyleCount,
			titles: config.lifestyleTitles,
		},
		{
			dataset: 'video-2',
			btnId: 'theme-import-video-2-btn',
			selectId: 'theme-import-video-2-collection',
			statusId: 'theme-import-video-2-status',
			logId: 'theme-import-video-2-log',
			count: config.video2Count,
			titles: config.video2Titles,
		},
		{
			dataset: 'sports',
			btnId: 'theme-import-sports-btn',
			selectId: 'theme-import-sports-collection',
			statusId: 'theme-import-sports-status',
			logId: 'theme-import-sports-log',
			count: config.sportsCount,
			titles: config.sportsTitles,
		},
	].forEach( bindDatasetImporter );
}() );
