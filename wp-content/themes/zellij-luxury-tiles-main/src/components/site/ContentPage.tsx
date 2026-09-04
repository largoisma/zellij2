import { useQuery } from "@tanstack/react-query";

import { CatalogHero } from "@/components/site/Catalog";
import { settingsQuery, str, list } from "@/lib/store";

type Block = { heading?: string; body?: string };

/**
 * Renders an editable informational page. All copy comes from the
 * `site_settings` row with the given key, so it is editable in /admin.
 */
export function ContentPage({
  settingsKey,
  eyebrow,
  fallbackTitle,
}: {
  settingsKey: string;
  eyebrow: string;
  fallbackTitle: string;
}) {
  const { data: settings } = useQuery(settingsQuery);
  const bag = settings?.[settingsKey];
  const blocks = list<Block>(bag, "blocks");

  return (
    <div>
      <CatalogHero
        eyebrow={eyebrow}
        title={str(bag, "title", fallbackTitle)}
        description={str(bag, "intro") || undefined}
      />
      <div className="container-wide max-w-3xl py-14 lg:py-20">
        {blocks.length === 0 ? (
          <p className="text-muted-foreground">
            This page has no content yet. Add it from the admin dashboard.
          </p>
        ) : (
          <div className="space-y-10">
            {blocks.map((block, i) => (
              <section key={i}>
                {block.heading ? (
                  <h2 className="font-display text-2xl">{block.heading}</h2>
                ) : null}
                {block.body ? (
                  <div className="mt-3 space-y-4 leading-relaxed text-muted-foreground">
                    {block.body.split("\n\n").map((para, j) => (
                      <p key={j}>{para}</p>
                    ))}
                  </div>
                ) : null}
              </section>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
