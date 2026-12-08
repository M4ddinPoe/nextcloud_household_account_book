<template>
	<div v-if="project" class="setup">
		<h2>{{ t(APP_ID, 'Setup') }}: {{ project.title }}</h2>
		<NcNoteCard v-if="!isAdmin" type="info" :text="t(APP_ID, 'Only the admin can change the setup.')" />
		<ProjectTitleSettings :project="project" :isAdmin="isAdmin" />
		<MemberSettings :project="project" :isAdmin="isAdmin" />
		<CategorySettings :projectId="project.id" :isAdmin="isAdmin" />
		<template v-if="isAdmin">
			<ExportSettings :key="`export-${project.id}`" :projectId="project.id" />
			<ImportSettings :key="`import-${project.id}`" :projectId="project.id" />
		</template>
	</div>
</template>

<script setup>
import { getCurrentUser } from '@nextcloud/auth'
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import CategorySettings from '../components/setup/CategorySettings.vue'
import ExportSettings from '../components/setup/ExportSettings.vue'
import ImportSettings from '../components/setup/ImportSettings.vue'
import MemberSettings from '../components/setup/MemberSettings.vue'
import ProjectTitleSettings from '../components/setup/ProjectTitleSettings.vue'
import { APP_ID } from '../appId.js'
import { findMembership } from '../models/permissions.js'
import { useProjectStore } from '../store/projects.js'

const props = defineProps({
	projectId: { type: Number, required: true },
})

const projectStore = useProjectStore()

const project = computed(() => projectStore.projectById(props.projectId))
const isAdmin = computed(() => findMembership(project.value, getCurrentUser()?.uid)?.role === 'admin')
</script>

<style scoped lang="scss">
.setup {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 6);
	max-width: 700px;
	margin: 0 auto;
	padding: calc(var(--default-grid-baseline) * 4);
}
</style>
