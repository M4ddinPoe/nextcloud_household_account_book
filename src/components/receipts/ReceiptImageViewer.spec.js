import { mount } from '@vue/test-utils'
import { afterEach, describe, expect, it } from 'vitest'
import ReceiptImageViewer from './ReceiptImageViewer.vue'

/**
 * @param {object} wrapper mounted viewer
 * @param {string} label accessible name of the button
 */
function button(wrapper, label) {
	return wrapper.find(`button[aria-label="${label}"]`)
}

describe('ReceiptImageViewer', () => {
	let wrapper = null

	afterEach(() => {
		wrapper?.unmount()
		wrapper = null
	})

	it('shows the receipt fitted to the width and can only zoom in', () => {
		wrapper = mount(ReceiptImageViewer, { props: { src: 'blob:receipt' } })

		expect(wrapper.find('img').attributes('src')).toBe('blob:receipt')
		expect(wrapper.find('img').attributes('style')).toContain('width: 100%')
		expect(button(wrapper, 'Zoom out').attributes('disabled')).toBeDefined()
		expect(button(wrapper, 'Zoom in').attributes('disabled')).toBeUndefined()
	})

	it('zooms in step by step, also by double click, and fits to the width again', async () => {
		wrapper = mount(ReceiptImageViewer, { props: { src: 'blob:receipt' } })

		await button(wrapper, 'Zoom in').trigger('click')
		await wrapper.find('img').trigger('dblclick')
		expect(wrapper.find('img').attributes('style')).toContain('width: 200%')
		expect(wrapper.text()).toContain('200')

		await button(wrapper, 'Fit to width').trigger('click')
		expect(wrapper.find('img').attributes('style')).toContain('width: 100%')
	})
})
