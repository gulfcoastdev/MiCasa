<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-1JPY4MQ7H9"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-1JPY4MQ7H9');
  gtag('config', 'AW-17414151203');

  // Conversion tracking tags
  var conversionTags = {
    bookNow: 'AW-17414151203/VY93CM6J9e0bEKO42-9A',
    phoneCall: 'AW-17414151203/KnIXCKrAh-4bEKO42-9A',
    emailClick: 'AW-17414151203/9UziCNvih-4bEKO42-9A'
  };

  // Unified conversion tracking function
  // Usage: trackConversion(conversionTags.bookNow, url)
  function trackConversion(tag, url) {
    // Debug mode - set to false for production
    var DEBUG_CONVERSIONS = true;

    if (DEBUG_CONVERSIONS) {
      console.log('%c[Conversion Tracking]', 'color: #4CAF50; font-weight: bold;', {
        tag: tag,
        url: url,
        tagName: Object.keys(conversionTags).find(key => conversionTags[key] === tag) || 'unknown'
      });
    }

    var navigated = false;
    var callback = function() {
      if (navigated) return;
      navigated = true;

      if (DEBUG_CONVERSIONS) {
        console.log('%c[Conversion Sent]', 'color: #2196F3; font-weight: bold;', 'Navigating to:', url);
      }
      if (url) {
        // External URLs (http/https) open in new tab, protocols (tel:, mailto:) use location
        if (url.startsWith('http')) {
          window.open(url, '_blank');
        } else {
          window.location = url;
        }
      }
    };

    gtag('event', 'conversion', {
      'send_to': tag,
      'event_callback': callback
    });

    return false;
  }
</script>
