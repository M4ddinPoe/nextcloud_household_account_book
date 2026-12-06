<template>
	<li class="entry-row">
		<EntryForm
			v-if="isEditing"
			:entry="entry"
			:entryType="entry.type"
			:members="members"
			:membership="membership"
			:saveEntry="(values) => saveEntry(entry.id, values)"
			@done="isEditing = false" />
		<template v-else>
			<span class="entry-row__title">{{ entry.title }}</span>
			<span class="entry-row__member">{{ memberName }}</span>
			<span class="entry-row__amount">{{ formatCents(entry.amountCents) }}</span>
			<template v-if="canEdit">
				<NcButton variant="tertiary" @click="isEditing = true">
					{{ t(APP_ID, 'Edit') }}
				</NcButton>
				<NcButton variant="tertiary" @click="removeEntry(entry.id)">
					{{ t(APP_ID, 'Delete') }}
				</NcButton>
			</template>
		</template>
	</li>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import EntryForm from './EntryForm.vue'
import { APP_ID } from '../../appId.js'
import { formatCents } from '../../models/money.js'
import { canEditEntry } from '../../models/permissions.js'

const props = defineProps({
	entry: { type: Object, required: true },
	members: { type: Array, required: true },
	membership: { type: Object, default: null },
	saveEntry: { type: Function, required: true },
	removeEntry: { type: Function, required: true },
})

const isEditing = ref(false)

const canEdit = computed(() => canEditEntry(props.membership, props.entry.memberId))
const memberName = computed(() => props.members.find((member) => member.id === props.entry.memberId)?.displayName
	?? t(APP_ID, 'Shared'))
</script>

<style scoped lang="scss">
.entry-row {
	display: flex;
	align-items: center;
	gap: calc(var(--default-grid-baseline) * 3);

	&__title {
		flex: 1 1 auto;
	}

	&__member {
		color: var(--color-text-maxcontrast);
	}

	&__amount {
		min-width: 110px;
		text-align: end;
		font-variant-numeric: tabular-nums;
	}
}
</style>
