import { useQuery } from "@tanstack/react-query";

import { Catalog } from "@/components/site/Catalog";
import { taxonomyQuery } from "@/lib/store";

export function TaxonomyPage({
  type,
  slug,
  eyebrow,
}: {
  type: string;
  slug: string;
  eyebrow: string;
}) {
  const { data: term, isLoading } = useQuery(taxonomyQuery(type, slug));

  if (!term) {
    return (
      <Catalog
        title={isLoading ? "Loading…" : "Not found"}
        eyebrow={eyebrow}
        description={
          isLoading
            ? undefined
            : "This selection is no longer available. Browse all Zellij instead."
        }
      />
    );
  }

  return (
    <Catalog
      title={term.name}
      eyebrow={eyebrow}
      description={term.description ?? undefined}
      image={term.image_url}
      lockedTaxonomyId={term.id}
    />
  );
}
