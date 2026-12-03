// No service-worker cache of authenticated pages or customer data.
if ('serviceWorker' in navigator && window.isSecureContext) navigator.serviceWorker.register('/v9-sw.js').catch(()=>{});
