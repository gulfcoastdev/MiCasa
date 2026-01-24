// Video Modal using Bootstrap 5
let videoModal = null;

document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('videoTourModal');
    if (modalEl) {
        videoModal = new bootstrap.Modal(modalEl);

        // Clear iframe when modal is hidden
        modalEl.addEventListener('hidden.bs.modal', function() {
            const iframe = document.getElementById('video-modal-iframe');
            if (iframe) {
                iframe.src = '';
            }
        });
    }
});

function openVideoTour(videoUrl, title) {
    const iframe = document.getElementById('video-modal-iframe');
    const titleEl = document.getElementById('videoModalTitle');

    if (iframe && titleEl && videoModal) {
        titleEl.textContent = title || 'Video Tour';
        iframe.src = getYouTubeEmbedUrl(videoUrl);
        videoModal.show();
    }
}

function closeVideoTour() {
    if (videoModal) {
        videoModal.hide();
    }
}

function getYouTubeEmbedUrl(url) {
    if (!url) return '';

    // Handle various YouTube URL formats
    let videoId = '';

    if (url.includes('youtu.be/')) {
        videoId = url.split('youtu.be/')[1].split('?')[0];
    } else if (url.includes('youtube.com/watch')) {
        const urlParams = new URLSearchParams(url.split('?')[1]);
        videoId = urlParams.get('v');
    } else if (url.includes('youtube.com/embed/')) {
        videoId = url.split('youtube.com/embed/')[1].split('?')[0];
    }

    if (videoId) {
        return `https://www.youtube.com/embed/${videoId}?autoplay=1&rel=0`;
    }

    return url;
}

// Make functions globally accessible
window.openVideoTour = openVideoTour;
window.closeVideoTour = closeVideoTour;
window.getYouTubeEmbedUrl = getYouTubeEmbedUrl;
