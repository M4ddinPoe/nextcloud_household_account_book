import { createAppConfig } from '@nextcloud/vite-config'
import { copyOcrAssets } from './scripts/ocrAssets.mjs'

export default createAppConfig({
	main: 'src/main.js',
}, {
	inlineCSS: { relativeCSSInjection: true },
	config: {
		plugins: [copyOcrAssets()],
	},
})
