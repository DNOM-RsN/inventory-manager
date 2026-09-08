/**
 * Handles the Lightbox functionality for the Installation Details page
 */
document.addEventListener('DOMContentLoaded', function() {
    const lightbox = document.getElementById('lightbox');
    const lightboxImg = document.getElementById('lightbox-img');
    const lightboxCaption = document.getElementById('lightbox-caption');

    // Make functions globally available for inline onclick handlers
    window.openLightbox = function(imageSrc, caption) {
        if (!lightbox || !lightboxImg) return;
        
        lightboxImg.src = imageSrc;
        if (lightboxCaption) {
            lightboxCaption.textContent = caption || '';
        }
        
        // Show lightbox
        lightbox.classList.remove('hidden');
        // Small delay to allow display:block to apply before animating opacity
        setTimeout(() => {
            lightbox.classList.remove('opacity-0');
        }, 10);

        // Prevent scrolling on body
        document.body.style.overflow = 'hidden';
    };

    window.closeLightbox = function() {
        if (!lightbox) return;
        
        lightbox.classList.add('opacity-0');
        
        // Wait for transition to finish before hiding completely
        setTimeout(() => {
            lightbox.classList.add('hidden');
            lightboxImg.src = '';
            // Restore body scrolling
            document.body.style.overflow = '';
        }, 300);
    };

    // Close on click outside the image
    if (lightbox) {
        lightbox.addEventListener('click', function(e) {
            if (e.target === lightbox) {
                closeLightbox();
            }
        });
    }

    // Close on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && lightbox && !lightbox.classList.contains('hidden')) {
            closeLightbox();
        }
    });
});
