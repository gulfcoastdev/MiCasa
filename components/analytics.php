<?php
// Analytics is production-only. A dev page load is indistinguishable from real
// demand once it is in the property, and a test click on Book Now bills as an
// Ads conversion — so on localhost the Google tag is never requested at all,
// rather than loaded and filtered after the fact.
$analyticsHost = strtok((string) ($_SERVER['HTTP_HOST'] ?? ''), ':');
$analyticsLocal = in_array($analyticsHost, ['localhost', '127.0.0.1', '::1', ''], true)
    || str_ends_with($analyticsHost, '.local')
    || str_ends_with($analyticsHost, '.test');
?>
<?php if ($analyticsLocal): ?>
<script>
  // No Google tag here. gtag() is a stub that still runs the event_callback,
  // because trackConversion() navigates FROM that callback — dropping it would
  // leave every Book Now link dead in development.
  function gtag() {
    var opts = arguments[2];
    if (opts && opts.event_callback) opts.event_callback();
  }
</script>
<?php else: ?>
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-1JPY4MQ7H9"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-1JPY4MQ7H9');
  gtag('config', 'AW-17414151203');
</script>
<?php endif; ?>
<script>
  // Conversion tracking tags
  var conversionTags = {
    bookNow: 'AW-17414151203/VY93CM6J9e0bEKO42-9A',
    phoneCall: 'AW-17414151203/KnIXCKrAh-4bEKO42-9A',
    emailClick: 'AW-17414151203/9UziCNvih-4bEKO42-9A'
  };

  // Unified conversion tracking function
  // Usage: trackConversion(conversionTags.bookNow, url)
  //        trackConversion(conversionTags.bookNow, url, 'airbnb_click', {unit_name: '...'})
  // The optional 3rd/4th args fire a named GA4 event (to G-1JPY4MQ7H9) alongside
  // the Google Ads conversion, so clicks can be reported separately in GA4.
  function trackConversion(tag, url, eventName, eventParams) {
    // Debug mode - set to false for production
    var DEBUG_CONVERSIONS = true;

    if (DEBUG_CONVERSIONS) {
      console.log('%c[Conversion Tracking]', 'color: #4CAF50; font-weight: bold;', {
        tag: tag,
        url: url,
        tagName: Object.keys(conversionTags).find(key => conversionTags[key] === tag) || 'unknown',
        event: eventName || null,
        params: eventParams || null
      });
    }

    // Fire a distinct GA4 event (separate from the Ads conversion) when named.
    if (eventName) {
      gtag('event', eventName, Object.assign({ send_to: 'G-1JPY4MQ7H9' }, eventParams || {}));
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
