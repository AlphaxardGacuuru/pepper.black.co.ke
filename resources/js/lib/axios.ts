import Axios from "axios"
import { detectPortal } from "@/lib/portal-context"

const AxiosClient = Axios.create({
	baseURL: "/",
	headers: {
		"X-Requested-With": "XMLHttpRequest",
		"Cache-Control": "no-cache, no-store, must-revalidate",
		Pragma: "no-cache",
		Expires: "0",
	},
	withCredentials: true,
	withXSRFToken: true,
})

AxiosClient.interceptors.request.use((config) => {
	const raw = localStorage.getItem("sanctumToken")

	if (raw) {
		try {
			const token = JSON.parse(raw) as string
			if (token) {
				config.headers.Authorization = `Bearer ${token}`
			}
		} catch {
			// malformed storage value — skip
		}
	}

	if (typeof window !== "undefined") {
		config.headers["X-Portal"] = detectPortal(window.location.pathname)
	}

	return config
})

export default AxiosClient
