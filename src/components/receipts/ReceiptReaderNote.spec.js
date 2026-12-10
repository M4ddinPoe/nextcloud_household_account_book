import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import ReceiptReaderNote from './ReceiptReaderNote.vue'

describe('ReceiptReaderNote', () => {
	it('says when the AI of Nextcloud took too long', () => {
		const wrapper = mount(ReceiptReaderNote, { props: { reader: { kind: 'browser', reason: 'timeout' } } })

		expect(wrapper.text()).toContain('because the AI of Nextcloud did not answer within 2 minutes.')
		expect(wrapper.find('details').exists()).toBe(false)
	})

	it('shows an answer of the AI without date and amount on request', () => {
		const wrapper = mount(ReceiptReaderNote, { props: { reader: { kind: 'browser', reason: 'unusable', answer: 'I cannot read this.' } } })

		expect(wrapper.text()).toContain('the answer of the AI of Nextcloud contained neither date nor amount.')
		expect(wrapper.find('details summary').text()).toBe('Show the answer of the AI')
		expect(wrapper.find('details pre').text()).toBe('I cannot read this.')
	})

	it('names an error of the AI', () => {
		const wrapper = mount(ReceiptReaderNote, { props: { reader: { kind: 'browser', reason: 'failed' } } })

		expect(wrapper.text()).toContain('because the AI of Nextcloud reported an error.')
	})
})
