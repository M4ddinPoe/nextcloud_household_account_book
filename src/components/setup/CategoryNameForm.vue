<template>
	<form class="category-name-form" @submit.prevent="submit">
		<NcTextField
			v-model="name"
			:label="label"
			:maxlength="255"
			required />
		<IconButton
			type="submit"
			variant="primary"
			:label="t(APP_ID, 'Save')"
			:disabled="name.trim() === '' || isSaving">
			<IconCheck :size="20" />
		</IconButton>
		<IconButton :label="t(APP_ID, 'Cancel')" @click="emit('done')">
			<IconClose :size="20" />
		</IconButton>
		<NcNoteCard v-if="errorMessage" type="error" :text="errorMessage" />
	</form>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { ref } from 'vue'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import IconCheck from 'vue-material-design-icons/Check.vue'
import IconClose from 'vue-material-design-icons/Close.vue'
import IconButton from '../IconButton.vue'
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
