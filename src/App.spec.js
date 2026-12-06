import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it } from 'vitest'
import App from './App.vue'

describe('App', () => {
	let wrapper

	beforeEach(() => {
		document.body.innerHTML = '<div id="skip-actions"></div>'
	})

	afterEach(() => {
		wrapper.unmount()
	})

	it('shows the app title when there are no bookings', async () => {
		wrapper = mount(App, { attachTo: document.body })
		await flushPromises()

		expect(wrapper.text()).toContain('Household Account Book')
		expect(wrapper.text()).toContain('No bookings yet')
	})
})
