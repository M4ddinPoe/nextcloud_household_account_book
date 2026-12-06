<template>
	<NcContent appName="household_account_book">
		<NcAppNavigation :ariaLabel="navigationLabel" />
		<NcAppContent>
			<NcEmptyContent :name="title" :description="description" />
		</NcAppContent>
	</NcContent>
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import NcAppContent from '@nextcloud/vue/components/NcAppContent'
import NcAppNavigation from '@nextcloud/vue/components/NcAppNavigation'
import NcContent from '@nextcloud/vue/components/NcContent'
import NcEmptyContent from '@nextcloud/vue/components/NcEmptyContent'

const title = t('household_account_book', 'Household Account Book')
const navigationLabel = t('household_account_book', 'Household account book navigation')
const description = t('household_account_book', 'No bookings yet')
</script>
