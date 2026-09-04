import { cn } from "@/lib/utils";

/** Small eight-point zellij star used as an ornamental mark. */
export function ZellijStar({ className }: { className?: string | undefined }) {
  return (
    <svg
      viewBox="0 0 24 24"
      aria-hidden="true"
      className={cn("h-4 w-4 text-brass", className)}
      fill="currentColor"
    >
      <path d="M12 0l2.6 6.3L21 3l-3.3 6.4L24 12l-6.3 2.6L21 21l-6.4-3.3L12 24l-2.6-6.3L3 21l3.3-6.4L0 12l6.3-2.6L3 3l6.4 3.3z" />
    </svg>
  );
}

/** Ornamental divider: hairline rule with a centred star. */
export function ZellijDivider({ className }: { className?: string | undefined }) {
  return (
    <div className={cn("flex items-center gap-4", className)} aria-hidden="true">
      <span className="hairline-rule flex-1" />
      <ZellijStar className="h-3.5 w-3.5 shrink-0" />
      <span className="hairline-rule flex-1" />
    </div>
  );
}

export function SectionHeading({
  eyebrow,
  title,
  description,
  align = "center",
  className,
}: {
  eyebrow?: string | undefined;
  title: string;
  description?: string | undefined;
  align?: "center" | "left" | undefined;
  className?: string | undefined;
}) {
  return (
    <div
      className={cn(
        "max-w-2xl",
        align === "center" ? "mx-auto text-center" : "text-left",
        className,
      )}
    >
      {eyebrow ? <p className="eyebrow">{eyebrow}</p> : null}
      <h2 className="mt-3 text-3xl leading-tight text-balance sm:text-4xl lg:text-[2.75rem]">
        {title}
      </h2>
      {description ? (
        <p className="mt-4 text-[0.95rem] leading-relaxed text-muted-foreground">{description}</p>
      ) : null}
    </div>
  );
}
