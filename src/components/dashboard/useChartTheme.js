import { onBeforeUnmount, shallowRef } from 'vue'
import { chartTheme } from './chartSetup.js'

const DARK_SCHEME_QUERY = '(prefers-color-scheme: dark)'

/**
 * The chart colors of the current Nextcloud theme, read again when the theme changes while the page is open:
 * the user picks another theme (Nextcloud sets data-themes on the body) or the system switches between
 * light and dark while the theme follows the system.
 *
 * @return {import('vue').ShallowRef<ReturnType<typeof chartTheme>>} current chart theme
 */
export function useChartTheme() {
	const theme = shallowRef(chartTheme())
	const refresh = () => {
		theme.value = chartTheme()
	}
	const themeObserver = new MutationObserver(refresh)
	themeObserver.observe(document.body, { attributes: true, attributeFilter: ['data-themes'] })
	const darkScheme = window.matchMedia?.(DARK_SCHEME_QUERY)
	darkScheme?.addEventListener('change', refresh)

	onBeforeUnmount(() => {
		themeObserver.disconnect()
		darkScheme?.removeEventListener('change', refresh)
	})
	return theme
}
