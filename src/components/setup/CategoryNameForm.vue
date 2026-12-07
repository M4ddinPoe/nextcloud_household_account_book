<template>
	<form class="category-name-form" @submit.prevent="submit">
		<NcTextField
			v-model="name"
			:label="label"
			:maxlength="255"
			required />
		<NcButton type="submit" variant="primary" :disabled="name.trim() === '' || isSaving">
			{{ t(APP_ID, 'Save') }}
		</NcButton>
		<NcButton variant="tertiary" @click="emit('done')">
			{{ t(APP_ID, 'Cancel') }}
		</NcButton>
		<NcNoteCard v-if="errorMessage" type="error" :text="errorMessage" />
	</form>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import { APP_ID } from '../../appId.js'

const props = defineProps({
	label: { type: String, required: true },
	initialName: { type: String, default: '' },
	saveName: { type: Function, required: true },
})

const emit = defineEmits(['done'])

const name = ref(props.initialName)
const errorMessage = ref('')
const isSaving = ref(false)

/**
 * Saves the name and closes the form on success.
 */
async function submit() {
	errorMessage.value = ''
	isSaving.value = true
	try {
		await props.saveName(name.value.trim())
		emit('done')
	} catch (error) {
		errorMessage.value = error.response?.data?.message ?? t(APP_ID, 'The category could not be saved.')
	} finally {
		isSaving.value = false
	}
}
</script>

<style scoped lang="scss">
.category-name-form {
	display: flex;
	flex-wrap: wrap;
	align-items: flex-end;
	gap: calc(var(--default-grid-baseline) * 2);
}
</style>
