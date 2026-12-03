<script setup lang="ts">
import TreeViewItem from '@/components/TreeViewItem.vue';
import type { TreeViewNode } from '@/types';

type Props = {
    nodes: TreeViewNode[];
    /**
     * When given, the selected id is submitted under this name with the
     * surrounding form; an empty value means nothing is selected.
     */
    name?: string;
    emptyMessage?: string;
};

const props = withDefaults(defineProps<Props>(), {
    name: undefined,
    emptyMessage: 'Nothing to choose from.',
});

const selected = defineModel<number | null>({ default: null });

const select = (node: TreeViewNode) => {
    selected.value = selected.value === node.id ? null : node.id;
};
</script>

<template>
    <div>
        <input
            v-if="props.name"
            type="hidden"
            :name="props.name"
            :value="selected ?? ''"
        />

        <ul v-if="props.nodes.length" role="tree" class="space-y-0.5">
            <TreeViewItem
                v-for="node in props.nodes"
                :key="node.id"
                :node="node"
                :selected="selected"
                :level="0"
                @select="select"
            />
        </ul>

        <p v-else class="px-2 py-1.5 text-sm text-muted-foreground">
            {{ props.emptyMessage }}
        </p>
    </div>
</template>
