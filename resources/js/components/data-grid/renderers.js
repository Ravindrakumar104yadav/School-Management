export const dataGridRenderers = {
    status(value, type) {
        if (type !== 'display') return value;

        const badge = document.createElement('span');
        badge.className = value === 'Active'
            ? 'rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-800'
            : 'rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600';
        badge.textContent = value;

        return badge;
    },
};
