import { useSyncExternalStore } from "react"

// Coordinates the order of the app's onboarding dialogs so they never stack:
// the PWA install prompt always gets first shot, the notifications prompt
// waits until that step is resolved (shown-and-closed, or determined not
// applicable). Any later prompt can wait on the notifications step in turn.
let pwaInstallStepResolved = false
let permissionsStepResolved = false
const listeners = new Set<() => void>()

function notify(): void {
	listeners.forEach((listener) => listener())
}

export function markPwaInstallStepResolved(): void {
	if (pwaInstallStepResolved) {
		return
	}
	pwaInstallStepResolved = true
	notify()
}

export function markPermissionsStepResolved(): void {
	if (permissionsStepResolved) {
		return
	}
	permissionsStepResolved = true
	notify()
}

function subscribe(callback: () => void): () => void {
	listeners.add(callback)
	return () => listeners.delete(callback)
}

function getPwaSnapshot(): boolean {
	return pwaInstallStepResolved
}

function getPermissionsSnapshot(): boolean {
	return permissionsStepResolved
}

function getServerSnapshot(): boolean {
	return false
}

export function usePwaInstallStepResolved(): boolean {
	return useSyncExternalStore(subscribe, getPwaSnapshot, getServerSnapshot)
}

export function usePermissionsStepResolved(): boolean {
	return useSyncExternalStore(
		subscribe,
		getPermissionsSnapshot,
		getServerSnapshot
	)
}
