import { useEffect, useEffectEvent } from "react"
import { isAxiosError } from "axios"
import { useApp } from "@/contexts/AppContext"
import Axios from "@/lib/axios"
import toast from "@/lib/toast"
import { invalidateAuth } from "@/middleware/auth"
import {
	clearStoredReferralCode,
	getStoredReferralCode,
} from "@/queries/referrals"
import { oneTap } from "@/routes/login/google"

type GoogleId = {
	initialize: (config: {
		client_id: string
		callback: (response: { credential: string }) => void
		auto_select?: boolean
		cancel_on_tap_outside?: boolean
		context?: "signin" | "signup" | "use"
		itp_support?: boolean
		use_fedcm_for_prompt?: boolean
	}) => void
	prompt: () => void
	cancel: () => void
}

declare global {
	interface Window {
		google?: { accounts: { id: GoogleId } }
	}
}

/** The OAuth client Socialite uses (GOOGLE_CLIENT_ID); without it there's no One Tap. */
const CLIENT_ID = import.meta.env.VITE_GOOGLE_CLIENT_ID as string | undefined

/** Switched off for now; set to true to offer One Tap on the order page again. */
const ONE_TAP_ENABLED = false

let loading: Promise<GoogleId | null> | null = null

/** Whoever is waiting on One Tap right now; Google takes one callback for the page. */
let onCredential: ((credential: string) => void) | null = null

/** Google's script, loaded once and only when a page asks for One Tap. */
function loadGoogle(): Promise<GoogleId | null> {
	if (!CLIENT_ID) {
		return Promise.resolve(null)
	}

	loading ??= new Promise((resolve) => {
		const script = document.createElement("script")
		script.src = "https://accounts.google.com/gsi/client"
		script.async = true
		script.onload = () => {
			const id = window.google?.accounts.id ?? null

			id?.initialize({
				client_id: CLIENT_ID,
				callback: (response) => onCredential?.(response.credential),
				auto_select: true,
				cancel_on_tap_outside: false,
				context: "signin",
				itp_support: true,
				use_fedcm_for_prompt: true,
			})

			resolve(id)
		}
		// Blocked or offline: the "Continue with Google" button still works.
		script.onerror = () => {
			loading = null
			resolve(null)
		}
		document.head.appendChild(script)
	})

	return loading
}

/**
 * Google's One Tap prompt ("Continue as Wanjiru") while `enabled`: one tap
 * signs the person in, or up, without leaving the page.
 */
export function useGoogleOneTap(enabled: boolean) {
	const { setLocalStorage } = useApp()

	const signIn = useEffectEvent((credential: string) =>
		Axios.get("/sanctum/csrf-cookie")
			.then(() =>
				Axios.post<{ message: string; data: string }>(oneTap().url, {
					credential,
					ref: getStoredReferralCode(),
				})
			)
			.then((response) => {
				setLocalStorage("sanctumToken", response.data.data)
				clearStoredReferralCode()
				invalidateAuth()
				toast.success(response.data.message)
			})
			.catch((error: unknown) =>
				toast.error("Couldn't sign you in", {
					description:
						(isAxiosError(error) && error.response?.data?.message) ||
						"Please try Continue with Google instead.",
				})
			)
	)

	useEffect(() => {
		if (!ONE_TAP_ENABLED || !enabled) {
			return
		}

		let cancelled = false

		onCredential = (credential) => signIn(credential)

		loadGoogle().then((id) => {
			if (!cancelled) {
				id?.prompt()
			}
		})

		return () => {
			cancelled = true
			onCredential = null
			window.google?.accounts.id.cancel()
		}
	}, [enabled])
}
