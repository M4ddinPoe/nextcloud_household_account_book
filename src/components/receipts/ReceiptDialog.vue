<template>
	<NcDialog
		:name="t(APP_ID, 'Capture receipt')"
		:size="step === STEP_REVIEW ? 'large' : 'normal'"
		@update:open="(isOpen) => !isOpen && emit('close')">
		<NcNoteCard v-if="errorMessage" type="error" :text="errorMessage" />
		<ReceiptSourceChooser
			v-if="step === STEP_CHOOSE"
			:startSource="startSource"
			@uploaded="readUploadedImage"
			@picked="readNextcloudImage" />
		<div v-else-if="step === STEP_READING" class="receipt-dialog__reading">
			<NcLoadingIcon :size="32" />
			<span>{{ t(APP_ID, 'Reading the receipt …') }}</span>
		</div>
		<div v-else class="receipt-dialog__review">
			<ReceiptImageViewer class="receipt-dialog__image" :src="imageUrl" />
			<div class="receipt-dialog__form">
				<NcNoteCard
					v-if="hasReadNothing"
					type="warning"
					:text="t(APP_ID, 'Date and amount could not be read. Please enter them from the receipt.')" />
				<ReceiptReaderNote :reader="reader" />
				<ExpenseForm
					:suggestion="{ ...suggestion, ...rememberedSplit }"
					:members="members"
					:categories="categories"
					:membership="membership"
					:saveExpense="saveExpense"
					allowsAddingNext
					@done="emit('close')"
					@next="captureNextReceipt" />
			</div>
		</div>
	</NcDialog>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { ref } from 'vue'
import NcDialog from '@nextcloud/vue/components/NcDialog'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import ExpenseForm from '../expenses/ExpenseForm.vue'
import ReceiptImageViewer from './ReceiptImageViewer.vue'
import ReceiptReaderNote from './ReceiptReaderNote.vue'
import ReceiptSourceChooser from './ReceiptSourceChooser.vue'
import { APP_ID } from '../../appId.js'
import { STEP_CHOOSE, STEP_READING, STEP_REVIEW, useReceiptReading } from './useReceiptReading.js'

defineProps({
	members: { type: Array, required: true },
	categories: { type: Array, required: true },
	membership: { type: Object, default: null },
	saveExpense: { type: Function, required: true },
})

const emit = defineEmits(['close'])

const { step, startSource, imageUrl, suggestion, reader, hasReadNothing, errorMessage, readUploadedImage, readNextcloudImage, restart } = useReceiptReading()

const rememberedSplit = ref(null)

/**
 * Keeps payer and split of the saved expense for the next receipt and opens the source of the last image again.
 *
 * @param {{payerMemberId: number, splitMode: string, shares: Array}} savedValues values of the saved expense
 */
function captureNextReceipt({ payerMemberId, splitMode, shares }) {
	rememberedSplit.value = { payerMemberId, splitMode, shares }
	restart()
}
</script>

<style scoped lang="scss">
.receipt-dialog {
	&__reading {
		display: flex;
		align-items: center;
		gap: calc(var(--default-grid-baseline) * 2);
		padding-block: calc(var(--default-grid-baseline) * 6);
	}

	&__review {
		display: flex;
		flex-wrap: wrap;
		gap: calc(var(--default-grid-baseline) * 4);
		align-items: flex-start;
	}

	&__image {
		flex: 1 1 240px;
		min-width: 0;
	}

	&__form {
		flex: 2 1 540px;
		min-width: 0;
		display: flex;
		flex-direction: column;
		gap: calc(var(--default-grid-baseline) * 2);
	}
}
</style>
