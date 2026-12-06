<template>
	<NcEmptyContent
		:name="t(APP_ID, 'Dashboard')"
		:description="t(APP_ID, 'The dashboard will follow soon.')" />
</template>

<script setup>
import { t } from '@nextcloud/l10n'
import NcEmptyContent from '@nextcloud/vue/components/NcEmptyContent'
import { APP_ID } from '../appId.js'
</script>
