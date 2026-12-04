/** @type {import('next').NextConfig} */
const nextConfig = {
  images: { unoptimized: true },
  // Tests sur téléphone en développement (http://192.168.x.x:3000) : sans cette liste,
  // Next.js bloque ses scripts pour une autre adresse que localhost et la page reste figée.
  allowedDevOrigins: ['192.168.*.*', '10.*.*.*', '172.*.*.*'],
  async headers() { return [{ source: '/:path*', headers: [
    { key: 'X-Content-Type-Options', value: 'nosniff' },
    { key: 'Referrer-Policy', value: 'strict-origin-when-cross-origin' },
    { key: 'Strict-Transport-Security', value: 'max-age=63072000' },
    { key: 'Permissions-Policy', value: 'camera=(self), microphone=(), geolocation=(self)' },
  ] }] },
}
export default nextConfig
