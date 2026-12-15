export type Appearance = 'light' | 'dark' | 'system';
export type TextSize = 'default' | 'large' | 'larger';
export type Contrast = 'system' | 'standard' | 'high';
export type Motion = 'system' | 'full' | 'reduced';
export type ThemeColor = 'blue' | 'teal' | 'plum' | 'graphite';

export type DisplaySettings = {
    appearance: Appearance;
    text_size: TextSize;
    contrast: Contrast;
    motion: Motion;
};

export type AppVariant = 'header' | 'sidebar';

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};
