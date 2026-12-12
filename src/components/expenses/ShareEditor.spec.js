import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import ShareEditor from './ShareEditor.vue'

const unequalDraft = {
	isUnequal: true,
	participants: [
		{ memberId: 1, name: 'Alexandra-Charlotte', isSelected: true, percentText: '70' },
		{ memberId: 2, name: 'Oma', isSelected: true, percentText: '30' },
	],
}

describe('ShareEditor', () => {
	it('labels the percentage fields briefly, because the member is named in the same row', () => {
		const wrapper = mount(ShareEditor, { props: { modelValue: unequalDraft, amountCents: 8000 } })

		expect(wrapper.findAll('.share-editor__percent label').map((label) => label.text())).toEqual(['Percentage', 'Percentage'])
	})

	it('names the member of every percentage field for screen readers', () => {
		const wrapper = mount(ShareEditor, { props: { modelValue: unequalDraft, amountCents: 8000 } })

		expect(wrapper.findAll('.share-editor__percent input').map((input) => input.attributes('aria-label')))
			.toEqual(['Percentage of Alexandra-Charlotte', 'Percentage of Oma'])
	})
})
