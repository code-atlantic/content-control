module.exports = ( api ) => {
	api.cache( true );

	return {
		// WordPress 6.2 provides React but lacks the react-jsx-runtime handle.
		plugins: [
			[ '@babel/plugin-transform-react-jsx', { runtime: 'classic' } ],
		],
		presets: [ '@wordpress/babel-preset-default' ],
	};
};
