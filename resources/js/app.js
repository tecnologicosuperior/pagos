import 'bootstrap';
import 'iconify-icon';
import Swal from 'sweetalert2';

// SweetAlert2 from npm: the sweetalert2/laravel package uses window.Swal when present instead of loading it from its CDN
window.Swal = Swal;

// Dark mode (initial theme is applied before first paint by <x-theme-script/>)

const THEME_KEY = 'PagosTheme' // Change based on your app name to avoid conflicts with other apps on the same domain
const prefersDark = window.matchMedia('(prefers-color-scheme: dark)')

const getStoredTheme = () => {
	try {
		const stored = localStorage.getItem(THEME_KEY)
		if (stored === 'enabled') return 'dark' // Legacy value
		return stored === 'dark' || stored === 'light' ? stored : null
	} catch {
		return null
	}
}

const applyTheme = (theme) => {
	document.documentElement.setAttribute('data-bs-theme', theme)
	document.querySelectorAll('[data-theme-toggle]').forEach((toggle) => {
		toggle.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false')
	})
}

const setTheme = (theme) => {
	applyTheme(theme)
	try {
		localStorage.setItem(THEME_KEY, theme)
	} catch {}
}

applyTheme(document.documentElement.getAttribute('data-bs-theme') ?? (getStoredTheme() ?? (prefersDark.matches ? 'dark' : 'light')))

document.addEventListener('click', (event) => {
	if (!event.target.closest('[data-theme-toggle]')) return
	const current = document.documentElement.getAttribute('data-bs-theme')
	setTheme(current === 'dark' ? 'light' : 'dark')
})

// Follow OS changes only while the user has not picked a theme
prefersDark.addEventListener('change', (event) => {
	if (!getStoredTheme()) applyTheme(event.matches ? 'dark' : 'light')
})

// Keep other open tabs in sync
window.addEventListener('storage', (event) => {
	if (event.key === THEME_KEY) applyTheme(getStoredTheme() ?? (prefersDark.matches ? 'dark' : 'light'))
})

// Restore aria state after wire:navigate swaps the page
document.addEventListener('livewire:navigated', () => {
	applyTheme(document.documentElement.getAttribute('data-bs-theme') ?? 'light')
})