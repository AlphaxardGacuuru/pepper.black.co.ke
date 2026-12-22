import { Head } from "@/lib/spa"
import GoogleSignIn from "@/components/google-sign-in"
import { register } from "@/routes"

type Props = {
	googleLoginUrl?: string
}

export default function Login({ googleLoginUrl }: Props) {
	return (
		<>
			<Head title="Log in" />

			<GoogleSignIn
				googleLoginUrl={googleLoginUrl}
				notice="By continuing, you agree to our"
				switchPrompt="Don't have an account?"
				switchText="Sign up"
				switchHref={register().url}
			/>
		</>
	)
}

Login.layout = {
	title: "Log in to your account",
	description: "Continue with your Google account",
}
