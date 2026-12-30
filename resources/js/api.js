export async function api(path, payload, signal) {
    const response = await fetch('/api/v1/' + path, {
        method: payload ? 'POST' : 'GET',
        headers: { Accept: 'application/json', ...(payload && { 'Content-Type': 'application/json' }) },
        body: payload ? JSON.stringify(payload) : undefined,
        signal,
    });
    const result = await response.json();
    if (!response.ok) {
        throw new Error(Object.values(result.errors ?? {}).flat()[0] ?? result.message ?? 'Please try again.');
    }
    return result;
}

export function listingImage(image) {
    if (image.startsWith('listing-photos/')) return '/api/v1/' + image;
    return image.startsWith('https://') ? image : '/images/' + image + '.jpg';
}
