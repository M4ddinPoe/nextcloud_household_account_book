import { describe, expect, it } from 'vitest'
import { initialMemberOption, memberIdOfOption, memberOptions, SHARED_OPTION_ID } from './memberOptions.js'
import { assignableMembers, canAssignSharedEntries, canEditEntry, findMembership } from './permissions.js'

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
		expect(canAssignSharedEntries(admin)).toBe(true)
	})

	it('lets members edit only their own entries', () => {
		expect(canEditEntry(member, 2)).toBe(true)
		expect(canEditEntry(member, 1)).toBe(false)
		expect(canEditEntry(member, null)).toBe(false)
		expect(canAssignSharedEntries(member)).toBe(false)
		expect(assignableMembers(member, members)).toEqual([member])
	})

	it('lets non-members edit nothing', () => {
		expect(canEditEntry(null, 1)).toBe(false)
	})
})

describe('member options', () => {
	it('offers all members and shared to admins', () => {
		expect(memberOptions(admin, members, 'Shared').map((option) => option.label)).toEqual(['Alice', 'Bob', 'Grandma', 'Shared'])
	})

	it('offers only themselves to members', () => {
		expect(memberOptions(member, members, 'Shared')).toEqual([{ id: 2, label: 'Bob' }])
	})

	it('preselects the current user for new entries and the stored member for existing ones', () => {
		const options = memberOptions(admin, members, 'Shared')

		expect(initialMemberOption(options, undefined, admin).id).toBe(1)
		expect(initialMemberOption(options, 3, admin).id).toBe(3)
		expect(initialMemberOption(options, null, admin).id).toBe(SHARED_OPTION_ID)
	})

	it('converts the shared option to a null member id', () => {
		expect(memberIdOfOption({ id: SHARED_OPTION_ID })).toBeNull()
		expect(memberIdOfOption({ id: 2 })).toBe(2)
	})
})
