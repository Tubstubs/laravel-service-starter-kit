// Random password for an admin reset. Long enough for the production rules (12+, upper,
// lower, number, symbol) and without look-alike characters (0/O, 1/l/I), since the admin
// reads it out or writes it down for the user.
const groups = [
    'ABCDEFGHJKLMNPQRSTUVWXYZ',
    'abcdefghijkmnopqrstuvwxyz',
    '23456789',
    '!@#$%&*?-+=',
];

function randomIndex(max: number): number {
    const values = new Uint32Array(1);
    crypto.getRandomValues(values);

    return values[0] % max;
}

export function generatePassword(length = 16): string {
    const all = groups.join('');
    // One from each group first, so every rule is always met.
    const chars = groups.map((group) => group[randomIndex(group.length)]);

    while (chars.length < length) {
        chars.push(all[randomIndex(all.length)]);
    }

    // Shuffle so the first four are not always upper, lower, number, symbol.
    for (let i = chars.length - 1; i > 0; i--) {
        const j = randomIndex(i + 1);
        [chars[i], chars[j]] = [chars[j], chars[i]];
    }

    return chars.join('');
}
