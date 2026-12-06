import { recommendedJavascript } from '@nextcloud/eslint-config'

const cleanCodeLimits = {
	complexity: ['error', 10],
	'max-lines': ['error', { max: 200, skipBlankLines: false, skipComments: false }],
	'max-lines-per-function': ['error', { max: 30, skipBlankLines: true, skipComments: true }],
	'max-statements': ['error', 20],
}

export default [
	{
		ignores: ['js/**', 'css/**', 'vendor/**', 'node_modules/**', 'coverage/**'],
	},
	...recommendedJavascript,
	{
		files: ['src/**/*.{js,vue}'],
		rules: cleanCodeLimits,
	},
	{
		files: ['src/**/*.spec.js'],
		rules: {
			'max-lines-per-function': 'off',
		},
	},
]
