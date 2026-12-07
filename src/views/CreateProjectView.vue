<template>
	<form class="create-project" @submit.prevent="submit">
		<h2>{{ t(APP_ID, 'Create a household account book') }}</h2>
		<p>{{ t(APP_ID, 'Give the household account book a title and add the people who share it.') }}</p>
		<NcTextField
			v-model="title"
			:label="t(APP_ID, 'Title')"
			:maxlength="255"
			required />
		<h3>{{ t(APP_ID, 'Members') }}</h3>
		<MemberList :members="members" removable @remove="removeMember" />
		<AddUserMember :excludedUserIds="memberUserIds" @add="addUserMember" />
		<AddCustomMember @add="addCustomMember" />
		<NcNoteCard v-if="errorMessage" type="error" :text="errorMessage" />
		<div class="create-project__actions">
			<NcButton type="submit" variant="primary" :disabled="!canSubmit">
				{{ t(APP_ID, 'Create household account book') }}
			</NcButton>
			<NcButton v-if="projectStore.firstProject" variant="tertiary" @click="cancel">
				{{ t(APP_ID, 'Cancel') }}
			</NcButton>
		</div>
	</form>
</template>

<script setup>
import { getCurrentUser } from '@nextcloud/auth'
import { t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import AddCustomMember from '../components/AddCustomMember.vue'
import AddUserMember from '../components/AddUserMember.vue'
import MemberList from '../components/MemberList.vue'
import { APP_ID } from '../appId.js'
import { containsCustomName, containsUser, createAdminDraft, createCustomDraft, createUserDraft, toMemberRequests } from '../models/members.js'
import { ROUTE_DASHBOARD } from '../routeNames.js'
import { useProjectStore } from '../store/projects.js'

const projectStore = useProjectStore()
const router = useRouter()

const title = ref('')
const members = ref([createAdminDraft(getCurrentUser())])
const errorMessage = ref('')
const isSubmitting = ref(false)

const memberUserIds = computed(() => members.value.map((member) => member.userId).filter(Boolean))
const canSubmit = computed(() => title.value.trim() !== '' && !isSubmitting.value)

/**
 * @param {{userId: string, displayName: string}} user selected Nextcloud user
 */
function addUserMember(user) {
	if (!containsUser(members.value, user.userId)) {
		members.value.push(createUserDraft(user.userId, user.displayName))
	}
}

/**
 * @param {string} name name of the custom member
 */
function addCustomMember(name) {
	if (containsCustomName(members.value, name)) {
		errorMessage.value = t(APP_ID, 'There is already a member named {name}.', { name: name.trim() })
		return
	}
	errorMessage.value = ''
	members.value.push(createCustomDraft(name))
}

/**
 * @param {string} memberKey key of the member to remove
 */
function removeMember(memberKey) {
	members.value = members.value.filter((member) => member.key !== memberKey)
}

/**
 * Returns to the first household account book; works also when the page was opened directly.
 */
function cancel() {
	router.push({ name: ROUTE_DASHBOARD, params: { projectId: projectStore.firstProject.id } })
}

/**
 * Creates the household account book; on success the store shows it instead of this form.
 */
async function submit() {
	errorMessage.value = ''
	isSubmitting.value = true
	try {
		const createdProject = await projectStore.addProject({ title: title.value.trim(), members: toMemberRequests(members.value) })
		await router.push({ name: ROUTE_DASHBOARD, params: { projectId: createdProject.id } })
	} catch (error) {
		errorMessage.value = error.response?.data?.message ?? t(APP_ID, 'The household account book could not be created.')
	} finally {
		isSubmitting.value = false
	}
}
</script>

<style scoped lang="scss">
.create-project {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 4);
	max-width: 600px;
	margin: 0 auto;
	padding: calc(var(--default-grid-baseline) * 4);

	&__actions {
		display: flex;
		gap: calc(var(--default-grid-baseline) * 2);
	}
}
</style>
