import { Helmet } from 'react-helmet-async';
import { useStore } from '../../store/StoreContext';

export function SEO({
  title,
  description,
  keywords,
  image,
  url,
  type = 'website',
  noIndex = false,
  schema = null,
}) {
  const { storeName, storeSettings } = useStore();
  const siteName = storeName || 'Atta Chakki';
  const defaultDescription = `Fresh, hygienic, and authentic Chakki Atta, pure wheat grinding, and custom grain mixes from ${siteName} delivered straight to your doorstep.`;

  const origin =
    typeof window !== 'undefined'
      ? window.location.origin
      : import.meta.env.VITE_SITE_URL || '';

  const currentUrl =
    url || (typeof window !== 'undefined' ? window.location.href : origin);

  const rawImage = image || storeSettings?.logo || '/logo.png';
  const absoluteImage = rawImage.startsWith('http')
    ? rawImage
    : `${origin}${rawImage.startsWith('/') ? '' : '/'}${rawImage}`;

  const fullTitle = title ? `${title} | ${siteName}` : siteName;
  const finalDescription = description || defaultDescription;

  return (
    <Helmet>
      <title>{fullTitle}</title>
      <meta name="title" content={fullTitle} />
      <meta name="description" content={finalDescription} />
      {keywords && <meta name="keywords" content={keywords} />}
      <meta name="author" content={siteName} />
      <meta
        name="robots"
        content={
          noIndex
            ? 'noindex, nofollow'
            : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1'
        }
      />
      {currentUrl && <link rel="canonical" href={currentUrl} />}

      {/* Open Graph / Facebook / WhatsApp */}
      <meta property="og:type" content={type} />
      <meta property="og:site_name" content={siteName} />
      <meta property="og:locale" content="en_PK" />
      {currentUrl && <meta property="og:url" content={currentUrl} />}
      <meta property="og:title" content={fullTitle} />
      <meta property="og:description" content={finalDescription} />
      <meta property="og:image" content={absoluteImage} />
      <meta property="og:image:alt" content={fullTitle} />

      {/* Twitter */}
      <meta name="twitter:card" content="summary_large_image" />
      {currentUrl && <meta name="twitter:url" content={currentUrl} />}
      <meta name="twitter:title" content={fullTitle} />
      <meta name="twitter:description" content={finalDescription} />
      <meta name="twitter:image" content={absoluteImage} />
      <meta name="twitter:image:alt" content={fullTitle} />

      {/* Optional Per-Page JSON-LD */}
      {schema && (
        <script type="application/ld+json">{JSON.stringify(schema)}</script>
      )}
    </Helmet>
  );
}
