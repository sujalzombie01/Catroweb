import assert from 'node:assert/strict'
import { registerHooks } from 'node:module'
import test from 'node:test'

const snackbars = []

const modules = new Map([
  ['@hotwired/stimulus', 'export class Controller {}'],
  ['../../Api/AcceptLanguage', 'export default class { get() { return "en" } }'],
  ['../../Components/ClipboardHelper', 'export function shareOrCopy() {}'],
  [
    '../../Components/HtmlEscape',
    'export const escapeHtml = (s) => String(s); export const escapeAttr = (s) => String(s);',
  ],
  ['../../Layout/ImageVariants', 'export function buildPictureHTML() { return "" }'],
  [
    '../../Layout/Snackbar',
    'export const SnackbarDuration = { error: 5000 }; export function showSnackbar(...args) { globalThis.__snackbars.push(args); }',
  ],
  ['../../Security/AccountStateErrorHandler', 'export async function handleAccountState403() {}'],
])

globalThis.__snackbars = snackbars

registerHooks({
  resolve(specifier, context, next) {
    if (modules.has(specifier)) {
      return {
        url: `data:text/javascript,${encodeURIComponent(modules.get(specifier))}`,
        format: 'module',
        shortCircuit: true,
      }
    }
    return next(specifier, context)
  },
})

const { default: OverviewController } = await import(
  '../../assets/controllers/studio/overview_controller.js'
)

function createController() {
  const controller = new OverviewController()
  controller.isLoggedInValue = true
  controller.apiBaseUrlValue = '/api'
  controller.translations = {
    error: 'Something went wrong',
    adminsCannotLeave: 'Admins cannot leave',
  }
  controller._buildHeaders = () => ({})
  return controller
}

test('_removeMembership shows error snackbar on 500 response', async () => {
  snackbars.length = 0
  globalThis.fetch = async () => ({ ok: false, status: 500 })

  const controller = createController()
  await controller._removeMembership('studio-1', true)

  assert.deepEqual(snackbars, [['#share-snackbar', 'Something went wrong', 5000]])
})

test('_removeMembership shows error snackbar on network error', async () => {
  snackbars.length = 0
  globalThis.fetch = async () => {
    throw new Error('Network failure')
  }

  const controller = createController()
  await controller._removeMembership('studio-1', false)

  assert.deepEqual(snackbars, [['#share-snackbar', 'Something went wrong', 5000]])
})
