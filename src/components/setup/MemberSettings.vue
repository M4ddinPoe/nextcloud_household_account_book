<template>
	<section class="member-settings">
		<h3>{{ t(APP_ID, 'Members') }}</h3>
		<MemberList :members="memberRows" :removable="isAdmin" @remove="removeMember" />
		<template v-if="isAdmin">
			<AddUserMember :excludedUserIds="memberUserIds" @add="(user) => addMember({ type: 'user', userId: user.userId })" />
			<AddCustomMember @add="(name) => addMember({ type: 'custom', displayName: name })" />
		</template>
		<NcNoteCard v-if="errorMessage" type="error" :text="errorMessage" />
	</section>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import AddCustomMember from '../AddCustomMember.vue'
import AddUserMember from '../AddUserMember.vue'
import MemberList from '../MemberList.vue'
import { APP_ID } from '../../appId.js'
import { fromProjectMember } from '../../models/members.js'
import { confirmAction } from '../../services/confirmation.js'
import { useFixedEntryStore } from '../../store/fixedEntries.js'
import { useProjectSettingsStore } from '../../store/projectSettings.js'

const props = defineProps({
	project: { type: Object, required: true },
	isAdmin: { type: Boolean, required: true },
})

const projectSettingsStore = useProjectSettingsStore()
const fixedEntryStore = useFixedEntryStore()
const errorMessage = ref('')

const memberRows = computed(() => props.project.members.map(fromProjectMember))
const memberUserIds = computed(() => props.project.members.map((member) => member.userId).filter(Boolean))

/**
 * @param {object} memberRequest Nextcloud user or custom member to add
 */
async function addMember(memberRequest) {
	await runShowingErrors(() => projectSettingsStore.addProjectMember(props.project.id, memberRequest))
}

/**
 * Removes a member after confirmation; their fixed entries become shared entries.
 *
 * @param {string} memberKey key of the member row
 */
async function removeMember(memberKey) {
	const member = props.project.members.find((candidate) => fromProjectMember(candidate).key === memberKey)
	const question = t(APP_ID, 'Remove {name}? Their fixed entries will be kept as shared entries.', { name: member.displayName })
	const isConfirmed = await confirmAction({ title: t(APP_ID, 'Remove member'), text: question, confirmLabel: t(APP_ID, 'Remove'), severity: 'warning' })
	if (!isConfirmed) {
		return
	}
	await runShowingErrors(async () => {
		await projectSettingsStore.removeProjectMember(props.project.id, member.id)
		await fixedEntryStore.loadEntries(props.project.id)
	})
}

/**
 * @param {() => Promise<void>} action asynchronous change to run
 */
async function runShowingErrors(action) {
	errorMessage.value = ''
	try {
		await action()
	} catch (error) {
		errorMessage.value = error.response?.data?.message ?? t(APP_ID, 'The members could not be changed.')
	}
}
</script>

<style scoped lang="scss">
.member-settings {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 3);
}
</style>
