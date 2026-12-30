/** The screen width from which a list shows its table; below it, the phone cards. */
export type CardsBelow = 'sm' | 'md' | 'lg' | 'xl';

// Whole class names, so Tailwind finds them.
const classes = {
    sm: {
        table: 'hidden sm:table',
        cards: 'sm:hidden',
        block: 'hidden sm:block',
        inline: 'hidden sm:inline-flex',
    },
    md: {
        table: 'hidden md:table',
        cards: 'md:hidden',
        block: 'hidden md:block',
        inline: 'hidden md:inline-flex',
    },
    lg: {
        table: 'hidden lg:table',
        cards: 'lg:hidden',
        block: 'hidden lg:block',
        inline: 'hidden lg:inline-flex',
    },
    xl: {
        table: 'hidden xl:table',
        cards: 'xl:hidden',
        block: 'hidden xl:block',
        inline: 'hidden xl:inline-flex',
    },
} as const;

export function cardsBelowClasses(below: CardsBelow) {
    return classes[below];
}
