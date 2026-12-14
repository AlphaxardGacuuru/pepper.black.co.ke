import InputError from "@/components/input-error"
import { Checkbox } from "@/components/ui/checkbox"
import { Label } from "@/components/ui/label"

type Props = {
	checked: boolean
	onCheckedChange: (checked: boolean) => void
	error?: string
	id?: string
	/** The words before the links, e.g. an age confirmation on sign-up. */
	prefix?: string
}

/**
 * The required "I agree" checkbox on the sign-up and order forms. The links
 * open in a new tab so reading the terms doesn't throw away what was typed.
 */
export default function TermsConsent({
	checked,
	onCheckedChange,
	error,
	id = "terms",
	prefix = "I agree to the",
}: Props) {
	return (
		<div className="grid gap-2">
			<div className="flex items-start gap-3">
				<Checkbox
					id={id}
					checked={checked}
					onCheckedChange={(value) => onCheckedChange(value === true)}
					aria-invalid={Boolean(error)}
					className="mt-0.5"
				/>
				<Label
					htmlFor={id}
					className="text-sm leading-snug font-normal text-muted-foreground">
					<span>
						{prefix}{" "}
						<a
							href="/terms"
							target="_blank"
							rel="noreferrer"
							className="text-foreground underline underline-offset-4">
							Terms of Service
						</a>{" "}
						and{" "}
						<a
							href="/privacy"
							target="_blank"
							rel="noreferrer"
							className="text-foreground underline underline-offset-4">
							Privacy Policy
						</a>
						.
					</span>
				</Label>
			</div>
			<InputError message={error} />
		</div>
	)
}
