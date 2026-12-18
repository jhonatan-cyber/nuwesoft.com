import { afterEach, describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'

vi.mock('@/composables/usePostHog', () => ({
    usePostHog: () => ({
        allFlags: () => ({ beta_banner: true, old_flow: false }),
        capture: vi.fn(),
    }),
}))

import DashboardPostHogPanel from '@/Components/DashboardPostHogPanel.vue'

describe('DashboardPostHogPanel', () => {
    afterEach(() => {
        vi.unstubAllEnvs()
    })

    it('reports the real active flag count and lists the flags', () => {
        vi.stubEnv('VITE_POSTHOG_KEY', 'phc_test')
        const wrapper = mount(DashboardPostHogPanel)

        expect(wrapper.text()).toContain('1')
        expect(wrapper.text()).toContain('beta_banner')
        expect(wrapper.text()).not.toContain('old_flow')
        expect(wrapper.text()).toContain('PostHog')
    })

    it('does not display hardcoded analytics values', () => {
        vi.stubEnv('VITE_POSTHOG_KEY', 'phc_test')
        const text = mount(DashboardPostHogPanel).text()

        // These were fixed labels pretending to be metrics.
        expect(text).not.toContain('AUTOCAPTURE')
        expect(text).not.toContain('ACTIVE')
        expect(text).not.toContain('AUTO')
        expect(text).not.toContain('5')
    })

    it('shows the configuration notice when PostHog is not set up', () => {
        vi.stubEnv('VITE_POSTHOG_KEY', '')
        const wrapper = mount(DashboardPostHogPanel)

        expect(wrapper.text()).toContain('POSTHOG_KEY')
    })
})
