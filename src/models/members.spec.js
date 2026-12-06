import { describe, expect, it } from 'vitest'
import { containsCustomName, containsUser, createAdminDraft, createCustomDraft, createUserDraft, fromProjectMember, toMemberRequests } from './members.js'

describe('members', () => {
	it('creates the current user as admin draft', () => {
		const admin = createAdminDraft({ uid: 'alice', displayName: 'Alice' })

		expect(admin).toMatchObject({ userId: 'alice', displayName: 'Alice', isAdmin: true })
	})

	it('falls back to the user id when the current user has no display name', () => {
		expect(createAdminDraft({ uid: 'alice', displayName: null }).displayName).toBe('alice')
	})

	it('trims custom member names and gives each custom member a unique key', () => {
		const first = createCustomDraft('  Grandma ')
		const second = createCustomDraft('Grandma')

		expect(first.displayName).toBe('Grandma')
		expect(first.userId).toBeNull()
		expect(first.key).not.toBe(second.key)
	})

	it('finds Nextcloud users among drafts', () => {
		const drafts = [createUserDraft('bob', 'Bob'), createCustomDraft('Grandma')]

		expect(containsUser(drafts, 'bob')).toBe(true)
		expect(containsUser(drafts, 'carol')).toBe(false)
	})

	it('finds custom member names ignoring case and surrounding spaces', () => {
		const drafts = [createUserDraft('bob', 'Bob'), createCustomDraft('Grandma')]

		expect(containsCustomName(drafts, ' grandma ')).toBe(true)
		expect(containsCustomName(drafts, 'Bob')).toBe(false)
	})

	it('converts drafts to API requests without the admin', () => {
		const drafts = [createAdminDraft({ uid: 'alice', displayName: 'Alice' }), createUserDraft('bob', 'Bob'), createCustomDraft('Grandma')]

		expect(toMemberRequests(drafts)).toEqual([
			{ type: 'user', userId: 'bob' },
			{ type: 'custom', displayName: 'Grandma' },
		])
	})

	it('maps API members to list rows', () => {
		expect(fromProjectMember({ id: 4, userId: null, displayName: 'Grandma', role: 'member' }))
			.toEqual({ key: 'member:4', type: 'custom', userId: null, displayName: 'Grandma', isAdmin: false })
	})
})
