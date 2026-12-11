/** Origine de l'API Laravel (sans /api/v1), pour relayer ses fichiers publics. */
const apiOrigin = new URL(process.env.EDL_API_URL ?? 'http://127.0.0.1:8000/api/v1').origin

/** @type {import('next').NextConfig} */
const nextConfig = {
  images: { unoptimized: true },
  async rewrites() {
    return [{ source: '/storage/:path*', destination: `${apiOrigin}/storage/:path*` }]
  },
  // Tests sur téléphone en développement (http://192.168.x.x:3000) : sans cette liste,
  // Next.js bloque ses scripts pour une autre adresse que localhost et la page reste figée.
  allowedDevOrigins: [
    '192.168.*.*',
    '10.*.*.*', 
    '172.*.*.*', 
    // Tunnels Cloudflare : l'adresse change à chaque lancement, on les autorise toutes
    "*.trycloudflare.com",
  ],

  async headers() { return [{ source: '/:path*', headers: [
    { key: 'X-Content-Type-Options', value: 'nosniff' },
    { key: 'Referrer-Policy', value: 'strict-origin-when-cross-origin' },
    { key: 'Strict-Transport-Security', value: 'max-age=63072000' },
    { key: 'Permissions-Policy', value: 'camera=(self), microphone=(), geolocation=(self)' },
  ] }] },
}
export default nextConfig