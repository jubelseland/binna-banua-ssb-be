import { getApps, initializeApp } from 'firebase/app'
import {
    getMessaging,
    isSupported,
    onMessage,
    onRegistered,
    onUnregistered,
    register,
    unregister,
} from 'firebase/messaging'

const enableButton = document.querySelector('[data-ssb-push-enable]')
const logoutForm = document.querySelector('.ssb-sidebar-logout-form')
const runtimeConfigElement = document.getElementById('ssb-firebase-web-config')
let runtimeConfig = {}

try {
    runtimeConfig = JSON.parse(runtimeConfigElement?.textContent ?? '{}')
} catch (error) {
    console.error('Invalid Firebase web runtime configuration.', error)
}

const firebaseConfig = {
    apiKey: runtimeConfig.apiKey,
    authDomain: runtimeConfig.authDomain,
    projectId: runtimeConfig.projectId,
    storageBucket: runtimeConfig.storageBucket,
    messagingSenderId: runtimeConfig.messagingSenderId,
    appId: runtimeConfig.appId,
}

const isConfigured = runtimeConfig.enabled === true
    && Object.values(firebaseConfig).every(Boolean)
    && Boolean(runtimeConfig.vapidKey)
    && Boolean(runtimeConfig.registerUrl)
    && Boolean(runtimeConfig.removeUrl)

const fidStorageKey = 'ssb-filament-firebase-installation-id'
let messaging = null
let initialized = false
let pendingUnregister = null

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content

const setEnableButtonState = ({ visible, active = false, disabled = false }) => {
    if (!enableButton) {
        return
    }

    enableButton.hidden = !visible
    enableButton.disabled = disabled
    enableButton.dataset.enabled = active ? 'true' : 'false'

    const label = active ? 'Notifikasi browser aktif' : 'Aktifkan notifikasi browser'

    enableButton.title = label
    enableButton.setAttribute('aria-label', label)
}

const removeStoredFid = () => {
    window.localStorage.removeItem(fidStorageKey)
}

const removeFid = async (fid) => {
    if (!fid || !runtimeConfig.removeUrl) {
        return
    }

    try {
        await fetch(runtimeConfig.removeUrl + '/' + encodeURIComponent(fid), {
            method: 'DELETE',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken() ?? '',
            },
            keepalive: true,
        })
    } catch (error) {
        console.warn('Firebase Messaging FID removal failed.', error)
    }
}

const uploadFid = async (fid) => {
    const previousFid = window.localStorage.getItem(fidStorageKey)

    if (previousFid && previousFid !== fid) {
        await removeFid(previousFid)
    }

    const response = await fetch(runtimeConfig.registerUrl, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken() ?? '',
        },
        body: JSON.stringify({
            fid,
            platform: 'web',
        }),
    })

    if (!response.ok) {
        throw new Error('Firebase Installation ID registration failed with status ' + response.status + '.')
    }

    window.localStorage.setItem(fidStorageKey, fid)
    setEnableButtonState({ visible: true, active: true, disabled: true })
}

const initializeMessaging = async () => {
    const app = getApps().length > 0 ? getApps()[0] : initializeApp(firebaseConfig)
    messaging ??= getMessaging(app)

    if (!initialized) {
        onRegistered(messaging, (fid) => {
            uploadFid(fid).catch((error) => {
                console.error('Firebase Installation ID upload failed.', error)
            })
        })

        onUnregistered(messaging, (fid) => {
            removeFid(fid).finally(() => {
                if (window.localStorage.getItem(fidStorageKey) === fid) {
                    removeStoredFid()
                }

                pendingUnregister?.resolve()
                pendingUnregister = null
            })
        })

        onMessage(messaging, (message) => {
            const data = message.data ?? {}
            const notification = new window.FilamentNotification()

            notification
                .title(data.title ?? 'Notifikasi')
                .body(data.body ?? 'Anda memiliki notifikasi baru.')
                .info()

            if (data.destination) {
                const destination = new URL(data.destination, window.location.origin)

                if (destination.origin === window.location.origin) {
                    notification.url(destination.href)
                }
            }

            notification.send()
        })

        initialized = true
    }

    return navigator.serviceWorker.register('/firebase-messaging-sw.js')
}

const registerFid = async (requestPermission = false) => {
    if (!isConfigured || !('Notification' in window) || !('serviceWorker' in navigator)) {
        setEnableButtonState({ visible: false })
        return
    }

    if (Notification.permission === 'denied') {
        setEnableButtonState({ visible: false })
        return
    }

    if (requestPermission && Notification.permission === 'default') {
        const permission = await Notification.requestPermission()

        if (permission === 'denied') {
            setEnableButtonState({ visible: false })
            return
        }

        if (permission !== 'granted') {
            setEnableButtonState({ visible: true })
            return
        }
    }

    if (Notification.permission !== 'granted' || !(await isSupported())) {
        setEnableButtonState({ visible: true })
        return
    }

    const serviceWorkerRegistration = await initializeMessaging()

    await register(messaging, {
        vapidKey: runtimeConfig.vapidKey,
        serviceWorkerRegistration,
    })
}

const initialize = async () => {
    if (!isConfigured || !('Notification' in window) || !('serviceWorker' in navigator)) {
        setEnableButtonState({ visible: false })
        return
    }

    if (!(await isSupported())) {
        setEnableButtonState({ visible: false })
        return
    }

    if (Notification.permission === 'granted') {
        await registerFid()
        return
    }

    if (Notification.permission === 'default') {
        setEnableButtonState({ visible: true })
    }
}

window.ssbUnregisterFilamentPush = async () => {
    const storedFid = window.localStorage.getItem(fidStorageKey)

    if (messaging && initialized) {
        pendingUnregister = {}
        const unregistered = new Promise((resolve) => {
            pendingUnregister.resolve = resolve
        })

        try {
            await unregister(messaging)
            await Promise.race([
                unregistered,
                new Promise((resolve) => window.setTimeout(resolve, 800)),
            ])
        } catch (error) {
            console.warn('Firebase Messaging unregister failed.', error)
        }
    }

    if (storedFid) {
        await removeFid(storedFid)
    }

    removeStoredFid()
}

initialize().catch((error) => {
    console.error('Firebase Messaging initialization failed.', error)
})

if (enableButton) {
    enableButton.addEventListener('click', async () => {
        if (enableButton.dataset.enabled === 'true') {
            return
        }

        enableButton.disabled = true

        try {
            await registerFid(true)
        } catch (error) {
            console.error('Firebase Messaging registration failed.', error)
            setEnableButtonState({ visible: true })
        } finally {
            if (enableButton.dataset.enabled !== 'true' && !enableButton.hidden) {
                enableButton.disabled = false
            }
        }
    })
}

if (logoutForm) {
    logoutForm.addEventListener('submit', async (event) => {
        if (logoutForm.dataset.pushLogoutSubmitting === 'true') {
            return
        }

        event.preventDefault()
        logoutForm.dataset.pushLogoutSubmitting = 'true'

        await Promise.race([
            window.ssbUnregisterFilamentPush(),
            new Promise((resolve) => window.setTimeout(resolve, 800)),
        ])

        HTMLFormElement.prototype.submit.call(logoutForm)
    })
}
