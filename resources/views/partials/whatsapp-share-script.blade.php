<script>
    window.shareProductToWhatsApp = async function (productName, priceLabel, productUrl, imageUrl) {
        var trackedUrl = productUrl + (productUrl.indexOf('?') === -1 ? '?ref=wa' : '&ref=wa');
        var caption = productName + ' — ' + priceLabel + '\nCheck website for more details:\n' + trackedUrl;
        var fallbackUrl = 'https://wa.me/?text=' + encodeURIComponent(caption);

        async function loadImageAsFile(url) {
            var response = await fetch(url, { credentials: 'same-origin' });
            if (!response.ok) {
                throw new Error('Image fetch failed');
            }
            var blob = await response.blob();
            var mime = (blob.type || 'image/jpeg').split(';')[0].toLowerCase();

            // Convert WebP or unknown formats to JPEG so iOS/Android WhatsApp share sheets accept the file
            if (mime !== 'image/jpeg' && mime !== 'image/png') {
                var bitmapUrl = URL.createObjectURL(blob);
                try {
                    var img = await new Promise(function (resolve, reject) {
                        var el = new Image();
                        el.onload = function () { resolve(el); };
                        el.onerror = reject;
                        el.src = bitmapUrl;
                    });
                    var canvas = document.createElement('canvas');
                    canvas.width = img.naturalWidth || img.width || 800;
                    canvas.height = img.naturalHeight || img.height || 800;
                    var ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    ctx.drawImage(img, 0, 0);
                    blob = await new Promise(function (resolve) {
                        canvas.toBlob(resolve, 'image/jpeg', 0.92);
                    });
                    mime = 'image/jpeg';
                } finally {
                    URL.revokeObjectURL(bitmapUrl);
                }
            }

            var ext = mime === 'image/png' ? 'png' : 'jpg';
            return new File([blob], 'product.' + ext, { type: mime });
        }

        if (imageUrl && navigator.share && navigator.canShare) {
            try {
                var file = await loadImageAsFile(imageUrl);
                if (navigator.canShare({ files: [file] })) {
                    await navigator.share({
                        title: productName,
                        text: caption,
                        files: [file]
                    });
                    return;
                }
            } catch (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
            }
        }

        window.open(fallbackUrl, '_blank', 'noopener');
    };
</script>
