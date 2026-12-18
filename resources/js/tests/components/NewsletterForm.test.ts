import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import NewsletterForm from '@/Components/NewsletterForm.vue'

describe('NewsletterForm', () => {
    it('mounts without a ReferenceError and renders the shared success flash', () => {
        const wrapper = mount(NewsletterForm)

        // `computed` must be imported in the SFC; otherwise setup throws and the
        // subscription block disappears from /blog.
        expect(wrapper.text()).toContain('ok-flash')
        expect(wrapper.find('input[type="email"]').exists()).toBe(true)
    })
})
