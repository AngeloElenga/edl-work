const test = require('node:test')
const assert = require('node:assert/strict')
const path = require('node:path')

process.env.NEXT_PUBLIC_API_URL = 'https://api.example.test/api/v1'
const compiled = process.env.EDL_API_TEST_DIR
if (!compiled) throw new Error('Set EDL_API_TEST_DIR to the compiled API module directory')
const { authApi } = require(path.join(compiled, 'auth.js'))
const { recruiterApi } = require(path.join(compiled, 'recruiter.js'))
const { ApiError } = require(path.join(compiled, 'client.js'))

test('proposed services build paths, credentials, CSRF headers and JSON bodies', async () => {
  const originalFetch = global.fetch
  const originalDocument = global.document
  const calls = []
  global.document = { cookie: 'other=value; XSRF-TOKEN=a%2Bb%3D' }
  global.fetch = async (url, options) => {
    calls.push({ url, options })
    if (url.endsWith('/sanctum/csrf-cookie') || url.endsWith('/auth/logout')) return new Response(null, { status: 204 })
    return Response.json({ data: {} })
  }
  try {
    await authApi.csrf()
    await authApi.login({ email: 'user@example.com', password: 'not-a-real-password' })
    await recruiterApi.applications.updateStatus('app/1', 'under_review', 'new')
    await recruiterApi.team.invitations({ page: 2 })
    await recruiterApi.account.get()
    await authApi.logout()
    assert.equal(calls[0].url, 'https://api.example.test/sanctum/csrf-cookie')
    assert.equal(calls[1].url, 'https://api.example.test/api/v1/auth/login')
    assert.equal(calls[1].options.credentials, 'include')
    assert.equal(calls[1].options.headers.get('X-XSRF-TOKEN'), 'a+b=')
    assert.equal(calls[2].url, 'https://api.example.test/api/v1/recruiter/applications/app%2F1/status')
    assert.deepEqual(JSON.parse(calls[2].options.body), { status: 'under_review', expected_status: 'new' })
    assert.equal(calls[3].url, 'https://api.example.test/api/v1/recruiter/team/invitations?page=2')
    assert.equal(calls[4].url, 'https://api.example.test/api/v1/auth/me')
    assert.equal(calls[5].options.headers.get('X-XSRF-TOKEN'), 'a+b=')
  } finally {
    global.fetch = originalFetch
    global.document = originalDocument
  }
})

test('validation errors preserve status, code and field messages', async () => {
  const originalFetch = global.fetch
  global.fetch = async () => Response.json({ message: 'Invalid', code: 'VALIDATION_ERROR', errors: { email: ['Invalid email'] } }, { status: 422 })
  try {
    await assert.rejects(authApi.login({ email: 'bad', password: 'x' }), error => {
      assert.ok(error instanceof ApiError)
      assert.equal(error.status, 422)
      assert.equal(error.code, 'VALIDATION_ERROR')
      assert.deepEqual(error.validationErrors, { email: ['Invalid email'] })
      return true
    })
  } finally { global.fetch = originalFetch }
})
