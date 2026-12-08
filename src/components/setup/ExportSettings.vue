<template>
	<section class="export-settings">
		<h3>{{ t(APP_ID, 'Export') }}</h3>
		<p class="export-settings__hint">
			{{ t(APP_ID, 'Exports members, categories, fixed costs and variable costs of this household account book as a file that can be imported again.') }}
		</p>
		<div class="export-settings__actions">
			<IconButton :label="t(APP_ID, 'Download export')" :disabled="isBusy" @click="download">
				<IconDownload :size="20" />
			</IconButton>
			<IconButton :label="t(APP_ID, 'Save export in Nextcloud')" :disabled="isBusy" @click="saveInNextcloud">
				<IconCloudUpload :size="20" />
			</IconButton>
		</div>
		<NcNoteCard v-if="savedPath" type="success" :text="t(APP_ID, 'The export was saved as {path}.', { path: savedPath })" />
		<NcNoteCard v-if="errorMessage" type="error" :text="errorMessage" />
	</section>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { ref } from 'vue'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import IconCloudUpload from 'vue-material-design-icons/CloudUpload.vue'
import IconDownload from 'vue-material-design-icons/Download.vue'
import IconButton from '../IconButton.vue'
import { APP_ID } from '../../appId.js'
import { downloadTextFile } from '../../services/browserDownload.js'
import { pickNextcloudFolder } from '../../services/nextcloudFilePicker.js'
import { fetchExport, saveExportToFiles } from '../../services/transferApi.js'

const props = defineProps({
	projectId: { type: Number, required: true },
})

const isBusy = ref(false)
const savedPath = ref('')
const errorMessage = ref('')

/**
 * Runs an export action and shows its error, if any.
 *
 * @param {function(): Promise<void>} action export action
 */
async function runExport(action) {
	isBusy.value = true
	savedPath.value = ''
	errorMessage.value = ''
	try {
		await action()
	} catch (error) {
		errorMessage.value = error.response?.data?.message ?? t(APP_ID, 'The export failed.')
	} finally {
		isBusy.value = false
	}
}

/**
 * Lets the browser save the export file.
 */
function download() {
	return runExport(async () => {
		const exportFile = await fetchExport(props.projectId)
		downloadTextFile(exportFile.fileName, exportFile.content, 'application/json')
	})
}

/**
 * Saves the export file in a folder of the user's Nextcloud files.
 */
function saveInNextcloud() {
	return runExport(async () => {
		const folderPath = await pickNextcloudFolder(t(APP_ID, 'Choose a folder for the export'), t(APP_ID, 'Save here'))
		if (folderPath !== null) {
			savedPath.value = await saveExportToFiles(props.projectId, folderPath)
		}
	})
}
</script>

<style scoped lang="scss">
.export-settings {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 2);

	&__hint {
		color: var(--color-text-maxcontrast);
	}

	&__actions {
		display: flex;
		gap: var(--default-grid-baseline);
	}
}
</style>
