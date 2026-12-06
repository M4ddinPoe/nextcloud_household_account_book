<template>
	<section class="project-overview">
		<h2>{{ project.title }}</h2>
		<h3>{{ t(APP_ID, 'Members') }}</h3>
		<MemberList :members="memberRows" />
		<NcEmptyContent :name="t(APP_ID, 'No bookings yet')" />
	</section>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import { computed } from 'vue'
import NcEmptyContent from '@nextcloud/vue/components/NcEmptyContent'
import MemberList from '../components/MemberList.vue'
import { APP_ID } from '../appId.js'
import { fromProjectMember } from '../models/members.js'

const props = defineProps({
	project: { type: Object, required: true },
})

const memberRows = computed(() => props.project.members.map(fromProjectMember))
</script>

<style scoped lang="scss">
.project-overview {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 4);
	max-width: 600px;
	margin: 0 auto;
	padding: calc(var(--default-grid-baseline) * 4);
}
</style>
