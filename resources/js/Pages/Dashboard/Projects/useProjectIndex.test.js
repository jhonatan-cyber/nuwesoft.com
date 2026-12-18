import { beforeEach, describe, expect, it } from 'vitest'
import { defineComponent, nextTick } from 'vue'
import { mount } from '@vue/test-utils'
import { router } from '@inertiajs/vue3'
import { useProjectIndex } from './useProjectIndex'

const createProps = (overrides = {}) => ({
    projects: {
        data: [],
        total: 0,
        per_page: 10,
        current_page: 1,
        last_page: 1,
        from: 0,
        to: 0,
    },
    technologies: [],
    filters: { search: 'laravel' },
    ...overrides,
})

function mountComposable(props) {
    let state
    const Harness = defineComponent({
        setup() {
            state = useProjectIndex(props)
            return () => null
        },
    })
    mount(Harness)
    return () => state
}

describe('useProjectIndex', () => {
    beforeEach(() => {
        router.get.mockClear()
    })

    it('keeps the active search when the page size changes', async () => {
        const state = mountComposable(createProps())

        state().perPage.value = '50'
        await nextTick()

        expect(router.get).toHaveBeenCalledWith(
            '/mock/projects.index',
            { per_page: '50', search: 'laravel' },
            expect.objectContaining({ preserveState: true, preserveScroll: true }),
        )
    })

    it('sends an empty search when there is no filter', async () => {
        const state = mountComposable(createProps({ filters: { search: '' } }))

        state().perPage.value = '20'
        await nextTick()

        expect(router.get).toHaveBeenCalledWith(
            '/mock/projects.index',
            { per_page: '20', search: '' },
            expect.objectContaining({ preserveState: true }),
        )
    })
})
