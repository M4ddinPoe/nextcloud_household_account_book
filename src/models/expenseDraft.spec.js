import { describe, expect, it } from 'vitest'
import { createShareDraft, distributeEvenly, previewCents, SHARE_ERROR_INVALID_PERCENT, SHARE_ERROR_NO_PARTICIPANTS, SHARE_ERROR_PERCENT_SUM, toSharesRequest } from './expenseDraft.js'

const members = [{ id: 1, displayName: 'Alice' }, { id: 2, displayName: 'Bob' }, { id: 3, displayName: 'Carol' }]

/**
 * @param {object} draft share draft
 * @param {object} changes per member id: values to change
 */
function withParticipants(draft, changes) {
	return { ...draft, participants: draft.participants.map((participant) => ({ ...participant, ...changes[participant.memberId] })) }
}

describe('expense draft', () => {
	it('shares new expenses equally by all members', () => {
		const draft = createShareDraft(null, members)

		expect(draft.isUnequal).toBe(false)
		expect(toSharesRequest(draft)).toEqual({
			splitMode: 'equal',
			shares: [{ memberId: 1, basisPoints: null }, { memberId: 2, basisPoints: null }, { memberId: 3, basisPoints: null }],
		})
	})

	it('takes participants and percentages from an existing expense', () => {
		const expense = { splitMode: 'percentage', shares: [{ memberId: 1, basisPoints: 7000 }, { memberId: 3, basisPoints: 3000 }] }

		const draft = createShareDraft(expense, members)

		expect(draft.participants.map((participant) => [participant.isSelected, participant.percentText]))
			.toEqual([[true, '70'], [false, '0'], [true, '30']])
		expect(toSharesRequest(draft)).toEqual({ splitMode: 'percentage', shares: [{ memberId: 1, basisPoints: 7000 }, { memberId: 3, basisPoints: 3000 }] })
	})

	it('proposes even percentages for the selected members', () => {
		const draft = distributeEvenly(withParticipants(createShareDraft(null, members), { 2: { isSelected: false } }))

		expect(draft.participants.map((participant) => participant.percentText)).toEqual(['50', '0', '50'])
	})

	it('reports missing participants and invalid percentages', () => {
		const draft = { ...createShareDraft(null, members), isUnequal: true }

		expect(toSharesRequest(withParticipants(draft, { 1: { isSelected: false }, 2: { isSelected: false }, 3: { isSelected: false } })))
			.toEqual({ error: SHARE_ERROR_NO_PARTICIPANTS })
		expect(toSharesRequest(withParticipants(draft, { 1: { percentText: 'abc' } }))).toEqual({ error: SHARE_ERROR_INVALID_PERCENT })
		expect(toSharesRequest(withParticipants(draft, { 1: { percentText: '50' } }))).toEqual({ error: SHARE_ERROR_PERCENT_SUM })
	})

	it('previews the part of every selected member', () => {
		const draft = withParticipants({ ...createShareDraft(null, members), isUnequal: true }, {
			1: { percentText: '50' },
			2: { percentText: '50' },
			3: { isSelected: false },
		})

		expect([...previewCents(draft, 2000)]).toEqual([[1, 1000], [2, 1000]])
	})
})
