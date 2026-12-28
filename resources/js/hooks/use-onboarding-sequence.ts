import { useSyncExternalStore } from "react"

// Coordinates the order of the app's onboarding dialogs so they never stack:
// any later prompt can wait on the notifications step (shown-and-closed, or
// determined not applicable).
let permissionsStepResolved = false
const listeners = new Set<() => void>()

function notify(): void {
	listeners.forEach((listener) => listener())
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

function getPermissionsSnapshot(): boolean {
	return permissionsStepResolved
}

function getServerSnapshot(): boolean {
	return false
}

export function usePermissionsStepResolved(): boolean {
	return useSyncExternalStore(
		subscribe,
		getPermissionsSnapshot,
		getServerSnapshot
	)
}
