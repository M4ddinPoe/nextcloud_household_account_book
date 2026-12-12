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
			:inputLabel="isExpense ? t(APP_ID, 'Paid by') : t(APP_ID, 'Member')" />
		<ShareEditor v-if="isExpense" v-model="shareDraft" :amountCents="amountCents" />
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
import { computed, ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import ShareEditor from '../expenses/ShareEditor.vue'
import CategorySelect from './CategorySelect.vue'
import { APP_ID } from '../../appId.js'
import { isIncome } from '../../models/entryTypes.js'
import { createShareDraft, toSharesRequest } from '../../models/expenseDraft.js'
import { initialMemberOption, memberOptions } from '../../models/memberOptions.js'
import { centsToInputText, parseAmountToCents } from '../../models/money.js'
import { shareErrorMessage } from '../../models/shareErrors.js'

const props = defineProps({
	entry: { type: Object, default: null },
	entryType: { type: String, required: true },
	members: { type: Array, required: true },
	categories: { type: Array, required: true },
	membership: { type: Object, default: null },
	saveEntry: { type: Function, required: true },
})

const emit = defineEmits(['done'])

const isExpense = !isIncome(props.entryType)
const options = memberOptions(props.membership, props.members)
const title = ref(props.entry?.title ?? '')
const amountText = ref(props.entry ? centsToInputText(props.entry.amountCents) : '')
const categoryId = ref(props.entry?.categoryId ?? null)
const selectedMember = ref(initialMemberOption(options, props.entry?.payerMemberId, props.membership))
const shareDraft = ref(createShareDraft(props.entry, props.members))
const errorMessage = ref('')
const isSaving = ref(false)

const amountCents = computed(() => parseAmountToCents(amountText.value))

/**
 * @param {object} sharesRequest result of toSharesRequest, empty for income
 * @return {string} message of the first invalid input, empty if everything is valid
 */
function validationError(sharesRequest) {
	if (amountCents.value === null || amountCents.value === 0) {
		return t(APP_ID, 'Please enter a positive amount, e.g. 12.50.')
	}
	if (selectedMember.value === null) {
		return isExpense ? t(APP_ID, 'Please choose who paid.') : t(APP_ID, 'Please choose a member.')
	}
	return sharesRequest.error ? shareErrorMessage(sharesRequest.error) : ''
}

/**
 * Validates locally, saves the entry and closes the form on success. Only expenses are shared.
 */
async function submit() {
	const sharesRequest = isExpense ? toSharesRequest(shareDraft.value) : { splitMode: null, shares: [] }
	errorMessage.value = validationError(sharesRequest)
	if (errorMessage.value) {
		return
	}
	isSaving.value = true
	try {
		await props.saveEntry({
			title: title.value.trim(),
			amountCents: amountCents.value,
			type: props.entryType,
			payerMemberId: selectedMember.value?.id ?? null,
			categoryId: categoryId.value,
			...sharesRequest,
		})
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
