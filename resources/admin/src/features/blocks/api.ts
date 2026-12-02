import { queryOptions } from '@tanstack/react-query';
import { API_BASE, http } from '../../lib/http';
import type { BlockTypeData } from '../../types/generated';

/**
 * The block types the server knows (core and enabled modules), by name. They change only when
 * the site is updated or a module is switched, so they are loaded once per session.
 */
export const blockTypesQuery = queryOptions({
    queryKey: ['block-types'],
    queryFn: async (): Promise<ReadonlyMap<string, BlockTypeData>> =>
        definitionsByName(
            (await http.get<{ data: BlockTypeData[] }>(`${API_BASE}/blocks`)).data.data,
        ),
    staleTime: Infinity,
});

export function definitionsByName(
    types: readonly BlockTypeData[],
): ReadonlyMap<string, BlockTypeData> {
    return new Map(types.map((type) => [type.name, type]));
}
