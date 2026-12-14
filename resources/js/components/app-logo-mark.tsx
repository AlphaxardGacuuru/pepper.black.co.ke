import { cn } from "@/lib/utils"
import type { SVGAttributes } from "react"

/** A pepper mill: Black Pepper's mark. Solid currentColor, with the seam
 *  cut out of the body (evenodd) so it shows whatever is behind it. */
export default function AppLogoMark({
	className,
	...props
}: SVGAttributes<SVGElement>) {
	return (
		<svg
			xmlns="http://www.w3.org/2000/svg"
			viewBox="0 0 64 64"
			className={cn("size-8", className)}
			{...props}>
			<g fill="currentColor">
				<circle
					cx="32"
					cy="6"
					r="4"
				/>
				<rect
					x="23"
					y="11"
					width="18"
					height="8"
					rx="2.5"
				/>
				<path
					fillRule="evenodd"
					d="M25 21h14c0 7 5 12 5 21 0 7-2 11-3 13H23c-1-2-3-6-3-13 0-9 5-14 5-21zM24.5 33h15a1.5 1.5 0 0 1 0 3h-15a1.5 1.5 0 0 1 0-3z"
				/>
				<rect
					x="20"
					y="57"
					width="24"
					height="5"
					rx="2"
				/>
			</g>
		</svg>
	)
}
