@props([
    'title' => null,
    'description' => null,
    'keywords' => null,
    'image' => null,
    'type' => 'website',
    'url' => null,
])

@php
    $storeName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_name', 'Pharmacy Care');
    $defaultDescription = \App\Modules\Ecommerce\Models\EcommerceSetting::get('meta_description_default', '');
    $defaultKeywords = \App\Modules\Ecommerce\Models\EcommerceSetting::get('meta_keywords_default', '');
    $ogSiteName = \App\Modules\Ecommerce\Models\EcommerceSetting::get('og_site_name', $storeName);
    $defaultOgImage = \App\Modules\Ecommerce\Models\EcommerceSetting::get('og_image_default', '');
    $twitterHandle = \App\Modules\Ecommerce\Models\EcommerceSetting::get('twitter_handle', '');
    
    $finalTitle = $title ?? $storeName;
    $finalDescription = $description ?? $defaultDescription;
    $finalKeywords = $keywords ?? $defaultKeywords;
    $finalImage = $image ?? $defaultOgImage;
    $finalUrl = $url ?? url()->current();
    
    $companyLogo = \App\Models\Setting::get('company_logo');
    $logoUrl = \App\Helpers\AssetHelper::publicStorageUrl($companyLogo) ?? '';
    
    $storePhone = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_phone', '');
    $storeEmail = \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_email', '');
@endphp

{{-- Basic Meta Tags --}}
@if($finalDescription)
<meta name="description" content="{{ $finalDescription }}">
@endif
@if($finalKeywords)
<meta name="keywords" content="{{ $finalKeywords }}">
@endif
<meta name="author" content="{{ $storeName }}">

{{-- Open Graph Tags --}}
<meta property="og:title" content="{{ $finalTitle }}">
@if($finalDescription)
<meta property="og:description" content="{{ $finalDescription }}">
@endif
@if($finalImage)
<meta property="og:image" content="{{ $finalImage }}">
@endif
<meta property="og:url" content="{{ $finalUrl }}">
<meta property="og:type" content="{{ $type }}">
<meta property="og:site_name" content="{{ $ogSiteName }}">

{{-- Twitter Card Tags --}}
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $finalTitle }}">
@if($finalDescription)
<meta name="twitter:description" content="{{ $finalDescription }}">
@endif
@if($finalImage)
<meta name="twitter:image" content="{{ $finalImage }}">
@endif
@if($twitterHandle)
<meta name="twitter:site" content="@{{ ltrim($twitterHandle, '@') }}">
@endif

{{-- Schema.org Structured Data --}}
@if($type === 'website')
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Organization",
  "name": "{{ $storeName }}",
  "url": "{{ url('/') }}",
  @if($logoUrl)
  "logo": "{{ $logoUrl }}",
  @endif
  @if($storePhone || $storeEmail)
  "contactPoint": {
    "@type": "ContactPoint",
    @if($storePhone)
    "telephone": "{{ $storePhone }}",
    @endif
    "contactType": "customer service",
    @if($storeEmail)
    "email": "{{ $storeEmail }}"
    @endif
  },
  @endif
  "address": {
    "@type": "PostalAddress",
    "addressLocality": "{{ \App\Modules\Ecommerce\Models\EcommerceSetting::get('store_address', '') }}"
  }
}
</script>
@endif

{{-- Analytics Scripts --}}
@php
    $gaId = \App\Modules\Ecommerce\Models\EcommerceSetting::get('google_analytics_id', '');
    $gtmId = \App\Modules\Ecommerce\Models\EcommerceSetting::get('google_tag_manager_id', '');
    $fbPixelId = \App\Modules\Ecommerce\Models\EcommerceSetting::get('facebook_pixel_id', '');
@endphp

@if($gaId)
<!-- Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', '{{ $gaId }}');
</script>
@endif

@if($gtmId)
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','{{ $gtmId }}');</script>
@endif

@if($fbPixelId)
<!-- Facebook Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '{{ $fbPixelId }}');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id={{ $fbPixelId }}&ev=PageView&noscript=1"
/></noscript>
@endif
