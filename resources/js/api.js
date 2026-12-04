async function request(path, options = {}) {
    const response = await fetch(`/api${path}`, {
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...(options.headers ?? {}),
        },
        ...options,
        body: options.body ? JSON.stringify(options.body) : undefined,
    });

    const data = response.status === 204 ? null : await response.json().catch(() => ({}));

    if (!response.ok) {
        const validationError = Object.values(data?.errors ?? {})?.[0]?.[0];
        throw new Error(validationError || data?.message || 'No se pudo completar la operación.');
    }

    return data;
}

export const api = {
    overview: () => request('/overview'),
    friends: () => request('/friends'),
    createFriend: (friend) => request('/friends', { method: 'POST', body: friend }),
    updateFriend: (id, friend) => request(`/friends/${id}`, { method: 'PUT', body: friend }),
    deleteFriend: (id) => request(`/friends/${id}`, { method: 'DELETE' }),
    refreshGospel: (date) => request('/gospel/refresh', { method: 'POST', body: { date } }),
    send: (payload) => request('/messages/send', { method: 'POST', body: payload }),
    messages: () => request('/messages'),
    replies: () => request('/replies'),
    deleteReply: (id) => request(`/replies/${id}`, { method: 'DELETE' }),
    whatsappStatus: () => request('/whatsapp/status'),
    whatsappQr: () => request('/whatsapp/qr'),
};
