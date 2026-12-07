<template>
	<form class="entry-form" @submit.prevent="submit">
		<NcTextField
			v-model="title"
			:label="t(APP_ID, 'Title')"
			:maxlength="255"
			required />
		<NcTextField
			v-model="amountText"
			:label="t(APP_ID, 'Amount in €')"
			inputmode="decimal"
			required />
		<CategorySelect v-model="categoryId" :categories="categories" />
		<NcSelect
			v-model="selectedMember"
			:options="options"
			:clearable="false"
			:inputLabel="t(APP_ID, 'Member')" />
		<NcNoteCard v-if="errorMessage" type="error" :text="errorMessage" />
		<div class="entry-form__actions">
			<NcButton type="submit" variant="primary" :disabled="isSaving">
				{{ t(APP_ID, 'Save') }}
			</NcButton>
			<NcButton variant="tertiary" @click="emit('done')">
				{{ t(APP_ID, 'Cancel') }}
			</NcButton>
		</div>
	</form>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import CategorySelect from './CategorySelect.vue'
import { APP_ID } from '../../appId.js'
import { initialMemberOption, memberIdOfOption, memberOptions } from '../../models/memberOptions.js'
import { centsToInputText, parseAmountToCents } from '../../models/money.js'

const props = defineProps({
	entry: { type: Object, default: null },
	entryType: { type: String, required: true },
	members: { type: Array, required: true },
	categories: { type: Array, required: true },
	membership: { type: Object, default: null },
	saveEntry: { type: Function, required: true },
})

const emit = defineEmits(['done'])

const options = memberOptions(props.membership, props.members, t(APP_ID, 'Shared'))
const title = ref(props.entry?.title ?? '')
const amountText = ref(props.entry ? centsToInputText(props.entry.amountCents) : '')
const categoryId = ref(props.entry?.categoryId ?? null)
const selectedMember = ref(initialMemberOption(options, props.entry?.memberId, props.membership))
const errorMessage = ref('')
const isSaving = ref(false)

/**
 * @param {number} amountCents validated amount
 * @return {object} values of the entry as the API expects them
 */
function entryValues(amountCents) {
	return {
		title: title.value.trim(),
		amountCents,
		type: props.entryType,
		memberId: memberIdOfOption(selectedMember.value),
		categoryId: categoryId.value,
	}
}

/**
 * Validates the amount locally, saves the entry and closes the form on success.
 */
async function submit() {
	const amountCents = parseAmountToCents(amountText.value)
	if (amountCents === null || amountCents === 0) {
		errorMessage.value = t(APP_ID, 'Please enter a positive amount, e.g. 12.50.')
		return
	}
	isSaving.value = true
	try {
		await props.saveEntry(entryValues(amountCents))
		emit('done')
	} catch (error) {
		errorMessage.value = error.response?.data?.message ?? t(APP_ID, 'The entry could not be saved.')
	} finally {
		isSaving.value = false
	}
}
</script>

<style scoped lang="scss">
.entry-form {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 2);
	padding: calc(var(--default-grid-baseline) * 2);
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius-large);

	&__actions {
		display: flex;
		gap: calc(var(--default-grid-baseline) * 2);
	}
}
</style>
