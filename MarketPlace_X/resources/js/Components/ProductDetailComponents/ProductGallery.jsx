import React, { useEffect, useState } from "react";
import "../../../css/ProductGallery.css";

const ProductGallery = ({
    selectedImage,
    setSelectedImage,
    currentImageIndex,
    setCurrentImageIndex,
    galleryStartIndex,
    setGalleryStartIndex,
    product,
}) => {
    const [imageLoaded, setImageLoaded] = useState(false);
    const [isFadingOut, setIsFadingOut] = useState(false); // Nowy stan na animację fade-out

    useEffect(() => {
        if (currentImageIndex < galleryStartIndex) {
            setGalleryStartIndex(currentImageIndex);
        } else if (currentImageIndex >= galleryStartIndex + 4) {
            setGalleryStartIndex(currentImageIndex - 3);
        }
    }, [currentImageIndex, galleryStartIndex, setGalleryStartIndex]);

    const handleImageClick = (imagePath, index) => {
        triggerImageChange(() => {
            setSelectedImage(imagePath);
            setCurrentImageIndex(index);
        });
    };

    const handleNextImage = () => {
        if (currentImageIndex < product.image_product.length - 1) {
            const nextIndex = currentImageIndex + 1;
            triggerImageChange(() => {
                setSelectedImage(product.image_product[nextIndex].path);
                setCurrentImageIndex(nextIndex);
            });
        }
    };

    const handlePrevImage = () => {
        if (currentImageIndex > 0) {
            const prevIndex = currentImageIndex - 1;
            triggerImageChange(() => {
                setSelectedImage(product.image_product[prevIndex].path);
                setCurrentImageIndex(prevIndex);
            });
        }
    };

    const handleNextGallery = () => {
        if (galleryStartIndex + 4 < product.image_product.length) {
            setGalleryStartIndex(galleryStartIndex + 1);
        }
    };

    const handlePrevGallery = () => {
        if (galleryStartIndex > 0) {
            setGalleryStartIndex(galleryStartIndex - 1);
        }
    };

    // Trigger fade-out, change image, then fade-in
    const triggerImageChange = (changeImageFn) => {
        setIsFadingOut(true);
        setTimeout(() => {
            changeImageFn();
            setImageLoaded(false);
            setIsFadingOut(false);
        }, 200); // fade-out (ms)
    };

    const handleImageLoad = () => {
        setImageLoaded(true);
    };

    return (
        <div className="product-gallery">
            {/* Display selected image with arrows */}
            <div className="product-detail-image-container">
                <button
                    className="left-arrow"
                    onClick={handlePrevImage}
                    disabled={currentImageIndex === 0}
                >
                    &lt;
                </button>
                <img
                    src={selectedImage || "/images/digital-picture.png"}
                    alt={product.name}
                    className={`product-detail-image ${
                        imageLoaded ? "loaded" : ""
                    } ${isFadingOut ? "fading-out" : ""}`} // Dodanie klasy fading-out
                    onLoad={handleImageLoad}
                />
                <button
                    className="right-arrow"
                    onClick={handleNextImage}
                    disabled={
                        currentImageIndex === product.image_product.length - 1
                    }
                >
                    &gt;
                </button>
            </div>

            {/* Gallery container for all product images with scrolling arrows */}
            <div className="product-image-gallery">
                {galleryStartIndex > 0 && (
                    <button
                        className="gallery-arrow left-arrow-gallery"
                        onClick={handlePrevGallery}
                    >
                        &lt;
                    </button>
                )}
                {product.image_product
                    ?.slice(galleryStartIndex, galleryStartIndex + 4)
                    .map((image, index) => (
                        <div
                            key={index}
                            className={`product-image-thumbnail ${
                                galleryStartIndex + index === currentImageIndex
                                    ? "active"
                                    : ""
                            }`}
                            onClick={() =>
                                handleImageClick(
                                    image.path,
                                    galleryStartIndex + index
                                )
                            }
                        >
                            <img
                                src={image.path}
                                alt={image.image_name}
                                className="thumbnail-image"
                            />
                        </div>
                    ))}
                {galleryStartIndex + 4 < product.image_product.length && (
                    <button
                        className="gallery-arrow right-arrow-gallery"
                        onClick={handleNextGallery}
                    >
                        &gt;
                    </button>
                )}
            </div>
        </div>
    );
};

export default ProductGallery;
