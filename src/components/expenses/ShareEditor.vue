<template>
	<fieldset class="share-editor">
		<legend>{{ t(APP_ID, 'Shared by') }}</legend>
		<NcCheckboxRadioSwitch :modelValue="draft.isUnequal" type="switch" @update:modelValue="changeUnequal">
			{{ t(APP_ID, 'Split unequally') }}
		</NcCheckboxRadioSwitch>
		<div class="share-editor__participants" :class="{ 'share-editor__participants--unequal': draft.isUnequal }">
			<div v-for="participant in draft.participants" :key="participant.memberId" class="share-editor__row">
				<NcCheckboxRadioSwitch
					class="share-editor__member"
					:modelValue="participant.isSelected"
					@update:modelValue="(isSelected) => changeParticipant(participant.memberId, { isSelected })">
					{{ participant.name }}
				</NcCheckboxRadioSwitch>
				<NcTextField
					v-if="draft.isUnequal && participant.isSelected"
					class="share-editor__percent"
					:modelValue="participant.percentText"
					:label="t(APP_ID, 'Percentage')"
					:aria-label="t(APP_ID, 'Percentage of {name}', { name: participant.name })"
					inputmode="decimal"
					@update:modelValue="(percentText) => changeParticipant(participant.memberId, { percentText })" />
				<span v-if="participant.isSelected" class="share-editor__amount">
					{{ formatCents(preview.get(participant.memberId) ?? 0) }}
				</span>
			</div>
		</div>
		<p v-if="draft.isUnequal" class="share-editor__total" :class="[{ 'share-editor__total--invalid': totalBasisPoints !== FULL_BASIS_POINTS }]">
			{{ t(APP_ID, 'Total: {percent} %', { percent: basisPointsToInputText(totalBasisPoints) }) }}
		</p>
	</fieldset>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import { APP_ID } from '../../appId.js'
import { distributeEvenly, previewCents, selectedBasisPoints } from '../../models/expenseDraft.js'
import { basisPointsToInputText, FULL_BASIS_POINTS } from '../../models/expenseShares.js'
import { formatCents } from '../../models/money.js'

const draft = defineModel({ type: Object, required: true })

const props = defineProps({
	amountCents: { type: Number, default: null },
})

const preview = computed(() => previewCents(draft.value, props.amountCents))
const totalBasisPoints = computed(() => selectedBasisPoints(draft.value))

/**
 * Starting an unequal split proposes equal percentages that the user then adjusts.
 *
 * @param {boolean} isUnequal whether the expense is split by percentages
 */
function changeUnequal(isUnequal) {
	const changedDraft = { ...draft.value, isUnequal }
	draft.value = isUnequal ? distributeEvenly(changedDraft) : changedDraft
}

/**
 * @param {number} memberId participant to change
 * @param {object} changes new values of the participant
 */
function changeParticipant(memberId, changes) {
	const participants = draft.value.participants
		.map((participant) => participant.memberId === memberId ? { ...participant, ...changes } : participant)
	const changedDraft = { ...draft.value, participants }
	draft.value = draft.value.isUnequal && 'isSelected' in changes ? distributeEvenly(changedDraft) : changedDraft
}
</script>

<style scoped lang="scss">
.share-editor {
	display: flex;
	flex-direction: column;
	gap: var(--default-grid-baseline);

	legend {
		font-weight: bold;
	}

	&__participants {
		display: grid;
		grid-template-columns: max-content 10em 1fr;
		grid-auto-rows: minmax(var(--default-clickable-area), auto);
		align-items: center;
		gap: var(--default-grid-baseline) calc(var(--default-grid-baseline) * 2);
	}

	&__participants--unequal {
		row-gap: calc(var(--default-grid-baseline) + 5px);
	}

	&__row {
		display: contents;
	}

	&__member {
		grid-column: 1;
	}

	&__percent {
		grid-column: 2;
	}

	&__amount {
		grid-column: 3;
		justify-self: end;
		color: var(--color-text-maxcontrast);
		font-variant-numeric: tabular-nums;
	}

	&__total--invalid {
		color: var(--color-text-error, var(--color-error));
	}
}
</style>
