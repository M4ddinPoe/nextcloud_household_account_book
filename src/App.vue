<template>
	<NcContent appName="household_account_book">
		<ProjectNavigation v-if="activeProject" :project="activeProject" />
		<NcAppContent>
			<NcNoteCard
				v-if="projectStore.hasLoadError"
				type="error"
				:text="t(APP_ID, 'The household account books could not be loaded.')" />
			<RouterView v-else-if="projectStore.hasLoaded" />
			<NcLoadingIcon v-else :size="64" />
		</NcAppContent>
	</NcContent>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcContent from '@nextcloud/vue/components/NcContent'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import ProjectNavigation from './components/ProjectNavigation.vue'
import { APP_ID } from './appId.js'
import { useProjectStore } from './store/projects.js'

const projectStore = useProjectStore()
const route = useRoute()

const activeProject = computed(() => {
	const projectId = Number(route.params.projectId)
	return Number.isNaN(projectId) ? null : projectStore.projectById(projectId)
})
</script>
