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

if (enableButton) {
    const firebaseConfig = {
        apiKey: import.meta.env.VITE_FIREBASE_API_KEY,
        authDomain: import.meta.env.VITE_FIREBASE_AUTH_DOMAIN,
        projectId: import.meta.env.VITE_FIREBASE_PROJECT_ID,
        storageBucket: import.meta.env.VITE_FIREBASE_STORAGE_BUCKET,
        messagingSenderId: import.meta.env.VITE_FIREBASE_MESSAGING_SENDER_ID,
        appId: import.meta.env.VITE_FIREBASE_APP_ID,
    }

    const isConfigured = import.meta.env.VITE_FIREBASE_ENABLED === 'true'
        && Object.values(firebaseConfig).every(Boolean)
        && Boolean(import.meta.env.VITE_FIREBASE_VAPID_KEY)

    const fidStorageKey = 'ssb-filament-firebase-installation-id'
    let messaging = null
    let initialized = false
    let pendingUnregister = null

    const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content

    const removeStoredFid = () => {
        window.localStorage.removeItem(fidStorageKey)
    }

    const removeFid = async (fid) => {
        if (!fid) {
            return
        }

        try {
            await fetch(enableButton.dataset.removeUrl + '/' + encodeURIComponent(fid), {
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

        const response = await fetch(enableButton.dataset.registerUrl, {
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
        enableButton.hidden = false
        enableButton.dataset.enabled = 'true'
        enableButton.title = 'Notifikasi browser aktif'
        enableButton.setAttribute('aria-label', 'Notifikasi browser aktif')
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
            enableButton.hidden = true
            return
        }

        if (Notification.permission === 'denied') {
            enableButton.hidden = true
            return
        }

        if (requestPermission && Notification.permission === 'default') {
            await Notification.requestPermission()
        }

        if (Notification.permission !== 'granted' || !(await isSupported())) {
            enableButton.hidden = false
            return
        }

        const serviceWorkerRegistration = await initializeMessaging()

        await register(messaging, {
            vapidKey: import.meta.env.VITE_FIREBASE_VAPID_KEY,
            serviceWorkerRegistration,
        })
    }

    const initialize = async () => {
        try {
            if (!isConfigured || !('Notification' in window) || !('serviceWorker' in navigator)) {
                enableButton.hidden = true
                return
            }

            if (Notification.permission === 'granted') {
                await registerFid()
            } else {
                enableButton.hidden = false
            }
        } catch (error) {
            console.error('Firebase Messaging initialization failed.', error)
            enableButton.hidden = false
        }
    }

    enableButton.addEventListener('click', async () => {
        enableButton.disabled = true

        try {
            await registerFid(true)
        } catch (error) {
            console.error('Firebase Messaging registration failed.', error)
        } finally {
            enableButton.disabled = false
        }
    })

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

    initialize()
}

if (logoutForm) {
    logoutForm.addEventListener('submit', async (event) => {
        if (logoutForm.dataset.pushLogoutSubmitting === 'true') {
            return
        }

        event.preventDefault()
        logoutForm.dataset.pushLogoutSubmitting = 'true'

        await Promise.race([
            window.ssbUnregisterFilamentPush?.(),
            new Promise((resolve) => window.setTimeout(resolve, 800)),
        ])

        HTMLFormElement.prototype.submit.call(logoutForm)
    })
}
