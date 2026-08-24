import { driver } from 'driver.js'
import 'driver.js/dist/driver.css'

const ensureSidebarIsVisible = () => {
    const sidebar = document.querySelector('.fi-sidebar')

    if (!sidebar || sidebar.classList.contains('fi-sidebar-open')) {
        return false
    }

    document
        .querySelector('.ssb-page-toolbar__toggle, .fi-sidebar-open-collapse-sidebar-btn')
        ?.click()

    return true
}

const normalizeNotificationBellBadge = () => {
    document
        .querySelectorAll('#ssb-tour-notifications .fi-icon-btn-badge-ctn .fi-badge')
        .forEach((badge) => {
            const rawCount = badge.textContent?.trim() ?? ''

            if (rawCount.endsWith('+')) {
                return
            }

            const count = Number.parseInt(rawCount, 10)

            if (Number.isNaN(count)) {
                return
            }

            const displayCount = count > 99 ? '99+' : String(count)

            if (badge.textContent?.trim() !== displayCount) {
                badge.textContent = displayCount
            }
        })
}

const startSsbTour = () => {
    const shouldWaitForSidebar = ensureSidebarIsVisible()

    const driverObj = driver({
        animate: true,
        allowClose: true,
        allowScroll: true,
        overlayColor: '#0f172a',
        overlayOpacity: 0.58,
        stagePadding: 8,
        stageRadius: 14,
        smoothScroll: true,
        popoverClass: 'ssb-driver-popover',
        showProgress: true,
        progressText: '{{current}} dari {{total}}',
        nextBtnText: 'Lanjut',
        prevBtnText: 'Sebelumnya',
        doneBtnText: 'Selesai',
        steps: [
            {
                element: '#ssb-tour-help',
                popover: {
                    title: 'Panduan singkat',
                    description:
                        'Ikuti tour langkah demi langkah lewat ikon ?. Klik Lanjut untuk melihat menu penting, atau Lewati jika ingin menjelajah sendiri.',
                    side: 'bottom',
                    align: 'end',
                    onCloseClick: () => driverObj.destroy(),
                    onPopoverRender: (popover) => {
                        popover.closeButton.textContent = 'Lewati'
                        popover.closeButton.setAttribute('aria-label', 'Lewati panduan')
                        popover.closeButton.style.position = 'static'
                        popover.closeButton.style.margin = '0'
                        popover.closeButton.style.justifySelf = 'start'
                        popover.footer.style.display = 'grid'
                        popover.footer.classList.add('ssb-driver-popover__footer')
                        popover.closeButton.addEventListener('click', () => driverObj.destroy(), { once: true })
                        popover.footer.insertBefore(popover.closeButton, popover.footer.firstChild)
                    },
                },
            },
            {
                element: '#ssb-tour-data-master',
                popover: {
                    title: '1. Data master',
                    description:
                        'Isi menu Siswa dan Kelompok usia terlebih dahulu. Data ini menjadi dasar jadwal, absensi, penilaian, dan turnamen.',
                    side: 'right',
                    align: 'start',
                },
            },
            {
                element: '#ssb-tour-kegiatan-ssb',
                popover: {
                    title: '2. Kegiatan SSB',
                    description:
                        'Kelola alur operasional harian: Jadwal latihan -> Absensi siswa -> Perkembangan skill. Disiplin dan turnamen dicatat setelah aktivitasnya berjalan.',
                    side: 'right',
                    align: 'start',
                },
            },
            {
                element: '#ssb-tour-notifications',
                popover: {
                    title: '3. Notifikasi',
                    description:
                        'Periksa lonceng secara berkala untuk informasi pelanggaran, hasil turnamen, dan pemberitahuan penting lainnya.',
                    side: 'bottom',
                    align: 'end',
                },
            },
            {
                element: '#ssb-tour-akun-akses',
                popover: {
                    title: '4. Akun & akses',
                    description:
                        'Kelola akun admin, pelatih, orang tua, dan siswa dari menu Akun pengguna. Pastikan akses mengikuti peran masing-masing.',
                    side: 'right',
                    align: 'start',
                },
            },
        ],
    })

    if (shouldWaitForSidebar) {
        window.setTimeout(() => driverObj.drive(), 120)
    } else {
        driverObj.drive()
    }
}

window.startSsbTour = startSsbTour

normalizeNotificationBellBadge()

new MutationObserver(normalizeNotificationBellBadge).observe(document.body, {
    childList: true,
    characterData: true,
    subtree: true,
})
