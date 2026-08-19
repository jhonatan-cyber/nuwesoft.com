import { ref, watch, onMounted, onUnmounted, nextTick } from 'vue';

/**
 * Composable that traps keyboard focus within a container element.
 * 
 * Usage:
 *   const containerRef = ref(null);
 *   const { activate, deactivate } = useFocusTrap(containerRef);
 * 
 * Then bind containerRef to a DOM element:
 *   <div ref="containerRef">...</div>
 */
export function useFocusTrap(containerRef, options = {}) {
    const isActive = ref(false);
    const previouslyFocusedElement = ref(null);

    const getFocusableElements = () => {
        if (!containerRef.value) return [];
        
        const focusableSelectors = [
            'a[href]',
            'area[href]',
            'input:not([disabled]):not([type="hidden"])',
            'select:not([disabled])',
            'textarea:not([disabled])',
            'button:not([disabled])',
            '[tabindex]:not([tabindex="-1"])',
            '[contenteditable]',
        ].join(', ');

        return Array.from(containerRef.value.querySelectorAll(focusableSelectors))
            .filter(el => el.offsetParent !== null); // visible only
    };

    const handleKeydown = (e) => {
        if (!isActive.value) return;

        if (e.key === 'Escape') {
            e.preventDefault();
            deactivate();
            return;
        }

        if (e.key !== 'Tab') return;

        const focusable = getFocusableElements();
        if (focusable.length === 0) return;

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (e.shiftKey) {
            // Shift+Tab: if on first element, wrap to last
            if (document.activeElement === first) {
                e.preventDefault();
                last.focus();
            }
        } else {
            // Tab: if on last element, wrap to first
            if (document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    };

    const activate = async () => {
        previouslyFocusedElement.value = document.activeElement;
        isActive.value = true;
        
        await nextTick();
        
        const focusable = getFocusableElements();
        if (focusable.length > 0) {
            // Focus the first focusable element, or the element with autofocus
            const autofocusEl = containerRef.value?.querySelector('[autofocus]');
            (autofocusEl || focusable[0]).focus();
        }
        
        document.addEventListener('keydown', handleKeydown);
    };

    const deactivate = () => {
        isActive.value = false;
        document.removeEventListener('keydown', handleKeydown);
        
        // Restore focus to the previously focused element
        if (previouslyFocusedElement.value && previouslyFocusedElement.value.focus) {
            previouslyFocusedElement.value.focus();
        }
    };

    onUnmounted(() => {
        document.removeEventListener('keydown', handleKeydown);
    });

    return { isActive, activate, deactivate };
}
