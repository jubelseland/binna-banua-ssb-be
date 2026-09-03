export function mountSectionReveal() {
    const sections = document.querySelectorAll('[data-landing-reveal]')

    if (sections.length === 0) {
        return () => {}
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        sections.forEach((section) => {
            section.classList.add('is-visible')
        })

        return () => {}
    }

    const observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                entry.target.classList.toggle('is-visible', entry.isIntersecting)
            }
        },
        {
            threshold: 0.1,
            rootMargin: '-6% 0px -10% 0px',
        },
    )

    sections.forEach((section) => {
        observer.observe(section)
    })

    return () => {
        observer.disconnect()
    }
}
