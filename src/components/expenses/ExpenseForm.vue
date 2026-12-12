<template>
	<form class="expense-form" @submit.prevent="submit">
		<NcTextField
			ref="titleField"
			v-model="title"
			:label="t(APP_ID, 'Title')"
			:maxlength="255"
			required />
		<div class="expense-form__line">
			<NcTextField
				v-model="amountText"
				:label="t(APP_ID, 'Amount in €')"
				inputmode="decimal"
				required />
			<NcDateTimePickerNative v-model="date" type="date" :label="t(APP_ID, 'Date')" />
		</div>
		<div class="expense-form__line">
			<CategorySelect v-model="categoryId" :categories="categories" />
			<NcSelect
				v-model="payer"
				:options="payerOptions"
				:clearable="false"
				:inputLabel="t(APP_ID, 'Paid by')" />
		</div>
		<ShareEditor v-model="shareDraft" :amountCents="amountCents" />
		<NcNoteCard v-if="errorMessage" type="error" :text="errorMessage" />
		<div class="expense-form__actions">
			<NcButton type="submit" variant="primary" :disabled="isSaving">
				{{ t(APP_ID, 'Save') }}
			</NcButton>
			<NcButton
				v-if="allowsAddingNext"
				type="submit"
				:disabled="isSaving"
				data-adds-next>
				{{ t(APP_ID, 'Save and next') }}
			</NcButton>
			<NcButton variant="tertiary" @click="emit('done')">
				{{ t(APP_ID, 'Cancel') }}
			</NcButton>
		</div>
	</form>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed, onMounted, ref, useTemplateRef } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDateTimePickerNative from '@nextcloud/vue/components/NcDateTimePickerNative'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcSelect from '@nextcloud/vue/components/NcSelect'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import CategorySelect from '../overview/CategorySelect.vue'
import ShareEditor from './ShareEditor.vue'
import { APP_ID } from '../../appId.js'
import { createShareDraft, SHARE_ERROR_INVALID_PERCENT, SHARE_ERROR_NO_PARTICIPANTS, toSharesRequest } from '../../models/expenseDraft.js'
import { centsToInputText, parseAmountToCents } from '../../models/money.js'
import { localIsoDate, toLocalDate } from '../../models/period.js'
import { assignableMembers } from '../../models/permissions.js'

const props = defineProps({
	expense: { type: Object, default: null },
	suggestion: { type: Object, default: null },
	members: { type: Array, required: true },
	categories: { type: Array, required: true },
	membership: { type: Object, default: null },
	saveExpense: { type: Function, required: true },
	allowsAddingNext: { type: Boolean, default: false },
})

const emit = defineEmits(['done', 'next'])

const payerOptions = assignableMembers(props.membership, props.members).map((member) => ({ id: member.id, label: member.displayName }))
const initialValues = props.expense ?? props.suggestion
const wantedPayerId = initialValues?.payerMemberId ?? props.membership?.id
const title = ref(initialValues?.title ?? '')
const amountText = ref(Number.isInteger(initialValues?.amountCents) ? centsToInputText(initialValues.amountCents) : '')
const date = ref(toLocalDate(initialValues?.date ?? localIsoDate()))
const categoryId = ref(initialValues?.categoryId ?? null)
const payer = ref(payerOptions.find((option) => option.id === wantedPayerId) ?? payerOptions[0] ?? null)
const shareDraft = ref(createShareDraft(initialValues, props.members))
const errorMessage = ref('')
const isSaving = ref(false)

const amountCents = computed(() => parseAmountToCents(amountText.value))
const titleField = useTemplateRef('titleField')

onMounted(() => titleField.value.focus())

const SHARE_ERROR_MESSAGES = {
	[SHARE_ERROR_NO_PARTICIPANTS]: t(APP_ID, 'Please choose at least one member who shares the expense.'),
	[SHARE_ERROR_INVALID_PERCENT]: t(APP_ID, 'Please enter a percentage greater than zero for every participant, e.g. 33.33.'),
}

/**
 * @param {{error?: string}} sharesRequest result of toSharesRequest
 * @return {string} message of the first invalid input, empty if everything is valid
 */
function validationError(sharesRequest) {
	if (amountCents.value === null || amountCents.value === 0) {
		return t(APP_ID, 'Please enter a positive amount, e.g. 12.50.')
	}
	if (date.value === null) {
		return t(APP_ID, 'Please enter a valid date.')
	}
	if (payer.value === null) {
		return t(APP_ID, 'Please choose who paid.')
	}
	return sharesRequest.error ? SHARE_ERROR_MESSAGES[sharesRequest.error] ?? t(APP_ID, 'The percentages must add up to 100 percent.') : ''
}

/**
 * Validates locally, saves the expense and on success closes the form or asks for an empty one for the next expense.
 *
 * @param {SubmitEvent} event submission, its submitter is the clicked button or the default button on enter
 */
async function submit(event) {
	const addsNext = event.submitter?.hasAttribute('data-adds-next') ?? false
	const sharesRequest = toSharesRequest(shareDraft.value)
	errorMessage.value = validationError(sharesRequest)
	if (errorMessage.value) {
		return
	}
	isSaving.value = true
	try {
		const values = {
			title: title.value.trim(),
			amountCents: amountCents.value,
			categoryId: categoryId.value,
			date: localIsoDate(date.value),
			payerMemberId: payer.value.id,
			...sharesRequest,
		}
		await props.saveExpense(values)
		emit(addsNext ? 'next' : 'done', values)
	} catch (error) {
		errorMessage.value = error.response?.data?.message ?? t(APP_ID, 'The expense could not be saved.')
	} finally {
		isSaving.value = false
	}
}
</script>

<style scoped lang="scss">
.expense-form {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 2);
	padding: calc(var(--default-grid-baseline) * 2);
	border: 1px solid var(--color-border);
	border-radius: var(--border-radius-large);

	&__line {
		display: grid;
		grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr));
		gap: calc(var(--default-grid-baseline) * 2);
		align-items: end;
	}

	&__actions {
		display: flex;
		gap: calc(var(--default-grid-baseline) * 2);
	}
}
</style>
