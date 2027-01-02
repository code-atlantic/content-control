import { defineConfig } from 'vitest/config';
import ts from 'typescript';

export default defineConfig( {
	resolve: {
		dedupe: [
			'@wordpress/components',
			'@wordpress/compose',
			'@wordpress/element',
			'@wordpress/i18n',
			'@wordpress/icons',
		],
	},
	plugins: [
		{
			name: 'transform-package-tsx-for-tests',
			enforce: 'pre',
			transform( code, id ) {
				if ( id.includes( '/packages/' ) && id.endsWith( '.tsx' ) ) {
					return ts.transpileModule( code, {
						compilerOptions: {
							jsx: ts.JsxEmit.ReactJSX,
							module: ts.ModuleKind.ESNext,
						},
					} ).outputText;
				}
			},
		},
	],
} );
