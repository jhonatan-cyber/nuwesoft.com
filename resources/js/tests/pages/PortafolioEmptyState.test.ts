import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import Portafolio from '@/Pages/Portafolio.vue'
import PortfolioProjectCard from '@/Components/PortfolioProjectCard.vue'

vi.stubGlobal('route', (name: string, _params?: any) => `/mock/${name}`)

describe('Portafolio without projects', () => {
    it('renders the empty state instead of placeholder projects', () => {
        const wrapper = mount(Portafolio, {
            props: { projects: [], technologies: [] },
            global: {
                mocks: { route: (name?: string) => (name ? `/mock/${name}` : { current: () => false }) },
                stubs: { LazyLoad: { template: '<div><slot /></div>' } },
            },
        })

        expect(wrapper.text()).toContain('portafolio.empty_title')
        expect(wrapper.findComponent(PortfolioProjectCard).exists()).toBe(false)

        for (const invented of ['GESTION INTELIGENTE', 'INTELLIGENT MANAGEMENT', 'E-COMMERCE PRO', 'AUTOMATIZACION IOT', 'IOT AUTOMATION']) {
            expect(wrapper.text()).not.toContain(invented)
        }
    })

    it('does not claim uptime or commit metrics', () => {
        const wrapper = mount(Portafolio, {
            props: { projects: [], technologies: [] },
            global: {
                mocks: { route: (name?: string) => (name ? `/mock/${name}` : { current: () => false }) },
                stubs: { LazyLoad: { template: '<div><slot /></div>' } },
            },
        })

        expect(wrapper.text()).not.toContain('99.9%')
        expect(wrapper.text()).not.toContain('15K+')
        expect(wrapper.text()).not.toContain('NONSTOP')
    })

    it('derives the stats from the projects it receives', () => {
        const wrapper = mount(Portafolio, {
            props: {
                projects: [
                    { id: 1, name: 'Real One', slug: 'real-one', category: 'web', desc: '', images: [{ id: 1 }, { id: 2 }] },
                    { id: 2, name: 'Real Two', slug: 'real-two', category: 'web', desc: '', images: [] },
                ],
                technologies: [{ id: 1, name: 'Laravel', logo_url: null }],
            },
            global: {
                mocks: { route: (name?: string) => (name ? `/mock/${name}` : { current: () => false }) },
                stubs: { LazyLoad: { template: '<div><slot /></div>' } },
            },
        })

        expect(wrapper.findComponent(PortfolioProjectCard).exists()).toBe(true)
        expect(wrapper.text()).toContain('portafolio.stats.projects.label')
        expect(wrapper.text()).toContain('portafolio.stats.images.label')
    })
})
