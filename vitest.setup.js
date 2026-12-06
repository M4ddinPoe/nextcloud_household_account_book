// jsdom does not implement ResizeObserver, which several @nextcloud/vue components use.
globalThis.ResizeObserver ??= class {
	observe() {}
	unobserve() {}
	disconnect() {}
}
