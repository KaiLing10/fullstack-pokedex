import type { ButtonHTMLAttributes } from "react";

/** The mock's orange Search button; also used for "Try again" and "Clear search". */
export function ActionButton({
  type = "button",
  className = "",
  ...props
}: ButtonHTMLAttributes<HTMLButtonElement>) {
  return (
    <button
      type={type}
      className={`shrink-0 rounded bg-search px-3 py-1.5 text-sm font-bold text-ink disabled:cursor-not-allowed disabled:opacity-60 ${className}`}
      {...props}
    />
  );
}
