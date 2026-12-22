import { Head } from "@/lib/spa"
import GoogleSignIn from "@/components/google-sign-in"
import { login } from "@/routes"

type Props = {
	googleLoginUrl?: string
}

export default function Register({ googleLoginUrl }: Props) {
	return (
		<>
			<Head title="Sign up" />

			{/* Signing up with Google records the terms as accepted. */}
			<GoogleSignIn
				googleLoginUrl={googleLoginUrl}
				notice="By continuing, you confirm you're 18 or older and agree to our"
				switchPrompt="Already have an account?"
				switchText="Log in"
				switchHref={login().url}
			/>
		</>
	)
}

Register.layout = {
	title: "Create an account",
	description: "Sign up with your Google account",
}
