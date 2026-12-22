import { computed, ref, watch, type Ref } from 'vue';

export function usePagination<T>(items: Ref<T[]>, resetOn: Ref<unknown>[] = [], defaultPerPage = 10) {
    const currentPage = ref(1);
    const perPage = ref(defaultPerPage);

    watch([...resetOn, perPage], () => {
        currentPage.value = 1;
    });

    const totalPages = computed(() => Math.max(1, Math.ceil(items.value.length / perPage.value)));

    const paginated = computed(() => {
        const start = (currentPage.value - 1) * perPage.value;
        return items.value.slice(start, start + perPage.value);
    });

    const startItem = computed(() => (items.value.length ? (currentPage.value - 1) * perPage.value + 1 : 0));
    const endItem = computed(() => Math.min(currentPage.value * perPage.value, items.value.length));

    const visiblePages = computed<(number | '...')[]>(() => {
        const total = totalPages.value;
        const current = currentPage.value;
        if (total <= 7) {
            return Array.from({ length: total }, (_, i) => i + 1);
        }

        const pages: (number | '...')[] = [1];
        if (current > 3) pages.push('...');

        for (let i = Math.max(2, current - 1); i <= Math.min(total - 1, current + 1); i++) {
            pages.push(i);
        }

        if (current < total - 2) pages.push('...');
        pages.push(total);
        return pages;
    });

    return { currentPage, perPage, totalPages, paginated, startItem, endItem, visiblePages };
}
