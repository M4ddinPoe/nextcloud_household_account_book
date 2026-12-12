import { describe, expect, it } from 'vitest'
import { initialMemberOption, memberOptions } from './memberOptions.js'
import { assignableMembers, canEditEntry, findMembership } from './permissions.js'

const admin = { id: 1, userId: 'alice', displayName: 'Alice', role: 'admin' }
const member = { id: 2, userId: 'bob', displayName: 'Bob', role: 'member' }
const grandma = { id: 3, userId: null, displayName: 'Grandma', role: 'member' }
const members = [admin, member, grandma]

describe('permissions', () => {
	it('finds the membership of the current user', () => {
		expect(findMembership({ members }, 'bob')).toBe(member)
		expect(findMembership({ members }, 'mallory')).toBeNull()
	})

	it('lets admins edit everything', () => {
		expect(canEditEntry(admin, 3)).toBe(true)
		expect(canEditEntry(admin, null)).toBe(true)
	})

	it('lets members edit only their own entries', () => {
		expect(canEditEntry(member, 2)).toBe(true)
		expect(canEditEntry(member, 1)).toBe(false)
		expect(canEditEntry(member, null)).toBe(false)
		expect(assignableMembers(member, members)).toEqual([member])
	})

	it('lets non-members edit nothing', () => {
		expect(canEditEntry(null, 1)).toBe(false)
	})
})

describe('member options', () => {
	it('offers all members to admins, without an option for the whole household', () => {
		expect(memberOptions(admin, members).map((option) => option.label)).toEqual(['Alice', 'Bob', 'Grandma'])
	})

	it('offers only themselves to members', () => {
		expect(memberOptions(member, members)).toEqual([{ id: 2, label: 'Bob' }])
	})

	it('preselects the stored member, otherwise the current user', () => {
		const options = memberOptions(admin, members)

		expect(initialMemberOption(options, undefined, admin).id).toBe(1)
		expect(initialMemberOption(options, 3, admin).id).toBe(3)
		expect(initialMemberOption(options, null, admin).id).toBe(1)
	})
})
