<template>
	<section class="import-settings">
		<h3>{{ t(APP_ID, 'Import') }}</h3>
		<div class="import-settings__formats" role="radiogroup" :aria-label="t(APP_ID, 'File type')">
			<NcCheckboxRadioSwitch
				v-for="option in formatOptions"
				:key="option.format"
				v-model="format"
				:value="option.format"
				type="radio"
				name="import-format">
				{{ option.label }}
			</NcCheckboxRadioSwitch>
		</div>
		<p class="import-settings__hint">
			{{ selectedOption.hint }}
		</p>
		<div class="import-settings__actions">
			<IconButton :label="t(APP_ID, 'Upload file')" :disabled="isImporting" @click="fileInput.click()">
				<IconUpload :size="20" />
			</IconButton>
			<IconButton :label="t(APP_ID, 'Choose file in Nextcloud')" :disabled="isImporting" @click="chooseInNextcloud">
				<IconFolderOpen :size="20" />
			</IconButton>
			<input
				ref="fileInput"
				class="import-settings__file-input"
				type="file"
				:accept="selectedOption.accept"
				@change="uploadChosenFile">
		</div>
		<NcNoteCard v-if="summaryLines.length > 0" type="success" :heading="t(APP_ID, 'The import is complete.')">
			<ul>
				<li v-for="line in summaryLines" :key="line">
					{{ line }}
				</li>
			</ul>
		</NcNoteCard>
		<NcNoteCard v-if="errorMessage" type="error" :text="errorMessage" />
	</section>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import IconFolderOpen from 'vue-material-design-icons/FolderOpen.vue'
import IconUpload from 'vue-material-design-icons/Upload.vue'
import IconButton from '../IconButton.vue'
import { APP_ID } from '../../appId.js'
import { pickNextcloudFile } from '../../services/nextcloudFilePicker.js'
import { useProjectImport } from './useProjectImport.js'

const props = defineProps({
	projectId: { type: Number, required: true },
})

const formatOptions = [
	{
		format: 'household_account_book',
		label: t(APP_ID, 'Export of a household account book'),
		accept: '.json,application/json',
		hint: t(APP_ID, 'Adds members, categories, fixed costs and variable costs. Members and categories with the same name are reused, missing ones are created.'),
	},
	{
		format: 'cospend',
		label: t(APP_ID, 'Cospend project (CSV export)'),
		accept: '.csv,text/csv',
		hint: t(APP_ID, 'Adds the bills as variable costs. Members and categories with the same name are reused, missing ones are created. Weights become percentages.'),
	},
]

const format = ref(formatOptions[0].format)
const fileInput = ref(null)
const selectedOption = computed(() => formatOptions.find((option) => option.format === format.value))
const { isImporting, summaryLines, errorMessage, importFile, importPath } = useProjectImport(() => props.projectId)

/**
 * Imports the file chosen on the user's device.
 */
async function uploadChosenFile() {
	const [file] = fileInput.value.files
	if (file) {
		await importFile(format.value, file)
	}
	fileInput.value.value = ''
}

/**
 * Imports a file chosen from the user's Nextcloud files.
 */
async function chooseInNextcloud() {
	const path = await pickNextcloudFile(t(APP_ID, 'Choose a file to import'), t(APP_ID, 'Import'))
	if (path !== null) {
		await importPath(format.value, path)
	}
}
</script>

<style scoped lang="scss">
.import-settings {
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

	&__file-input {
		display: none;
	}
}
</style>
