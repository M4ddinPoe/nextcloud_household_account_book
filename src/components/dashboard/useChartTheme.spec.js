import { mount } from '@vue/test-utils'
import { afterEach, describe, expect, it } from 'vitest'
import { defineComponent, h, nextTick } from 'vue'
import { useChartTheme } from './useChartTheme.js'

/**
 * @return {Promise<void>} resolves after pending MutationObserver callbacks ran
 */
function flushObservers() {
	return new Promise((resolve) => setTimeout(resolve))
}

describe('useChartTheme', () => {
	let wrapper = null

	afterEach(() => {
		wrapper?.unmount()
		document.body.removeAttribute('data-themes')
		document.body.style.removeProperty('--color-main-background')
	})

	it('reads the theme again when Nextcloud switches it', async () => {
		let theme = null
		wrapper = mount(defineComponent({
			setup() {
				theme = useChartTheme()
				return () => h('div')
			},
		}))
		expect(theme.value.isDark).toBe(false)

		document.body.style.setProperty('--color-main-background', '#171717')
		document.body.setAttribute('data-themes', 'dark')
		await flushObservers()
		await nextTick()

		expect(theme.value.isDark).toBe(true)
		expect(theme.value.surface).toBe('#171717')
	})
})
