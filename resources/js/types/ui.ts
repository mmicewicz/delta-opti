export type Appearance = 'light' | 'dark' | 'system';
export type ResolvedAppearance = 'light' | 'dark';

export type AppVariant = 'header' | 'sidebar';

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};

/**
 * A node of a TreeView. Nodes with children can be expanded.
 */
export type TreeViewNode = {
    id: number;
    label: string;
    description?: string;
    badge?: string;
    muted?: boolean;
    children?: TreeViewNode[];
};
