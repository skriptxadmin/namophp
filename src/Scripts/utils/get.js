export function get(items, key, defaultValue = undefined) {
    const value = (Array.isArray(key) ? key : String(key).split('.'))
        .reduce((obj, prop) => obj?.[prop], items);

    return value ?? defaultValue;
}