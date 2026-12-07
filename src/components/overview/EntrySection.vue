<template>
	<section class="entry-section">
		<h3 class="entry-section__heading">
			<span>{{ heading }}</span>
			<span>{{ formatCents(totalCents) }}</span>
		</h3>
		<p v-if="entries.length === 0 && !isAdding" class="entry-section__empty">
			{{ t(APP_ID, 'No entries yet') }}
		</p>
		<ul class="entry-section__list">
			<EntryRow
				v-for="entry in entries"
				:key="entry.id"
				:entry="entry"
				:members="members"
				:membership="membership"
				:saveEntry="saveEntry"
				:removeEntry="removeEntry" />
		</ul>
		<EntryForm
			v-if="isAdding"
			:entryType="entryType"
			:members="members"
			:membership="membership"
			:saveEntry="(values) => saveEntry(null, values)"
			@done="isAdding = false" />
		<NcButton v-else-if="canAddEntries" @click="isAdding = true">
			{{ t(APP_ID, 'Add entry') }}
		</NcButton>
	</section>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed, ref } from 'vue'
import NcButton from '@nextcloud/vue/components/NcButton'
import EntryForm from './EntryForm.vue'
import EntryRow from './EntryRow.vue'
import { APP_ID } from '../../appId.js'
import { formatCents } from '../../models/money.js'
import { assignableMembers, canAssignSharedEntries } from '../../models/permissions.js'

const props = defineProps({
	heading: { type: String, required: true },
	entryType: { type: String, required: true },
	entries: { type: Array, required: true },
	members: { type: Array, required: true },
	membership: { type: Object, default: null },
	saveEntry: { type: Function, required: true },
	removeEntry: { type: Function, required: true },
})

const isAdding = ref(false)

const totalCents = computed(() => props.entries.reduce((sum, entry) => sum + entry.amountCents, 0))
const canAddEntries = computed(() => canAssignSharedEntries(props.membership)
	|| assignableMembers(props.membership, props.members).length > 0)
</script>

<style scoped lang="scss">
.entry-section {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 2);

	&__heading {
		display: flex;
		justify-content: space-between;
	}

	&__list {
		display: flex;
		flex-direction: column;
		gap: var(--default-grid-baseline);
	}

	&__empty {
		color: var(--color-text-maxcontrast);
	}
}
</style>
