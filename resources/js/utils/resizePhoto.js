const DEFAULT_SIZE = 1000;
const QUALITY = 0.85;

function loadImage(url) {
    return new Promise((resolve, reject) => {
        const image = new Image();

        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error('Не получилось открыть фото. Выберите другое.'));
        image.src = url;
    });
}

/**
 * Уменьшает фото перед отправкой: снимок с телефона весит несколько мегабайт,
 * а для карточки товара хватает 1000 точек по большей стороне.
 */
export async function resizePhoto(file, maxSize = DEFAULT_SIZE) {
    const url = URL.createObjectURL(file);

    try {
        const image = await loadImage(url);
        const scale = Math.min(1, maxSize / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement('canvas');

        canvas.width = Math.round(image.naturalWidth * scale);
        canvas.height = Math.round(image.naturalHeight * scale);

        const context = canvas.getContext('2d');

        // У JPEG нет прозрачности: без этого прозрачный фон станет чёрным.
        context.fillStyle = '#ffffff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(image, 0, 0, canvas.width, canvas.height);

        const blob = await new Promise((resolve) => {
            canvas.toBlob(resolve, 'image/jpeg', QUALITY);
        });

        return new File([blob], 'photo.jpg', { type: 'image/jpeg' });
    } finally {
        URL.revokeObjectURL(url);
    }
}
