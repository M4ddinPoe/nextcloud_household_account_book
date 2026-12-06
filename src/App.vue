<template>
	<NcContent appName="household_account_book">
		<NcAppContent>
			<NcLoadingIcon v-if="!projectStore.hasLoaded" :size="64" />
			<NcNoteCard
				v-else-if="projectStore.hasLoadError"
				type="error"
				:text="t(APP_ID, 'The household account books could not be loaded.')" />
			<ProjectOverview v-else-if="projectStore.activeProject" :project="projectStore.activeProject" />
			<CreateProjectView v-else />
		</NcAppContent>
	</NcContent>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { onMounted } from 'vue'
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcContent from '@nextcloud/vue/components/NcContent'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import CreateProjectView from './views/CreateProjectView.vue'
import ProjectOverview from './views/ProjectOverview.vue'
import { APP_ID } from './appId.js'
import { useProjectStore } from './store/projects.js'

const projectStore = useProjectStore()

onMounted(projectStore.loadProjects)
</script>
