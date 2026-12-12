<template>
	<div class="receipt-source">
		<p>{{ t(APP_ID, 'Take a photo of the receipt or choose an image. Date, amount and shop are filled in automatically, and you can check them before saving.') }}</p>
		<div class="receipt-source__actions">
			<NcButton @click="fileInput.click()">
				<template #icon>
					<IconCamera :size="20" />
				</template>
				{{ t(APP_ID, 'Take photo or upload image') }}
			</NcButton>
			<NcButton @click="chooseInNextcloud">
				<template #icon>
					<IconFolderOpen :size="20" />
				</template>
				{{ t(APP_ID, 'Choose image in Nextcloud') }}
			</NcButton>
		</div>
		<input
			ref="fileInput"
			class="receipt-source__file-input"
			type="file"
			accept="image/*"
			@change="emitUploadedFile">
	</div>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { onMounted, useTemplateRef } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import IconCamera from 'vue-material-design-icons/Camera.vue'
import IconFolderOpen from 'vue-material-design-icons/FolderOpen.vue'
import { APP_ID } from '../../appId.js'
import { pickNextcloudFile } from '../../services/nextcloudFilePicker.js'
import { SOURCE_NEXTCLOUD, SOURCE_UPLOAD } from './useReceiptReading.js'

const props = defineProps({
	startSource: { type: String, default: null },
})

const emit = defineEmits(['uploaded', 'picked'])

const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp']

const fileInput = useTemplateRef('fileInput')

/**
 * @param {Event} event change of the file input
 */
function emitUploadedFile(event) {
	const [file] = event.target.files
	event.target.value = ''
	if (file) {
		emit('uploaded', file)
	}
}

/**
 * Lets the user pick an image in the Nextcloud files.
 */
async function chooseInNextcloud() {
	const path = await pickNextcloudFile(t(APP_ID, 'Choose receipt'), t(APP_ID, 'Choose'), IMAGE_MIME_TYPES)
	if (path) {
		emit('picked', path)
	}
}

onMounted(() => {
	if (props.startSource === SOURCE_UPLOAD) {
		fileInput.value.click()
	} else if (props.startSource === SOURCE_NEXTCLOUD) {
		chooseInNextcloud()
	}
})
</script>

<style scoped lang="scss">
.receipt-source {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 4);

	&__actions {
		display: flex;
		flex-wrap: wrap;
		gap: calc(var(--default-grid-baseline) * 2);
	}

	&__file-input {
		display: none;
	}
}
</style>
