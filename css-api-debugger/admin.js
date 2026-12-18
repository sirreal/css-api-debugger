'use strict';

window.cssApiDebugger = {
	async inspect( css, mode, property ) {
		try {
			return await window.wp.apiFetch( {
				path: '/css-api-debugger/v1/inspect',
				method: 'POST',
				data: { css, mode, property },
			} );
		} catch ( error ) {
			throw new Error( error.message || 'WordPress could not inspect this CSS.' );
		}
	},
};
