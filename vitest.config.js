import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vitest/config'

export default defineConfig({
	plugins: [vue()],
	define: {
		appName: JSON.stringify('household_account_book'),
		appVersion: JSON.stringify('0.1.0'),
	},
	test: {
		environment: 'jsdom',
		include: ['src/**/*.spec.js'],
		setupFiles: ['vitest.setup.js'],
		server: {
			deps: {
				inline: [/@nextcloud\/vue/, /@nextcloud\/dialogs/],
			},
		},
	},
})
