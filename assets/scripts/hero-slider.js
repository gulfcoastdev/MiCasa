// Hero Slider using Bootstrap Carousel
document.addEventListener('DOMContentLoaded', async function() {
    await initializeHeroCarousel();
});

async function initializeHeroCarousel() {
    console.log('Loading hero carousel images...');

    // Find sequential images (image1.jpeg to image20.jpeg)
    const images = await findSequentialImages();

    if (images.length === 0) {
        console.log('No images found for hero carousel');
        return;
    }

    console.log(`Found ${images.length} images for hero carousel`);

    // Create carousel slides
    const carouselInner = document.getElementById('hero-carousel-inner');
    if (!carouselInner) {
        console.error('Hero carousel inner not found');
        return;
    }

    images.forEach((imageName, index) => {
        const slide = document.createElement('div');
        slide.className = 'carousel-item' + (index === 0 ? ' active' : '');

        const img = document.createElement('img');
        img.src = `assets/slider/${imageName}`;
        img.alt = `Hero slide ${index + 1}`;
        img.className = 'd-block w-100';
        img.loading = index === 0 ? 'eager' : 'lazy';

        slide.appendChild(img);
        carouselInner.appendChild(slide);
    });

    console.log('Hero carousel initialized');
}

// Find image1.jpeg through image20.jpeg sequentially
async function findSequentialImages() {
    const foundImages = [];

    for (let i = 1; i <= 20; i++) {
        const imageName = `image${i}.jpeg`;

        if (await imageExists(`assets/slider/${imageName}`)) {
            foundImages.push(imageName);
        } else {
            // Stop at first missing image
            break;
        }
    }

    return foundImages;
}

// Check if image exists
function imageExists(imageSrc) {
    return new Promise((resolve) => {
        const img = new Image();
        img.onload = () => resolve(true);
        img.onerror = () => resolve(false);
        img.src = imageSrc;
        setTimeout(() => resolve(false), 1000);
    });
}
