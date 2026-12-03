<script setup lang="ts">
import { Check, ChevronRight } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { TreeViewNode } from '@/types';

type Props = {
    node: TreeViewNode;
    selected: number | null;
    level: number;
};

const props = defineProps<Props>();
const emit = defineEmits<{
    select: [node: TreeViewNode];
}>();

const hasChildren = computed(() => (props.node.children?.length ?? 0) > 0);

/**
 * Whether the selected node is somewhere below this one, so the branch
 * starts expanded and the selection stays visible.
 */
const containsSelected = (node: TreeViewNode): boolean =>
    (node.children ?? []).some(
        (child) => child.id === props.selected || containsSelected(child),
    );

const expanded = ref(containsSelected(props.node));

const isSelected = computed(() => props.selected === props.node.id);
</script>

<template>
    <li
        role="treeitem"
        :aria-selected="isSelected"
        :aria-expanded="hasChildren ? expanded : undefined"
    >
        <div
            :class="
                cn(
                    'flex items-center gap-1 rounded-md pr-2 text-sm transition-colors hover:bg-accent',
                    isSelected && 'bg-accent font-medium',
                )
            "
            :style="{ paddingLeft: `${props.level * 1.25}rem` }"
        >
            <button
                v-if="hasChildren"
                type="button"
                class="flex size-7 shrink-0 items-center justify-center rounded-sm text-muted-foreground hover:text-foreground"
                :aria-label="expanded ? 'Collapse' : 'Expand'"
                @click="expanded = !expanded"
            >
                <ChevronRight
                    :class="
                        cn(
                            'size-4 transition-transform',
                            expanded && 'rotate-90',
                        )
                    "
                />
            </button>
            <span v-else class="size-7 shrink-0" />

            <button
                type="button"
                class="flex min-w-0 flex-1 items-center gap-2 py-1.5 text-left"
                :data-test="`tree-node-${props.node.id}`"
                @click="emit('select', props.node)"
            >
                <span
                    :class="
                        cn(
                            'truncate',
                            props.node.muted && 'text-muted-foreground',
                        )
                    "
                >
                    {{ props.node.label }}
                </span>
                <span
                    v-if="props.node.description"
                    class="truncate font-mono text-xs text-muted-foreground"
                >
                    {{ props.node.description }}
                </span>
                <Badge v-if="props.node.badge" variant="outline">
                    {{ props.node.badge }}
                </Badge>
                <Check
                    v-if="isSelected"
                    class="ml-auto size-4 shrink-0 text-primary"
                />
            </button>
        </div>

        <ul v-if="hasChildren && expanded" role="group" class="space-y-0.5">
            <TreeViewItem
                v-for="child in props.node.children"
                :key="child.id"
                :node="child"
                :selected="props.selected"
                :level="props.level + 1"
                @select="emit('select', $event)"
            />
        </ul>
    </li>
</template>
