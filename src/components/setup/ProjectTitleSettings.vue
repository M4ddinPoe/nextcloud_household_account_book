<template>
	<form class="project-title-settings" @submit.prevent="save">
		<h3>{{ t(APP_ID, 'Title') }}</h3>
		<NcTextField
			v-model="title"
			:label="t(APP_ID, 'Title')"
			:maxlength="255"
			:disabled="!isAdmin"
			required />
		<NcNoteCard v-if="errorMessage" type="error" :text="errorMessage" />
		<IconButton
			v-if="isAdmin"
			type="submit"
			variant="primary"
			:label="t(APP_ID, 'Save title')"
			:disabled="!hasChanges || isSaving">
			<IconCheck :size="20" />
		</IconButton>
	</form>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed, ref, watch } from 'vue'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import IconCheck from 'vue-material-design-icons/Check.vue'
import IconButton from '../IconButton.vue'
import { APP_ID } from '../../appId.js'
import { useProjectSettingsStore } from '../../store/projectSettings.js'

const props = defineProps({
	project: { type: Object, required: true },
	isAdmin: { type: Boolean, required: true },
})

const projectSettingsStore = useProjectSettingsStore()
const title = ref(props.project.title)
const errorMessage = ref('')
const isSaving = ref(false)

const hasChanges = computed(() => title.value.trim() !== '' && title.value.trim() !== props.project.title)

watch(() => props.project.title, (savedTitle) => {
	title.value = savedTitle
})

/**
 * Saves the changed title of the household account book.
 */
async function save() {
	errorMessage.value = ''
	isSaving.value = true
	try {
		await projectSettingsStore.changeTitle(props.project.id, title.value.trim())
	} catch (error) {
		errorMessage.value = error.response?.data?.message ?? t(APP_ID, 'The title could not be saved.')
	} finally {
		isSaving.value = false
	}
}
</script>

<style scoped lang="scss">
.project-title-settings {
	display: flex;
	flex-direction: column;
	align-items: flex-start;
	gap: calc(var(--default-grid-baseline) * 2);
}
</style>
